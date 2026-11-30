<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDemoContent();
    }

    /** @return array<string, array{string, string, string}> */
    public static function pages(): array
    {
        return [
            'accueil' => ['/', 'Our Educational Programs', 'info@excellenceinternationalschools.com'],
            'calendrier' => ['/academic-calendar', 'Academic Calendar 2025-2026', 'info@excellenceinternationalschools.com'],
            'admissions' => ['/admissions', 'Available Classes', 'admissions@excellenceinternationalschools.com'],
        ];
    }

    /** @return array<string, array{string}> */
    public static function urls(): array
    {
        return array_map(fn (array $page): array => [$page[0]], self::pages());
    }

    #[DataProvider('pages')]
    public function test_page_is_displayed(string $url, string $text, string $email): void
    {
        $this->get($url)
            ->assertOk()
            ->assertSee($text)
            ->assertSee($email)
            ->assertSee('<link rel="canonical" href="'.url($url).'">', false)
            ->assertDontSee('.html"', false)
            ->assertDontSee('href="#"', false)
            ->assertDontSee('@@', false);
    }

    #[DataProvider('urls')]
    public function test_local_images_exist(string $url): void
    {
        preg_match_all('~(?:src|data-image)="'.preg_quote(url('/'), '~').'/(images/[^"]+)"~', $this->get($url)->getContent(), $matches);

        $this->assertNotEmpty($matches[1]);

        foreach (array_unique($matches[1]) as $image) {
            // Comparaison sensible à la casse, même sur macOS.
            $this->assertContains(basename($image), scandir(public_path(dirname($image))));
        }
    }

    #[DataProvider('urls')]
    public function test_internal_anchors_exist_on_the_home_page(string $url): void
    {
        $home = $this->get('/')->getContent();
        preg_match_all('~href="(?:'.preg_quote(url('/'), '~').'/?)?#([\w-]+)"~', $this->get($url)->getContent(), $matches);

        $this->assertNotEmpty($matches[1]);

        foreach (array_unique($matches[1]) as $anchor) {
            $this->assertStringContainsString('id="'.$anchor.'"', $home);
        }
    }

    public function test_home_structured_data_comes_from_the_primary_campus(): void
    {
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $this->get('/')->getContent(), $matches);

        $this->assertCount(1, $matches[1]);

        $data = json_decode($matches[1][0], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $data['@context']);
        $this->assertSame('info@excellenceinternationalschools.com', $data['email']);
        $this->assertSame('CI', $data['address']['addressCountry']);
        $this->assertCount(3, $data['hasOfferCatalog']['itemListElement']);

        // Informations non validées ou non affichées sur le site.
        foreach (['aggregateRating', 'geo', 'foundingDate', 'gradesOffered'] as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
    }

    public function test_language_switcher_is_only_on_the_home_page(): void
    {
        $this->get('/')->assertSee('data-lang="fr"', false);
        $this->get('/admissions')->assertDontSee('data-lang=', false);
    }

    public function test_unvalidated_pages_are_not_published(): void
    {
        foreach (['library-catalog', 'faculty-directory', 'partnerships'] as $page) {
            $this->get("/{$page}")->assertNotFound();
        }
    }

    public function test_sitemap_only_lists_existing_pages(): void
    {
        $sitemap = simplexml_load_file(public_path('sitemap.xml'));

        $this->assertCount(3, $sitemap->url);

        foreach ($sitemap->url as $entry) {
            $this->get(parse_url((string) $entry->loc, PHP_URL_PATH))->assertOk();
        }
    }
}
