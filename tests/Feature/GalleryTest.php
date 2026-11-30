<?php

namespace Tests\Feature;

use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('originals');
    }

    private function album(array $data = []): GalleryAlbum
    {
        return GalleryAlbum::create(['title' => ['en' => 'School trip'], 'slug' => 'trip', 'is_published' => true, ...$data]);
    }

    private function photo(GalleryAlbum $album, ?string $alt, int $position = 1): GalleryPhoto
    {
        $photo = GalleryPhoto::create(['album_id' => $album->id, 'alt' => ['en' => $alt], 'position' => $position]);
        $photo->addMedia(UploadedFile::fake()->image('private-name.jpg', 1000, 700))->toMediaCollection(GalleryPhoto::IMAGE);

        return $photo;
    }

    public function test_navigation_leads_to_the_real_gallery(): void
    {
        foreach (['/', '/admissions'] as $url) {
            $this->get($url)->assertSee('href="'.route('gallery.index').'"', false)->assertDontSee('#gallery', false);
        }
    }

    public function test_album_shows_described_photos_in_order(): void
    {
        $album = $this->album();
        $this->photo($album, 'Second photo', 2);
        $this->photo($album, 'First photo', 1);
        $this->photo($album, null, 3);
        $this->photo($album, '', 4);

        $this->get('/gallery')->assertOk()->assertSee('School trip')->assertSee('2 photos');
        $response = $this->get('/gallery/trip')->assertOk()->assertSeeInOrder(['First photo', 'Second photo']);
        $this->assertSame(2, substr_count($response->getContent(), '<figure'));
        $response->assertDontSee('.jpg"', false);
    }

    public function test_photo_stays_hidden_until_its_public_copies_are_ready(): void
    {
        Queue::fake();
        $this->photo($this->album(), 'A photo');

        $this->get('/gallery')->assertOk()->assertDontSee('School trip');
        $this->get('/gallery/trip')->assertNotFound();
    }

    public function test_unpublished_untranslated_and_empty_albums_are_hidden(): void
    {
        $this->photo($this->album(['slug' => 'draft', 'is_published' => false]), 'A photo');
        $this->photo($this->album(['slug' => 'french', 'title' => ['fr' => 'Sortie']]), 'A photo');
        $this->album(['slug' => 'empty']);

        $this->get('/gallery')->assertOk()->assertSee('There are no photos to show yet.');

        foreach (['draft', 'french', 'empty', 'unknown'] as $slug) {
            $this->get("/gallery/{$slug}")->assertNotFound();
        }
    }

    public function test_large_album_is_paginated(): void
    {
        $album = $this->album();
        $source = $this->photo($album, 'Photo 1');

        foreach (range(2, 25) as $index) {
            $photo = GalleryPhoto::create(['album_id' => $album->id, 'alt' => ['en' => "Photo {$index}"], 'position' => $index]);
            $media = $source->getFirstMedia(GalleryPhoto::IMAGE)->replicate(['uuid']);
            $media->uuid = fake()->uuid();
            $media->model_id = $photo->id;
            $media->saveQuietly();
        }

        $this->get('/gallery/trip')->assertSee('Page 1 of 2')->assertDontSee('Photo 25');
        $this->get('/gallery/trip?page=2')->assertSee('Photo 25');
    }

    public function test_deleting_a_photo_removes_all_its_files(): void
    {
        $photo = $this->photo($this->album(), 'A photo');
        $this->assertNotEmpty(Storage::disk('originals')->allFiles());

        $photo->delete();

        $this->assertEmpty(Storage::disk('originals')->allFiles());
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }
}
