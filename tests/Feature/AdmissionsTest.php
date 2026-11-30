<?php

namespace Tests\Feature;

use App\Enums\AdmissionItemType;
use App\Models\AdmissionItem;
use App\Models\Campus;
use App\Models\GradeLevel;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionsTest extends TestCase
{
    use RefreshDatabase;

    private function campus(string $slug, bool $primary = false): Campus
    {
        return Campus::create([
            'slug' => $slug, 'name' => ['en' => ucfirst($slug)], 'address' => ['en' => "{$slug} address"],
            'email' => "{$slug}@example.com", 'admissions_email' => "admissions-{$slug}@example.com",
            'phones' => ["+000 {$slug}"], 'country' => 'CI', 'is_published' => true, 'is_primary' => $primary,
        ]);
    }

    private function item(?Campus $campus, string $title, array $data = []): AdmissionItem
    {
        return AdmissionItem::create([
            'campus_id' => $campus?->id, 'type' => AdmissionItemType::Document, 'title' => ['en' => $title], 'is_published' => true, ...$data,
        ]);
    }

    private function grade(string $name, Campus ...$campuses): GradeLevel
    {
        $grade = GradeLevel::create(['name' => ['en' => $name], 'description' => ['en' => 'Text'], 'icon' => 'fa-school', 'is_published' => true]);
        $grade->campuses()->attach(collect($campuses)->pluck('id'));

        return $grade;
    }

    public function test_each_campus_only_shows_its_own_and_shared_information(): void
    {
        $abidjan = $this->campus('abidjan', true);
        $nigeria = $this->campus('nigeria');
        $this->item($abidjan, 'Abidjan document');
        $this->item($nigeria, 'Nigeria document');
        $this->item(null, 'Shared document');
        $this->grade('Abidjan class', $abidjan);
        $this->grade('Nigeria class', $nigeria);
        $this->grade('Shared class', $abidjan, $nigeria);
        $this->grade('Unassigned class');
        Page::create(['key' => Page::ADMISSIONS, 'content' => ['en' => ['footer_title' => 'Questions?']]]);

        $this->get('/admissions')
            ->assertSee(['Abidjan document', 'Shared document', 'Abidjan class', 'Shared class', 'admissions-abidjan@example.com', 'campus=nigeria'])
            ->assertDontSee('Nigeria document')
            ->assertDontSee('Nigeria class')
            ->assertDontSee('Unassigned class')
            ->assertDontSee('nigeria@example.com');

        $response = $this->get('/admissions?campus=nigeria')
            ->assertSee(['Nigeria document', 'Shared document', 'Nigeria class', 'Shared class', 'nigeria address', '+000 nigeria'])
            ->assertSee('href="mailto:admissions-nigeria@example.com"', false);

        foreach (['Abidjan document', 'Abidjan class', 'Unassigned class', 'abidjan address', 'abidjan@example.com', '+000 abidjan', '#contact"'] as $text) {
            $response->assertDontSee($text, false);
        }

        // Le choix du visiteur ne change pas les autres pages.
        $this->get('/')->assertSee('abidjan address');
        $this->get('/admissions?campus=unknown')->assertNotFound();
        $this->get('/admissions?campus[]=nigeria')->assertNotFound();

        $nigeria->update(['is_published' => false]);
        $this->get('/admissions?campus=nigeria')->assertNotFound();
        $this->get('/admissions')->assertDontSee('campus=nigeria');
    }

    public function test_only_published_and_translated_items_are_shown_in_order(): void
    {
        $campus = $this->campus('abidjan', true);
        $step = ['type' => AdmissionItemType::Step];
        $this->item($campus, 'Second step', [...$step, 'position' => 2, 'items' => ['en' => ['Point A', 'Point B']]]);
        $this->item($campus, 'First step', [...$step, 'position' => 1]);
        $this->item($campus, 'Hidden step', [...$step, 'is_published' => false]);
        $this->item($campus, 'x', [...$step, 'title' => ['fr' => 'Étape française']]);
        $this->item($campus, 'Next step', ['type' => AdmissionItemType::NextStep]);

        $this->get('/admissions')
            ->assertSeeInOrder(['First step', 'Second step', 'Point A', 'Point B', 'Next Steps', 'Next step'])
            ->assertDontSee('Hidden step')
            ->assertDontSee('Étape française')
            ->assertDontSee('Required Documents')
            ->assertDontSee('Available Classes');
    }

    public function test_empty_page_says_so_and_has_no_application_form(): void
    {
        $this->get('/admissions')->assertOk()->assertSee('will be available soon');

        $this->seedDemoContent();
        $response = $this->get('/admissions')->assertOk()->assertSee('Nursery 1 – 3')->assertDontSee('will be available soon');

        // Pas de collecte de données d'élèves, ni de chiffre de réussite non vérifié.
        $response->assertDontSee('application-form')->assertDontSee('Graduation Rate')
            ->assertDontSee('src="'.asset('images/students-college.jpg'), false);
    }

    public function test_texts_are_safe(): void
    {
        $campus = $this->campus('abidjan', true);
        $attack = '<script>alert(1)</script>';
        $this->item($campus, $attack, ['type' => AdmissionItemType::Step, 'description' => ['en' => $attack], 'items' => ['en' => [$attack]]]);
        Page::create(['key' => Page::ADMISSIONS, 'content' => ['en' => ['subtitle' => $attack, 'intro_title' => $attack, 'intro_body' => '<p onclick="alert(1)">Safe</p>'.$attack]]]);

        $this->get('/admissions')->assertOk()->assertSee('Safe')->assertDontSee('<script>alert', false)->assertDontSee('onclick="alert', false);
    }
}
