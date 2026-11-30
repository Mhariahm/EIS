<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LegacyRedirectsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function redirects(): array
    {
        return [
            'accueil' => ['/index.html', '/'],
            'accueil avec majuscule' => ['/Index.html', '/'],
            'calendrier' => ['/academic-calendar.html', '/academic-calendar'],
            'admissions' => ['/admissions.html', '/admissions'],
        ];
    }

    #[DataProvider('redirects')]
    public function test_old_url_redirects_permanently(string $old, string $new): void
    {
        $this->get($old)->assertStatus(301)->assertRedirect($new);
        $this->get($new)->assertOk();
    }
}
