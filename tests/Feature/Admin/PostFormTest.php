<?php

namespace Tests\Feature\Admin;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\Role;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\NewsCategory;
use App\Models\Post;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;
use Tests\TestCase;

class PostFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('originals');
        Filament::setCurrentPanel('admin');
        $this->actingAs($this->userWithRole(Role::Editor));
    }

    /** @return array<string, mixed> */
    private function formData(array $data = []): array
    {
        return [
            'type' => PostType::News,
            'title' => 'Science Fair',
            'slug' => 'science-fair',
            'excerpt' => 'Our students present their projects.',
            'body' => '<p>Join us!</p>',
            'category_id' => NewsCategory::factory()->create()->id,
            'status' => PostStatus::Published,
            ...$data,
        ];
    }

    public function test_editor_publishes_a_post_with_an_image(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->formData([
                'cover' => UploadedFile::fake()->image('photo.jpg', 1200, 800),
                'image_alt' => 'Students at the science fair',
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertSame('Science Fair', $post->getTranslation('title', 'en'));
        $this->assertSame(auth()->id(), $post->author_id);

        $media = $post->getFirstMedia(Post::COVER);
        $this->assertSame('originals', $media->disk);
        $this->assertSame('public', $media->conversions_disk);
        $this->assertTrue($media->hasGeneratedConversion('card'));
        $this->assertStringEndsWith('.webp', $post->coverUrl('card'));
        Storage::disk('public')->assertExists($media->getPathRelativeToRoot('card'));

        $this->get('/news/science-fair')->assertOk()->assertSee('Join us!')->assertSee('Students at the science fair');
    }

    public function test_required_fields_and_slug_are_validated(): void
    {
        Post::factory()->create(['slug' => 'taken']);

        Livewire::test(CreatePost::class)
            ->fillForm(['title' => null, 'excerpt' => null, 'body' => null, 'slug' => 'Not Valid', 'category_id' => null])
            ->call('create')
            ->assertHasFormErrors(['title', 'excerpt', 'body', 'slug', 'category_id']);

        Livewire::test(CreatePost::class)
            ->fillForm($this->formData(['slug' => 'taken']))
            ->call('create')
            ->assertHasFormErrors(['slug']);

        $this->assertDatabaseCount('posts', 1);
    }

    /** @return array<string, array{callable(): UploadedFile}> */
    public static function invalidImages(): array
    {
        return [
            'SVG' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
            'GIF' => [fn () => UploadedFile::fake()->image('a.gif')],
            'plus de 5 Mo' => [fn () => UploadedFile::fake()->image('a.jpg')->size(5 * 1024 + 1)],
            'plus de 5000 pixels' => [fn () => UploadedFile::fake()->image('a.png', 5001, 10)],
        ];
    }

    #[DataProvider('invalidImages')]
    public function test_invalid_images_are_rejected(callable $file): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->formData(['cover' => $file(), 'image_alt' => 'Image']))
            ->call('create')
            ->assertHasFormErrors(['cover']);

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_media_collection_also_rejects_svg(): void
    {
        $this->expectException(FileUnacceptableForCollection::class);

        Post::factory()->create()
            ->addMediaFromString('<svg xmlns="http://www.w3.org/2000/svg"></svg>')
            ->usingFileName('image.svg')
            ->toMediaCollection(Post::COVER);
    }

    public function test_image_requires_a_description(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->formData(['cover' => UploadedFile::fake()->image('photo.jpg'), 'image_alt' => null]))
            ->call('create')
            ->assertHasFormErrors(['image_alt' => 'required']);
    }

    public function test_only_the_youtube_id_is_saved(): void
    {
        $video = ['type' => PostType::Video, 'body' => null];

        Livewire::test(CreatePost::class)
            ->fillForm($this->formData([...$video, 'youtube_id' => 'https://evil.test/watch?v=BtZ6tX41eUA']))
            ->call('create')
            ->assertHasFormErrors(['youtube_id']);

        Livewire::test(CreatePost::class)
            ->fillForm($this->formData([...$video, 'youtube_id' => 'https://youtu.be/BtZ6tX41eUA?si=abc']))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('BtZ6tX41eUA', Post::sole()->youtube_id);
    }

    public function test_event_cannot_end_before_it_starts(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm($this->formData([
                'type' => PostType::Event,
                'event_starts_at' => '2026-12-10 09:00',
                'event_ends_at' => '2026-12-09 09:00',
            ]))
            ->call('create')
            ->assertHasFormErrors(['event_ends_at']);
    }

    public function test_french_is_saved_without_changing_english_and_is_logged(): void
    {
        $post = Post::factory()->published()->create(['title' => ['en' => 'Science Fair']]);
        $english = $post->getTranslation('body', 'en');

        Livewire::test(EditPost::class, ['record' => $post->id])
            ->set('activeLocale', 'fr')
            ->fillForm(['title' => 'Fête de la science', 'excerpt' => 'Résumé', 'body' => '<p>Bienvenue</p>'])
            ->call('save')
            ->assertHasNoFormErrors();

        $post->refresh();
        $this->assertSame('Science Fair', $post->getTranslation('title', 'en'));
        $this->assertSame($english, $post->getTranslation('body', 'en'));
        $this->assertSame('Fête de la science', $post->getTranslation('title', 'fr'));

        $activity = $post->activitiesAsSubject()->where('event', 'updated')->latest('id')->first();
        $this->assertNotNull($activity);
        $this->assertTrue($activity->causer->is(auth()->user()));
        $this->assertStringContainsString('science', json_encode($activity->attribute_changes['attributes']['title'], JSON_UNESCAPED_UNICODE));
        $this->assertArrayNotHasKey('slug', $activity->attribute_changes['attributes']);
    }

    public function test_only_admins_see_the_history(): void
    {
        $post = Post::factory()->create();

        $this->assertFalse(ActivitiesRelationManager::canViewForRecord($post, EditPost::class));
        $this->get("/admin/posts/{$post->id}/edit")->assertOk()->assertDontSeeLivewire(ActivitiesRelationManager::class);

        $this->actingAs($this->userWithRole(Role::Admin));

        $this->assertTrue(ActivitiesRelationManager::canViewForRecord($post, EditPost::class));
        Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $post, 'pageClass' => EditPost::class])
            ->assertOk()
            ->assertCanSeeTableRecords($post->activitiesAsSubject)
            ->assertSee('Création');
        $this->get("/admin/posts/{$post->id}/edit")->assertOk()->assertSeeLivewire(ActivitiesRelationManager::class);
    }

    public function test_list_shows_the_scheduled_status(): void
    {
        $post = Post::factory()->scheduled()->create();

        Livewire::test(ListPosts::class)
            ->assertCanSeeTableRecords([$post])
            ->assertSee('Programmé');
    }

    public function test_secretary_cannot_create_a_post(): void
    {
        $this->actingAs($this->userWithRole(Role::Secretary));

        Livewire::test(CreatePost::class)->assertForbidden();
        Livewire::test(EditPost::class, ['record' => Post::factory()->create()->id])->assertForbidden();
    }
}
