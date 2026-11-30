<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Page;
use App\Models\Program;
use App\Models\Setting;
use App\Models\Stat;
use App\Models\Testimonial;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoContentSeeder;
use Database\Seeders\DemoSchoolSeeder;
use Database\Seeders\StructureSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    private const URLS = ['/', '/academic-calendar', '/admissions', '/news', '/gallery'];

    private function updateHome(array $texts): void
    {
        $page = Page::where('key', Page::HOME)->sole();
        $content = $page->content ?? [];
        $content['en'] = [...($content['en'] ?? []), ...$texts];
        $page->update(['content' => $content]);
    }

    public function test_site_works_without_any_content(): void
    {
        foreach (self::URLS as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Excellence International Schools')
                ->assertDontSee('href="#"', false)
                ->assertDontSee('#contact"', false)
                ->assertDontSee('#maps"', false)
                ->assertDontSee('Follow Us');
        }
    }

    public function test_production_seed_creates_the_structure_without_demo_content(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('settings', 1);
        $this->assertDatabaseCount('pages', 6);

        foreach (['campuses', 'programs', 'stats', 'testimonials', 'posts', 'academic_years', 'grade_levels', 'admission_items'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        foreach (self::URLS as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_seeders_never_duplicate_or_overwrite_content(): void
    {
        $this->seedDemoContent();

        $this->updateHome(['hero_motto' => 'Edited motto']);
        Program::where('slug', 'english')->sole()->update(['title' => ['en' => 'Edited program']]);
        Campus::where('slug', 'abidjan')->sole()->update(['email' => 'edited@example.com']);
        Stat::where('label->en', 'Students')->sole()->update(['value' => '600+']);
        $setting = Setting::sole();
        $setting->update(['value' => [...$setting->value, 'name' => 'Edited name']]);
        $media = DB::table('media')->count();

        $this->seed([StructureSeeder::class, DemoContentSeeder::class, DemoSchoolSeeder::class]);

        $this->get('/')->assertSee('Edited motto')->assertSee('Edited program')->assertSee('edited@example.com')->assertSee('600+')->assertSee('Edited name');
        $this->assertSame(5, $media);
        $this->assertDatabaseCount('media', $media);
        $this->assertDatabaseCount('campuses', 2);
        $this->assertDatabaseCount('programs', 3);
        $this->assertDatabaseCount('stats', 3);
        $this->assertDatabaseCount('testimonials', 1);
        $this->assertDatabaseCount('academic_years', 1);
        $this->assertDatabaseCount('calendar_events', 34);
        $this->assertDatabaseCount('grade_levels', 4);
        $this->assertDatabaseCount('admission_items', 12);
    }

    public function test_contact_details_come_from_a_single_place(): void
    {
        $this->seedDemoContent();

        Campus::where('slug', 'abidjan')->sole()->update([
            'address' => ['en' => 'New address'],
            'phones' => ['+225 01 02 03 04 05'],
            'email' => 'new@example.com',
            'admissions_email' => null,
            'whatsapp' => '2250102030405',
        ]);

        foreach (self::URLS as $url) {
            $this->get($url)
                ->assertSee('New address')
                ->assertSee('+225 01 02 03 04 05')
                ->assertSee('new@example.com')
                ->assertDontSee('050 594 4492')
                ->assertDontSee('excellenceinternationalschools.com');
        }

        // Le lien WhatsApp est créé par le serveur, après l'enregistrement.
        $this->get('/')->assertDontSee('2250102030405');
    }

    public function test_unconfirmed_nigeria_campus_is_hidden(): void
    {
        $this->seedDemoContent();
        $this->get('/')->assertDontSee('Nigeria');

        $campus = Campus::where('slug', 'nigeria')->sole();
        $campus->update(['is_published' => true]);
        $this->get('/')->assertDontSee('Nigeria');

        $campus->update(['address' => ['en' => 'Confirmed address']]);
        $this->get('/')->assertSeeInOrder(['01 BP Abidjan', 'Nigeria', 'Confirmed address']);
    }

    public function test_there_is_only_one_primary_campus(): void
    {
        $first = Campus::create(['name' => ['en' => 'A'], 'slug' => 'a', 'country' => 'CI', 'is_primary' => true]);
        $second = Campus::create(['name' => ['en' => 'B'], 'slug' => 'b', 'country' => 'NG', 'is_primary' => true]);

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);

        $first->refresh()->update(['is_primary' => true]);
        $this->assertSame(['a'], Campus::where('is_primary', true)->pluck('slug')->all());

        // La base de données le garantit aussi, sans passer par le modèle.
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('campuses')->where('slug', 'b')->update(['is_primary' => true]);
    }

    public function test_contact_form_only_offers_available_methods(): void
    {
        $this->seedDemoContent();
        $campus = Campus::where('slug', 'abidjan')->sole();

        $campus->update(['whatsapp' => null]);
        $this->get('/')->assertDontSee('id="whatsapp-method"', false)->assertSee('value="email" checked', false);

        $campus->update(['whatsapp' => '2250102030405', 'email' => null]);
        // L'e-mail reste proposé : le message est enregistré sur le site.
        $this->get('/')->assertSee('id="whatsapp-method"', false)->assertSee('id="email-method"', false);

        $campus->update(['whatsapp' => null]);
        $this->get('/')->assertDontSee('id="contact-form"', false)->assertDontSee('href="#contact"', false)->assertSee('id="maps"', false);
    }

    public function test_only_published_and_translated_items_are_shown_in_order(): void
    {
        $base = ['excerpt' => ['en' => 'x'], 'description' => ['en' => 'x'], 'icon' => 'fa-mosque', 'is_published' => true];
        Program::create([...$base, 'slug' => 'second', 'title' => ['en' => 'Second program'], 'position' => 2]);
        Program::create([...$base, 'slug' => 'first', 'title' => ['en' => 'First program'], 'position' => 1]);
        Program::create([...$base, 'slug' => 'draft', 'title' => ['en' => 'Draft program'], 'is_published' => false]);
        Program::create([...$base, 'slug' => 'french', 'title' => ['fr' => 'Programme français']]);
        Testimonial::create(['quote' => ['en' => 'Hidden quote'], 'author_name' => 'Hidden author']);
        Testimonial::create(['quote' => ['en' => 'Visible quote'], 'author_name' => 'Visible author', 'is_published' => true]);

        $this->get('/')
            ->assertSeeInOrder(['First program', 'Second program', 'Visible quote'])
            ->assertDontSee('Draft program')
            ->assertDontSee('Programme français')
            ->assertDontSee('Hidden author');
    }

    public function test_french_texts_are_available_to_the_language_switcher(): void
    {
        $this->seedDemoContent();

        $this->get('/')
            ->assertSee('data-text-fr="Excellence en Anglais"', false)
            ->assertSee('data-text-fr="Contacter le Bureau du Directeur"', false);

        // Ces textes ne doivent plus être fixés dans le JavaScript.
        $this->assertDoesNotMatchRegularExpression(
            "/'(hero\\.(motto|tagline|grades)|programs\\.|contact\\.(title|subtitle))/",
            file_get_contents(resource_path('js/translations.js')),
        );
    }

    public function test_texts_and_structured_data_cannot_inject_code(): void
    {
        $this->seedDemoContent();

        $attack = '</script><script>alert("x")</script>';
        $this->updateHome([
            'hero_title' => $attack,
            'hero_motto' => $attack,
            'seo_title' => $attack,
            'seo_description' => $attack,
            'about_highlights' => [$attack],
            'about_body' => '<p onclick="alert(1)">Safe</p>'.$attack.'<img src=x onerror=alert(1)>',
        ]);
        Program::where('slug', 'english')->sole()->update(['title' => ['en' => $attack, 'fr' => '" onclick="alert(1)']]);
        Campus::where('slug', 'abidjan')->sole()->update(['address' => ['en' => $attack], 'map_url' => 'https://evil.test/maps/embed?pb=1']);
        Setting::sole()->update(['value' => ['name' => $attack, 'socials' => ['facebook' => 'javascript:alert(1)']]]);

        $content = $this->get('/')->assertOk()->getContent();

        foreach (['<script>alert', ' onclick="', 'onerror=alert(1)>', 'evil.test', 'javascript:alert'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $content);
        }

        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $content, $match);
        $this->assertSame($attack, json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['name']);
    }

    public function test_social_links_appear_only_when_filled(): void
    {
        $this->seedDemoContent();
        $this->get('/')->assertDontSee('Follow Us');

        $setting = Setting::sole();
        $setting->update(['value' => [...$setting->value, 'socials' => ['facebook' => 'https://www.facebook.com/example', 'x' => null]]]);

        $this->get('/admissions')->assertSee('Follow Us')->assertSee('href="https://www.facebook.com/example"', false)->assertDontSee('Follow us on X');
    }

    public function test_notification_email_is_never_public(): void
    {
        $this->seedDemoContent();
        $setting = Setting::sole();
        $setting->update(['value' => [...$setting->value, 'notification_email' => 'private@example.com']]);

        foreach (self::URLS as $url) {
            $this->get($url)->assertDontSee('private@example.com');
        }
    }

    public function test_legal_page_and_link_need_publication_and_content(): void
    {
        $this->seed(StructureSeeder::class);
        $page = Page::where('key', 'privacy')->sole();

        foreach ([
            ['is_published' => true],
            ['is_published' => true, 'content' => ['en' => ['title' => 'Privacy', 'body' => '<p></p>']]],
            ['is_published' => true, 'content' => ['fr' => ['title' => 'Vie privée', 'body' => '<p>Texte</p>']]],
            ['is_published' => false, 'content' => ['en' => ['title' => 'Privacy', 'body' => '<p>Text</p>']]],
        ] as $state) {
            $page->update($state);
            $this->get('/privacy')->assertNotFound();
            $this->get('/')->assertDontSee('/privacy"', false);
        }

        $page->update(['is_published' => true, 'content' => ['en' => ['title' => 'Privacy', 'body' => '<p>Our policy</p><script>alert(1)</script>']]]);
        $this->get('/privacy')->assertOk()->assertSee('Our policy')->assertDontSee('alert(1)', false);
        $this->get('/')->assertSee('/privacy"', false)->assertDontSee('/terms"', false);
        $this->get('/home')->assertNotFound();
    }
}
