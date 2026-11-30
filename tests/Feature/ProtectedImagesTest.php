<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProtectedImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('originals');
    }

    /** JPEG de 40 × 20 px, tourné à 90°, avec une position GPS (5° 26' N). */
    private function photoWithGps(): string
    {
        $image = imagecreatetruecolor(40, 20);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();

        $entry = fn (int $tag, int $type, int $count, string $value): string => pack('vvV', $tag, $type, $count).$value;
        $tiff = 'II'.pack('vV', 42, 8)
            .pack('v', 2)
            .$entry(0x0112, 3, 1, pack('vv', 6, 0))
            .$entry(0x8825, 4, 1, pack('V', 38))
            .pack('V', 0)
            .pack('v', 2)
            .$entry(1, 2, 2, "N\0\0\0")
            .$entry(2, 5, 3, pack('V', 68))
            .pack('V', 0)
            .pack('V6', 5, 1, 26, 1, 0, 1);
        $exif = "Exif\0\0".$tiff;

        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    }

    private function addPhoto(Post $post): void
    {
        $post->addMediaFromString($this->photoWithGps())->usingFileName('photo.jpg')->toMediaCollection(Post::COVER);
    }

    public function test_only_clean_and_upright_webp_copies_are_public(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'gps');
        file_put_contents($file, $this->photoWithGps());
        $this->assertArrayHasKey('GPSLatitude', exif_read_data($file), 'La photo de test doit contenir une position GPS.');
        unlink($file);

        $post = Post::factory()->published()->create();
        $this->addPhoto($post);

        $this->assertCount(1, Storage::disk('originals')->allFiles());
        $public = Storage::disk('public')->allFiles();
        $this->assertCount(2, $public);

        foreach ($public as $path) {
            $content = Storage::disk('public')->get($path);
            $this->assertStringEndsWith('.webp', $path);
            $this->assertSame('RIFF', substr($content, 0, 4));
            $this->assertStringNotContainsString('EXIF', $content);
            $this->assertStringNotContainsString('Exif', $content);
        }

        // La rotation de la photo est appliquée avant de retirer les données cachées.
        $large = collect($public)->first(fn (string $path) => str_contains($path, '-large'));
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($large));
        $this->assertGreaterThan($width, $height);
    }

    public function test_originals_are_outside_every_web_accessible_disk(): void
    {
        // Configuration réelle : les disques sont remplacés pendant les tests.
        $disks = (require config_path('filesystems.php'))['disks'];
        $originals = $disks['originals']['root'].'/';

        $this->assertFalse($disks['originals']['serve']);
        $this->assertStringStartsNotWith(public_path().'/', $originals);

        foreach (['local', 'public'] as $disk) {
            $this->assertStringStartsNotWith($disks[$disk]['root'].'/', $originals);
        }
    }

    public function test_original_is_never_used_while_the_copy_is_missing(): void
    {
        Queue::fake();
        $post = Post::factory()->published()->create();
        $this->addPhoto($post);

        $this->assertNull($post->fresh()->coverUrl('card'));
        $this->get('/news')->assertOk()->assertDontSee('photo', false);
        $this->get("/news/{$post->slug}")->assertOk()->assertDontSee('photo.jpg', false);
    }

    public function test_old_public_originals_are_moved_only_once(): void
    {
        $post = Post::factory()->published()->create();
        $this->addPhoto($post);
        $media = $post->getFirstMedia(Post::COVER);
        $path = $media->getPathRelativeToRoot();

        // Situation du lot 2 : original public.
        Storage::disk('public')->put($path, Storage::disk('originals')->get($path));
        Storage::disk('originals')->delete($path);
        $media->disk = 'public';
        $media->save();

        $this->artisan('eis:protect-originals')->expectsOutput('1 image(s) protégée(s), 0 échec(s).')->assertSuccessful();

        Storage::disk('public')->assertMissing($path);
        Storage::disk('originals')->assertExists($path);
        $this->assertStringEndsWith('.webp', $post->fresh()->coverUrl('card'));

        $this->artisan('eis:protect-originals')->expectsOutput('0 image(s) protégée(s), 0 échec(s).')->assertSuccessful();
    }

    public function test_missing_original_is_reported(): void
    {
        $post = Post::factory()->create();
        $this->addPhoto($post);
        $post->getFirstMedia(Post::COVER)->forceFill(['disk' => 'public'])->save();

        $this->artisan('eis:protect-originals')->assertFailed();

        $this->assertSame('public', $post->fresh()->getFirstMedia(Post::COVER)->disk);
    }
}
