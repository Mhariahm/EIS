<?php

namespace Tests\Feature;

use App\Enums\CalendarEventType;
use App\Enums\PostType;
use App\Enums\Role;
use App\Filament\Pages\Translations;
use App\Mail\ConfirmNewsletter;
use App\Models\AcademicYear;
use App\Models\AdmissionItem;
use App\Models\Campus;
use App\Models\ContactMessage;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\GradeLevel;
use App\Models\NewsCategory;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Setting;
use App\Models\Stat;
use App\Models\Testimonial;
use App\Providers\AppServiceProvider;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Text;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        '', '/academic-calendar', '/admissions', '/news', '/news/article',
        '/gallery', '/gallery/album', '/privacy',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['eis.indexable' => true]);
        $this->seedDemoContent();

        $category = NewsCategory::factory()->create(['slug' => 'life', 'name' => ['en' => 'EN life']]);
        Post::factory()->published()->for($category, 'category')->create([
            'slug' => 'article', 'title' => ['en' => 'EN title'], 'excerpt' => ['en' => 'EN excerpt'], 'body' => ['en' => '<p>EN body</p>'],
        ]);
        $album = GalleryAlbum::create(['slug' => 'album', 'title' => ['en' => 'EN album'], 'is_published' => true]);
        GalleryPhoto::create(['album_id' => $album->id, 'alt' => ['en' => 'EN photo'], 'caption' => ['en' => 'EN caption']])
            ->addMedia(UploadedFile::fake()->image('a.jpg', 900, 600))->toMediaCollection(GalleryPhoto::IMAGE);
        Page::where('key', 'privacy')->sole()->update(['is_published' => true, 'content' => ['en' => ['title' => 'EN policy', 'body' => '<p>EN policy text</p>']]]);
    }

    private function toFrench(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => array_map($this->toFrench(...), $value),
            is_string($value) && str_starts_with($value, '<p>') => '<p>Texte traduit</p>',
            default => 'Texte traduit '.substr(md5((string) $value), 0, 6),
        };
    }

    /** Traduit tous les contenus de test. */
    private function translateEverything(): void
    {
        foreach ([Campus::class, Program::class, Stat::class, Testimonial::class, GradeLevel::class, AdmissionItem::class, NewsCategory::class, Post::class, GalleryAlbum::class, GalleryPhoto::class] as $model) {
            $model::all()->each(fn ($record) => $this->translateRecord($record));
        }

        foreach (AcademicYear::all() as $year) {
            $year->terms->each(fn ($record) => $this->translateRecord($record));
            $year->events->each(fn ($record) => $this->translateRecord($record));
        }

        foreach (Page::all() as $page) {
            $page->update(['content' => ['en' => $page->content['en'] ?? [], 'fr' => $this->toFrench($page->content['en'] ?? [])]]);
        }

        $setting = Setting::sole();
        $value = $setting->value;

        foreach (['footer_description', 'copyright'] as $field) {
            $value[$field]['fr'] = $this->toFrench($value[$field]['en']);
        }

        $setting->update(['value' => $value]);
    }

    private function translateRecord($record): void
    {
        foreach ($record->getTranslatableAttributes() as $field) {
            if (filled($source = $record->getTranslation($field, 'en', false))) {
                $record->setTranslation($field, 'fr', $this->toFrench($source));
            }
        }

        $record->save();
    }

    private function dom(string $url): HTMLDocument
    {
        return HTMLDocument::createFromString($this->get($url)->assertOk()->getContent(), LIBXML_NOERROR);
    }

    /** @return array<string, string> */
    private function hreflang(string $url): array
    {
        $links = [];

        foreach ($this->dom($url)->querySelectorAll('link[rel="alternate"][hreflang]') as $link) {
            $links[$link->getAttribute('hreflang')] = $link->getAttribute('href');
        }

        return $links;
    }

    public function test_french_stays_hidden_until_everything_is_translated(): void
    {
        foreach (self::PAGES as $page) {
            $this->get('/fr'.$page)->assertNotFound();
            $dom = $this->dom($page ?: '/');
            $this->assertNull($dom->querySelector('.lang-btn'), $page);
            $this->assertNull($dom->querySelector('link[hreflang]'), $page);
            $this->assertSame('en', $dom->documentElement->getAttribute('lang'));
        }

        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/fr');
    }

    public function test_translated_pages_contain_no_english_at_all(): void
    {
        // Toutes les variantes d'affichage : dates provisoires, examens, événement avec un lieu.
        $year = AcademicYear::sole();
        $year->events()->create(['type' => CalendarEventType::Exam, 'title' => ['en' => 'EN exam'], 'starts_on' => '2026-06-01', 'is_tentative' => true]);
        Post::factory()->published()->for(NewsCategory::firstWhere('slug', 'life'), 'category')->create([
            'slug' => 'event', 'type' => PostType::Event, 'event_starts_at' => '2026-12-10 09:00', 'event_location' => ['en' => 'EN hall'],
        ]);
        $this->translateEverything();

        // Libellés différents dans les deux langues, sans variable ni pluriel.
        $english = array_filter(
            array_keys(array_filter(File::json(lang_path('fr.json')), fn ($french, $english) => $french !== $english, ARRAY_FILTER_USE_BOTH)),
            fn (string $text): bool => ! str_contains($text, ':') && ! str_contains($text, '|') && preg_match('/\A[A-Z]/', $text) === 1,
        );
        $this->assertGreaterThan(80, count($english));

        foreach ([...self::PAGES, '/news/event', '/news?category=life'] as $page) {
            $dom = $this->dom('/fr'.$page);
            $this->assertSame('fr', $dom->documentElement->getAttribute('lang'));

            foreach ($dom->querySelectorAll('script, style, noscript, .language-badge, .lang-btn') as $element) {
                $element->remove();
            }

            $texts = [];
            $this->collectTexts($dom->documentElement, $texts);

            foreach ($texts as $text) {
                $this->assertNotContains($text, $english, "Libellé anglais sur /fr{$page}");
                $this->assertStringStartsNotWith('EN ', $text, "Contenu anglais sur /fr{$page}");
                $this->assertDoesNotMatchRegularExpression(
                    '/\b(January|February|March|April|June|July|August|September|October|November|December|Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday|week|weeks|Academic|Photo gallery|School is|deleted)\b/',
                    $text,
                    "Anglais sur /fr{$page}",
                );
            }
        }
    }

    /** Textes et attributs lus par les visiteurs, les lecteurs d'écran et les moteurs de recherche. */
    private function collectTexts($node, array &$texts): void
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof Text) {
                $texts[] = trim(preg_replace('/\s+/', ' ', $child->data));
            } elseif ($child instanceof Element) {
                foreach (['alt', 'title', 'aria-label', 'placeholder', 'data-title', 'data-description', 'data-whatsapp', 'data-email', 'data-sending', 'content'] as $name) {
                    if ($child->hasAttribute($name)) {
                        $texts[] = trim($child->getAttribute($name));
                    }
                }

                $this->collectTexts($child, $texts);
            }
        }

        $texts = array_values(array_filter($texts));
    }

    public function test_every_interface_text_has_a_french_version(): void
    {
        $french = File::json(lang_path('fr.json'));
        $groups = array_map(fn ($file) => strtolower($file->getFilenameWithoutExtension()), [
            ...File::allFiles(base_path('vendor/laravel/framework/src/Illuminate/Translation/lang')),
            ...File::files(lang_path('fr')),
        ]);
        $used = array_values(Page::LEGAL);

        foreach ([...File::allFiles(resource_path('views')), ...File::allFiles(app_path())] as $file) {
            preg_match_all("/(?:__|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $matches);
            array_push($used, ...array_map('stripslashes', $matches[1]));
        }

        $this->assertGreaterThan(100, count(array_unique($used)));

        foreach (array_unique($used) as $text) {
            $this->assertArrayHasKey($text, $french);
            $this->assertNotSame('', trim($french[$text]));
            // Sinon, Laravel peut renvoyer tout un fichier de traduction (selon le système).
            $this->assertNotContains(strtolower($text), $groups);

            preg_match_all('/:[a-z]+/', $text, $expected);
            preg_match_all('/:[a-z]+/', $french[$text], $actual);
            $this->assertEqualsCanonicalizing(array_unique($expected[0]), array_unique($actual[0]), $text);
        }
    }

    /** @return array<string, array{callable(): mixed, array<int, string>}> */
    public static function missingTexts(): array
    {
        $all = self::PAGES;
        $forget = fn (string $model, string $field) => fn () => $model::query()->first()->forgetTranslation($field, 'fr')->save();

        return [
            'programme' => [$forget(Program::class, 'description'), $all],
            'image de programme' => [$forget(Program::class, 'image_alt'), $all],
            'un point fort sur deux' => [fn () => Program::first()->setTranslation('features', 'fr', ['Un seul'])->save(), $all],
            'campus' => [fn () => Campus::firstWhere('slug', 'abidjan')->forgetTranslation('hours', 'fr')->save(), $all],
            'chiffre clé' => [$forget(Stat::class, 'label'), $all],
            'témoignage' => [$forget(Testimonial::class, 'author_role'), $all],
            'pied de page' => [function () {
                $setting = Setting::sole();
                $value = $setting->value;
                $value['copyright']['fr'] = ' ';
                $setting->update(['value' => $value]);
            }, $all],
            'texte vide de l\'accueil' => [function () {
                $page = Page::firstWhere('key', Page::HOME);
                $content = $page->content;
                $content['fr']['about_body'] = '<p>&nbsp;</p>';
                $page->update(['content' => $content]);
            }, $all],
            'date du calendrier' => [fn () => AcademicYear::sole()->events()->whereNotNull('description->en')->first()->forgetTranslation('description', 'fr')->save(), ['/academic-calendar']],
            'trimestre' => [fn () => AcademicYear::sole()->terms()->first()->forgetTranslation('name', 'fr')->save(), ['/academic-calendar']],
            'classe' => [$forget(GradeLevel::class, 'subtitle'), ['/admissions']],
            'document d\'admission' => [$forget(AdmissionItem::class, 'title'), ['/admissions']],
            'article' => [fn () => Post::firstWhere('slug', 'article')->forgetTranslation('excerpt', 'fr')->save(), ['/news', '/news/article']],
            'catégorie' => [fn () => NewsCategory::firstWhere('slug', 'life')->forgetTranslation('name', 'fr')->save(), ['/news', '/news/article']],
            'album' => [$forget(GalleryAlbum::class, 'title'), ['/gallery', '/gallery/album']],
            'photo' => [$forget(GalleryPhoto::class, 'alt'), ['/gallery', '/gallery/album']],
            'page légale' => [function () {
                $page = Page::firstWhere('key', 'privacy');
                $page->update(['content' => ['en' => $page->content['en']]]);
            }, ['/privacy']],
        ];
    }

    /** @param array<int, string> $hidden */
    #[DataProvider('missingTexts')]
    public function test_one_missing_text_hides_only_the_affected_pages_and_links(callable $remove, array $hidden): void
    {
        $this->translateEverything();
        $remove();

        foreach (self::PAGES as $page) {
            $isHidden = in_array($page, $hidden, true);
            $this->get('/fr'.$page)->assertStatus($isHidden ? 404 : 200);
            $this->assertSame($isHidden ? [] : ['en', 'fr', 'x-default'], array_keys($this->hreflang($page ?: '/')), $page);
        }

        // Aucun lien du site ne mène à une page masquée.
        foreach (array_diff(self::PAGES, $hidden) as $page) {
            foreach ($this->dom('/fr'.$page)->querySelectorAll('a[href]') as $link) {
                $href = $link->getAttribute('href');

                if (str_starts_with($href, url('/'))) {
                    $this->get($href)->assertOk();
                }
            }
        }

        foreach (simplexml_load_string($this->get('/sitemap.xml')->getContent())->url as $entry) {
            $this->get((string) $entry->loc)->assertOk();
        }
    }

    public function test_optional_texts_are_never_replaced_by_english(): void
    {
        $this->translateEverything();
        GalleryPhoto::sole()->forgetTranslation('caption', 'fr')->save();

        $this->get('/fr/gallery/album')->assertOk()->assertDontSee('EN caption');
        $this->get('/gallery/album')->assertSee('EN caption');

        $this->actingAs($this->userWithRole(Role::Admin));
        Post::firstWhere('slug', 'article')->forgetTranslation('title', 'fr')->save();
        $this->get('/admin')->assertOk();
        // Dans l'administration, l'anglais sert de repère.
        $this->assertSame('EN title', Post::firstWhere('slug', 'article')->title);
    }

    public function test_hreflang_links_are_reciprocal_and_pages_are_self_canonical(): void
    {
        $this->translateEverything();

        foreach (self::PAGES as $page) {
            $english = url($page ?: '/');
            $french = url('/fr'.$page);
            $expected = ['en' => $english, 'fr' => $french, 'x-default' => $english];

            foreach ([$english => 'en_US', $french => 'fr_FR'] as $url => $code) {
                $dom = $this->dom($url);
                $this->assertSame($expected, $this->hreflang($url));
                $this->assertSame($url, $dom->querySelector('link[rel="canonical"]')->getAttribute('href'));
                $this->assertSame($url, $dom->querySelector('meta[property="og:url"]')->getAttribute('content'));
                $this->assertSame($code, $dom->querySelector('meta[property="og:locale"]')->getAttribute('content'));
                $this->assertSame('index, follow', $dom->querySelector('meta[name="robots"]')->getAttribute('content'));
                $this->assertSame(1, $dom->querySelectorAll('h1')->length, $url);

                $switcher = [];

                foreach ($dom->querySelectorAll('a.lang-btn') as $link) {
                    $switcher[$link->getAttribute('hreflang')] = $link->getAttribute('href');
                }

                $this->assertSame(['en' => $english, 'fr' => $french], $switcher, 'Le choix de langue garde la page.');
            }
        }
    }

    public function test_campus_filter_and_page_number_are_handled(): void
    {
        $campus = Campus::firstWhere('slug', 'nigeria');
        $campus->update(['address' => ['en' => 'EN address'], 'is_published' => true]);
        $category = NewsCategory::firstWhere('slug', 'life');
        Post::factory()->published()->count(10)->for($category, 'category')->create();
        $this->translateEverything();

        // Le campus choisi est conservé ; celui par défaut n'est pas répété dans l'adresse.
        $this->assertSame(
            ['en' => url('/admissions?campus=nigeria'), 'fr' => url('/fr/admissions?campus=nigeria'), 'x-default' => url('/admissions?campus=nigeria')],
            $this->hreflang('/admissions?campus=nigeria'),
        );
        $this->assertSame(url('/admissions'), $this->dom('/admissions?campus=abidjan&utm_source=x')->querySelector('link[rel="canonical"]')->getAttribute('href'));
        $this->get('/fr/admissions?campus=unknown')->assertNotFound();

        $this->assertSame(url('/fr/news?page=2'), $this->dom('/fr/news?page=2')->querySelector('link[rel="canonical"]')->getAttribute('href'));
        $this->assertSame([], $this->hreflang('/fr/news?page=2'));
        $this->assertSame('noindex, follow', $this->dom('/fr/news?category=life')->querySelector('meta[name="robots"]')->getAttribute('content'));
        $this->assertSame([], $this->hreflang('/fr/news?category=life'));

        $this->get('/news?page[]=2')->assertOk();
    }

    public function test_empty_pages_are_not_indexed(): void
    {
        AcademicYear::sole()->unpublish();
        Post::query()->delete();

        foreach (['/academic-calendar', '/news'] as $page) {
            $this->assertSame('noindex, follow', $this->dom($page)->querySelector('meta[name="robots"]')->getAttribute('content'));
            $this->get('/sitemap.xml')->assertDontSee('<loc>'.url($page).'</loc>', false);
        }
    }

    public function test_french_dates_are_in_french_order(): void
    {
        $date = fn (string $value) => CarbonImmutable::parse($value);
        app()->setLocale('fr');

        $this->assertSame('lundi 22 décembre 2025 – lundi 5 janvier 2026', DateRange::long($date('2025-12-22'), $date('2026-01-05')));
        $this->assertSame('10 décembre 2026 – 12 décembre 2026', DateRange::medium($date('2026-12-10'), $date('2026-12-12')));
        $this->assertStringContainsString('11 sept. 2026', DateRange::days($date('2026-07-27'), $date('2026-09-11')));
    }

    public function test_french_forms_answer_in_french_and_stay_on_the_french_site(): void
    {
        Queue::fake();
        $this->translateEverything();
        $data = ['channel' => 'whatsapp', 'name' => 'Awa', 'email' => 'awa@example.com', 'category' => 'parent', 'subject' => 'Admission', 'message' => 'Bonjour'];

        $this->get('/fr')->assertSee('action="'.url('/fr/contact').'"', false)->assertSee('action="'.url('/fr/newsletter').'"', false);
        $this->followingRedirects()->post('/fr/contact', [...$data, 'email' => 'x', 'subject' => ''])
            ->assertSee('pas été envoyé')
            ->assertSee('Le champ « adresse e-mail » doit être une adresse e-mail valide.')
            ->assertSee('Le champ « objet » est obligatoire.');

        $response = $this->post('/fr/contact', $data)->assertRedirect(url('/fr').'#contact');
        $this->assertStringContainsString(rawurlencode('Nom : Awa'), $response->getSession()->get('whatsapp_url'));
        $this->followingRedirects()->post('/fr/contact', $data)->assertSee('Votre message a été enregistré.');
    }

    public function test_message_is_kept_even_if_french_was_just_hidden(): void
    {
        Queue::fake();

        $this->followingRedirects()
            ->post('/fr/contact', ['channel' => 'email', 'name' => 'Awa', 'email' => 'awa@example.com', 'category' => 'parent', 'subject' => 'Admission', 'message' => 'Bonjour'])
            ->assertOk()
            ->assertSee('Your message has been saved');

        $this->assertSame(1, ContactMessage::count());
    }

    public function test_newsletter_uses_the_language_of_the_subscriber(): void
    {
        $this->translateEverything();
        Mail::fake();

        $this->from('/fr/admissions')->post('/fr/newsletter', ['newsletter_email' => 'awa@example.com'])->assertRedirect(url('/fr/admissions').'#newsletter');
        $mail = Mail::sent(ConfirmNewsletter::class)->sole();
        $mail->assertSeeInText('Confirmer mon inscription');
        $mail->assertDontSeeInText('Confirm my subscription');
        $this->assertStringStartsWith(url('/fr/newsletter/confirm'), $mail->url);

        $this->get($mail->url)->assertOk()->assertSee('Confirmez votre inscription')->assertSee('noindex, nofollow', false)->assertDontSee('rel="canonical"', false);
        $this->post($mail->url)->assertOk()->assertSee('Inscription confirmée');

        $url = NewsletterSubscriber::sole()->unsubscribeUrl();
        $this->assertStringStartsWith(url('/fr/newsletter/unsubscribe'), $url);
        $this->post($url)->assertOk()->assertSee('Vous êtes désinscrit');
    }

    public function test_structured_data_matches_the_visible_page(): void
    {
        $this->translateEverything();
        $data = function (string $url): ?array {
            $dom = $this->dom($url);
            $script = $dom->querySelector('script[type="application/ld+json"]');

            return $script ? [json_decode($script->textContent, true, flags: JSON_THROW_ON_ERROR), $dom->body->textContent] : null;
        };

        foreach (['/', '/fr'] as $url) {
            [$school, $text] = $data($url);
            $this->assertSame('EducationalOrganization', $school['@type']);
            $this->assertSame(url($url), $school['url']);

            foreach ([$school['name'], $school['description'], $school['telephone'], $school['email'], $school['address']['streetAddress'], ...array_column(array_column($school['hasOfferCatalog']['itemListElement'], 'itemOffered'), 'name')] as $value) {
                $this->assertStringContainsString($value, $text);
            }
        }

        [$article, $text] = $data('/fr/news/article');
        $this->assertSame('NewsArticle', $article['@type']);
        $this->assertSame('fr', $article['inLanguage']);
        $this->assertSame(url('/fr/news/article'), $article['mainEntityOfPage']);
        $this->assertStringContainsString($article['headline'], $text);
        $this->assertStringContainsString($article['description'], $text);

        $event = Post::firstWhere('slug', 'article');
        $event->update(['type' => PostType::Event, 'event_starts_at' => '2026-12-10 09:00', 'event_ends_at' => '2026-12-12 17:00']);
        $this->assertNull($data('/news/article'), 'Pas d\'événement sans lieu affiché.');

        $event->update(['event_location' => ['en' => 'School hall', 'fr' => 'Salle de l\'école']]);
        [$english, $text] = $data('/news/article');
        $this->assertSame(['Event', '2026-12-10', '2026-12-12'], [$english['@type'], $english['startDate'], $english['endDate']]);
        $this->assertStringContainsString('School hall', $text);
        $this->assertSame('Salle de l\'école', $data('/fr/news/article')[0]['location']['name']);

        $event->forgetTranslation('event_location', 'fr')->save();
        $this->get('/fr/news/article')->assertNotFound();
        $this->assertNull($data('/admissions'));
    }

    public function test_sitemap_lists_complete_pages_with_their_languages(): void
    {
        $this->translateEverything();
        Post::factory()->create(['slug' => 'draft']);
        Post::factory()->scheduled()->create(['slug' => 'scheduled']);
        Post::factory()->published()->create(['slug' => 'english-only']);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $urls = array_map(fn ($entry) => (string) $entry->loc, iterator_to_array($xml->url, false));

        $this->assertSame($urls, array_unique($urls));

        foreach (self::PAGES as $page) {
            $this->assertContains(url($page ?: '/'), $urls);
            $this->assertContains(url('/fr'.$page), $urls);
        }

        $this->assertContains(url('/news/english-only'), $urls);

        foreach (['/fr/news/english-only', '/news/draft', '/news/scheduled', '/terms', '/admin', '/preview/news/1'] as $url) {
            $this->assertNotContains(url($url), $urls);
        }

        foreach ($xml->url as $entry) {
            $alternates = [];

            foreach ($entry->children('http://www.w3.org/1999/xhtml')->link as $link) {
                $alternates[(string) $link->attributes()->hreflang] = (string) $link->attributes()->href;
            }

            $this->assertSame($this->hreflang((string) $entry->loc), $alternates, (string) $entry->loc);
        }
    }

    public function test_nothing_is_indexed_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee("User-agent: *\nDisallow: /admin\n", false)
            ->assertSee('Sitemap: '.url('/sitemap.xml'));

        config(['eis.indexable' => false]);

        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('/robots.txt')->getContent());
        $this->get('/sitemap.xml')->assertNotFound();
        $this->get('/')->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->assertFalse((require config_path('eis.php'))['indexable']);
    }

    public function test_preview_has_no_public_seo_data(): void
    {
        $post = Post::factory()->create(['title' => ['en' => 'Draft', 'fr' => 'Brouillon']]);
        $this->actingAs($this->userWithRole(Role::Editor));

        foreach (['en' => 'Draft', 'fr' => 'Brouillon'] as $locale => $title) {
            $this->get("/preview/news/{$post->id}?locale={$locale}")
                ->assertOk()->assertSee($title)
                ->assertSee('noindex, nofollow', false)
                ->assertDontSee('application/ld+json', false)
                ->assertDontSee('hreflang', false)
                ->assertDontSee('rel="canonical"', false);
        }
    }

    public function test_team_sees_what_to_translate_with_links_it_can_use(): void
    {
        Filament::setCurrentPanel('admin');
        $program = Program::first();
        $grade = GradeLevel::first();
        $link = fn (string $path) => 'href="'.url($path).'"';

        $this->actingAs($this->userWithRole(Role::Editor));
        Livewire::test(Translations::class)
            ->assertSee('À traduire')
            ->assertSee('Programme « '.$program->getTranslation('title', 'en').' » : description')
            ->assertSee($link("/admin/programs/{$program->id}/edit"), false)
            ->assertDontSee($link("/admin/grade-levels/{$grade->id}/edit"), false)
            ->assertDontSee('/admin/campuses/', false);

        $this->actingAs($this->userWithRole(Role::Secretary));
        Livewire::test(Translations::class)
            ->assertSee($link("/admin/grade-levels/{$grade->id}/edit"), false)
            ->assertDontSee($link("/admin/programs/{$program->id}/edit"), false);

        $this->translateEverything();
        $this->app->forgetScopedInstances();
        Livewire::test(Translations::class)->assertSee('En ligne')->assertDontSee('À traduire')->assertSee('Aucun texte manquant');
    }

    public function test_public_urls_never_come_from_the_request_in_production(): void
    {
        config(['app.url' => 'https://school.example']);
        $this->app['env'] = 'production';

        try {
            (new AppServiceProvider($this->app))->boot();
            $this->assertSame('https://school.example/admissions', route('admissions'));
        } finally {
            URL::forceRootUrl(null);
            URL::forceScheme(null);
            $this->app['env'] = 'testing';
        }
    }

    public function test_pages_are_usable_without_javascript_and_with_a_keyboard(): void
    {
        foreach (['/', '/academic-calendar', '/admissions'] as $url) {
            $dom = $this->dom($url);
            $this->assertStringContainsString('.loading-screen', $dom->querySelector('noscript')->textContent);
            $this->assertSame('#main', $dom->querySelector('.skip-link')->getAttribute('href'));
            $this->assertNotNull($dom->querySelector('main#main'));
            $this->assertSame('false', $dom->querySelector('button.hamburger[aria-controls="main-menu"]')->getAttribute('aria-expanded'));
            $this->assertNotNull($dom->getElementById('main-menu'));
        }

        $dialog = $this->dom('/')->querySelector('[role="dialog"][aria-modal="true"]');
        $this->assertNotNull($dialog->ownerDocument->getElementById($dialog->getAttribute('aria-labelledby')));
    }
}
