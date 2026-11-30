<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Filament\Resources\Campuses\Pages\CreateCampus;
use App\Filament\Resources\Campuses\Pages\EditCampus;
use App\Filament\Resources\GalleryAlbums\Pages\EditGalleryAlbum;
use App\Filament\Resources\GalleryAlbums\RelationManagers\PhotosRelationManager;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Programs\Pages\CreateProgram;
use App\Filament\Resources\Programs\Pages\EditProgram;
use App\Filament\Resources\Programs\Pages\ListPrograms;
use App\Filament\Resources\Settings\Pages\EditSetting;
use App\Models\Campus;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\Page;
use App\Models\Program;
use App\Models\Setting;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ContentFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDemoContent();
        Filament::setCurrentPanel('admin');
        $this->actingAs($this->userWithRole(Role::Admin));
    }

    private function photos(GalleryAlbum $album): Testable
    {
        return Livewire::test(PhotosRelationManager::class, ['ownerRecord' => $album, 'pageClass' => EditGalleryAlbum::class]);
    }

    public function test_editor_changes_the_home_page_without_losing_other_texts(): void
    {
        $this->actingAs($this->userWithRole(Role::Editor));
        $page = Page::where('key', Page::HOME)->sole();
        $before = $page->content;

        Livewire::test(EditPage::class, ['record' => $page->id])
            ->assertFormSet(['content.en.hero_motto' => '"Good Readers are Leaders"'])
            ->fillForm([
                'content.en.hero_motto' => 'A new motto',
                'content.fr.hero_motto' => 'Une nouvelle devise',
                Page::HERO => UploadedFile::fake()->image('hero.jpg', 2000, 1200),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame('A new motto', $page->content['en']['hero_motto']);
        $this->assertSame($before['en']['programs_title'], $page->content['en']['programs_title']);
        $this->assertSame($before['en']['about_highlights'], $page->content['en']['about_highlights']);
        $this->assertSame($before['fr']['contact_title'], $page->content['fr']['contact_title']);
        $this->assertStringContainsString('school, family, and community', $page->content['en']['about_body']);
        $this->assertSame('originals', $page->getFirstMedia(Page::HERO)->disk);
        $this->assertSame(1, $page->activitiesAsSubject()->where('event', 'updated')->where('causer_id', auth()->id())->count());

        $this->get('/')
            ->assertSee('A new motto')
            ->assertSee('data-text-fr="Une nouvelle devise"', false)
            ->assertSee('--hero-image: url(', false);
    }

    public function test_home_title_is_required_and_limited_to_three_lines(): void
    {
        $page = Page::where('key', Page::HOME)->sole();

        foreach (["1\n2\n3\n4", ''] as $title) {
            Livewire::test(EditPage::class, ['record' => $page->id])
                ->fillForm(['content.en.hero_title' => $title])
                ->call('save')
                ->assertHasFormErrors(['content.en.hero_title']);
        }
    }

    public function test_legal_page_can_be_published(): void
    {
        Livewire::test(EditPage::class, ['record' => Page::where('key', 'terms')->value('id')])
            ->assertFormFieldHidden('content.en.hero_motto')
            ->fillForm(['content.en.title' => 'Terms', 'content.en.body' => '<p>Our terms</p>', 'is_published' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/terms')->assertOk()->assertSee('Our terms');
    }

    public function test_settings_keep_every_value_and_validate_links(): void
    {
        $setting = Setting::sole();

        foreach (['javascript:alert(1)', 'http://example.com', 'example.com'] as $url) {
            Livewire::test(EditSetting::class, ['record' => $setting->id])
                ->fillForm(['value.socials.facebook' => $url])
                ->call('save')
                ->assertHasFormErrors(['value.socials.facebook']);
        }

        Livewire::test(EditSetting::class, ['record' => $setting->id])
            ->fillForm([
                'value.name' => 'New school name',
                'value.socials.facebook' => 'https://www.facebook.com/example',
                Setting::LOGO => UploadedFile::fake()->image('logo.png', 500, 500),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $setting->refresh();
        $this->assertSame('New school name', $setting->value['name']);
        $this->assertStringContainsString('trilingual', $setting->value['footer_description']['en']);
        $this->get('/admissions')
            ->assertSee('New school name')
            ->assertSee('facebook.com/example')
            ->assertSee($setting->imageUrl(Setting::LOGO, 'large'), false)
            ->assertDontSee('images/logo-green.png" alt', false);
    }

    public function test_campus_form_validates_contact_details_and_map(): void
    {
        $valid = [
            'name' => 'Test campus', 'slug' => 'test', 'country' => 'CI', 'address' => 'Test address',
            'phones' => ['+225 01 02 03 04 05'], 'whatsapp' => '2250102030405', 'email' => 'campus@example.com',
            'map_url' => 'https://www.google.com/maps/embed?pb=test', 'latitude' => 5.36, 'longitude' => -4.01,
        ];

        foreach ([
            'map_url' => 'https://evil.test/maps/embed?pb=test',
            'whatsapp' => '+225 01',
            'email' => 'invalid',
            'latitude' => 91,
            'longitude' => null,
            'address' => null,
        ] as $field => $value) {
            Livewire::test(CreateCampus::class)
                ->fillForm([...$valid, $field => $value])
                ->call('create')
                ->assertHasFormErrors([$field]);
        }

        Livewire::test(CreateCampus::class)
            ->fillForm([...$valid, 'phones' => ['<script>']])
            ->call('create')
            ->assertHasFormErrors();

        $this->assertDatabaseMissing('campuses', ['slug' => 'test']);

        Livewire::test(CreateCampus::class)
            ->fillForm([...$valid, 'is_primary' => true, 'is_published' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('test', Campus::where('is_primary', true)->sole()->slug);
        $this->get('/')->assertSee('Test address')->assertSee('https://www.google.com/maps/embed?pb=test', false);
    }

    public function test_campus_without_map_can_be_saved_and_primary_cannot_be_removed(): void
    {
        $campus = Campus::where('slug', 'abidjan')->sole();

        Livewire::test(EditCampus::class, ['record' => $campus->id])
            ->fillForm(['map_url' => null])
            ->set('data.is_primary', false)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($campus->fresh()->map_url);
        $this->assertTrue($campus->fresh()->is_primary);
        $this->get('/')->assertOk()->assertDontSee('google.com/maps', false);
    }

    public function test_program_is_created_with_features_and_image(): void
    {
        $data = [
            'title' => 'Science', 'slug' => 'science', 'excerpt' => 'Short text', 'description' => 'Long text',
            'features' => ['Labs', 'Projects'], 'icon' => 'fa-flask', 'is_published' => true,
            Program::IMAGE => UploadedFile::fake()->image('science.jpg', 1000, 700),
        ];

        Livewire::test(CreateProgram::class)->fillForm($data)->call('create')->assertHasFormErrors(['image_alt']);
        Livewire::test(CreateProgram::class)->fillForm([...$data, 'image_alt' => 'A laboratory'])->call('create')->assertHasNoFormErrors();

        $program = Program::where('slug', 'science')->sole();
        $this->assertSame(['Labs', 'Projects'], $program->getTranslation('features', 'en'));
        $this->assertSame('originals', $program->getFirstMedia(Program::IMAGE)->disk);
        $this->get('/')->assertSee('A laboratory')->assertSee('Projects');
    }

    public function test_french_program_keeps_english_texts(): void
    {
        $program = Program::where('slug', 'english')->sole();

        Livewire::test(EditProgram::class, ['record' => $program->id])
            ->set('activeLocale', 'fr')
            ->fillForm(['description' => 'Description en français', 'image_alt' => 'Des élèves'])
            ->call('save')
            ->assertHasNoFormErrors();

        $program->refresh();
        $this->assertSame('Description en français', $program->getTranslation('description', 'fr'));
        $this->assertSame('English Excellence', $program->getTranslation('title', 'en'));
        $this->assertSame(['International Standards', 'Global Communication'], $program->getTranslation('features', 'en'));
        $this->assertSame(['Normes Internationales', 'Communication Mondiale'], $program->getTranslation('features', 'fr'));
    }

    public function test_partial_french_never_blocks_english(): void
    {
        $program = Program::where('slug', 'english')->sole();
        $this->assertSame('', $program->getTranslation('description', 'fr', false));

        // Le français est incomplet : l'anglais reste modifiable, et le français est conservé.
        Livewire::test(EditProgram::class, ['record' => $program->id])
            ->fillForm(['title' => 'New English title'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('New English title', $program->refresh()->getTranslation('title', 'en'));
        $this->assertSame('Excellence en Anglais', $program->getTranslation('title', 'fr'));

        // Un français incomplet peut être enregistré.
        Livewire::test(EditProgram::class, ['record' => $program->id])
            ->set('activeLocale', 'fr')
            ->fillForm(['title' => 'Nouveau titre', 'excerpt' => null])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Nouveau titre', $program->refresh()->getTranslation('title', 'fr'));
        $this->assertSame('New English title', $program->getTranslation('title', 'en'));

        // L'anglais reste obligatoire, même depuis l'onglet français.
        Livewire::test(EditProgram::class, ['record' => $program->id])
            ->fillForm(['title' => null])
            ->call('save')
            ->assertHasFormErrors(['title']);
        Livewire::test(EditProgram::class, ['record' => $program->id])
            ->fillForm(['title' => null])
            ->set('activeLocale', 'fr')
            ->call('save')
            ->assertHasFormErrors(['title'])
            ->assertSet('activeLocale', 'en');
        $this->assertSame('New English title', $program->refresh()->getTranslation('title', 'en'));
        $this->assertTrue(Program::query()->published('en')->whereKey($program->id)->exists());
        $this->assertFalse(Program::query()->published('fr')->whereKey($program->id)->exists());
    }

    public function test_content_is_always_created_in_english(): void
    {
        Livewire::test(CreateProgram::class)
            ->assertSet('activeLocale', 'en')
            ->assertActionDoesNotExist('activeLocale');
    }

    public function test_editor_reorders_programs(): void
    {
        $this->actingAs($this->userWithRole(Role::Editor));
        $ids = Program::orderByDesc('position')->pluck('id')->map(fn ($id) => (string) $id)->all();

        Livewire::test(ListPrograms::class)->call('reorderTable', $ids);

        $this->get('/')->assertSeeInOrder(['Arabic Windows', 'French Excellence', 'English Excellence']);
    }

    public function test_photos_need_consent_then_a_description(): void
    {
        $this->actingAs($this->userWithRole(Role::Editor));
        $album = GalleryAlbum::create(['title' => ['en' => 'Trip'], 'slug' => 'trip', 'is_published' => true]);
        $upload = TestAction::make('upload')->table();
        $files = fn (): array => [UploadedFile::fake()->image('a.jpg', 1000, 700), UploadedFile::fake()->image('b.png', 900, 900)];

        $this->photos($album)->callAction($upload, ['files' => $files(), 'consent' => false])->assertHasFormErrors(['consent']);
        $this->assertDatabaseCount('gallery_photos', 0);

        $this->photos($album)->callAction($upload, ['files' => $files(), 'consent' => true])->assertHasNoFormErrors();

        $this->assertSame([1, 2], $album->photos()->pluck('position')->all());
        $this->assertEmpty(Storage::disk('originals')->allFiles('gallery-uploads'));
        $this->assertSame(2, GalleryPhoto::all()->filter(fn (GalleryPhoto $photo) => $photo->getFirstMedia(GalleryPhoto::IMAGE)?->disk === 'originals')->count());
        $this->get('/gallery/trip')->assertNotFound();

        $photo = $album->photos()->first();
        $this->photos($album)
            ->callAction(TestAction::make('edit')->table($photo), ['alt_en' => 'Students on a trip', 'alt_fr' => 'Élèves en sortie', 'caption_en' => 'Our trip', 'caption_fr' => null])
            ->assertHasNoFormErrors();

        $this->assertSame('Élèves en sortie', $photo->fresh()->getTranslation('alt', 'fr'));
        $this->get('/gallery/trip')->assertOk()->assertSee('Students on a trip')->assertSee('Our trip');
    }

    public function test_gallery_rejects_svg_and_oversized_images(): void
    {
        $album = GalleryAlbum::create(['title' => ['en' => 'Trip'], 'slug' => 'trip']);

        foreach ([
            UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            UploadedFile::fake()->image('a.jpg')->size(5 * 1024 + 1),
            UploadedFile::fake()->image('a.png', 5001, 10),
        ] as $file) {
            $this->photos($album)
                ->callAction(TestAction::make('upload')->table(), ['files' => [$file], 'consent' => true])
                ->assertHasFormErrors();
        }

        $this->assertDatabaseCount('gallery_photos', 0);
    }

    public function test_album_with_photos_cannot_be_deleted(): void
    {
        $album = GalleryAlbum::create(['title' => ['en' => 'Trip'], 'slug' => 'trip']);
        $this->assertTrue(auth()->user()->can('delete', $album));

        GalleryPhoto::create(['album_id' => $album->id]);
        $this->assertFalse(auth()->user()->can('delete', $album));
    }
}
