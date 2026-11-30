<?php

namespace Tests\Feature;

use App\Enums\CalendarEventType;
use App\Enums\HolidayCategory;
use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Support\DateRange;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private function campus(string $slug, array $data = []): Campus
    {
        return Campus::create([
            'slug' => $slug,
            'name' => ['en' => ucfirst($slug)],
            'address' => ['en' => "{$slug} address"],
            'email' => "{$slug}@example.com",
            'country' => 'CI',
            'is_published' => true,
            ...$data,
        ]);
    }

    private function year(Campus $campus, int $start = 2026, string $event = 'Open Day'): AcademicYear
    {
        $year = AcademicYear::create([
            'campus_id' => $campus->id,
            'label' => $start.'-'.($start + 1),
            'starts_on' => "{$start}-09-14",
            'ends_on' => ($start + 1).'-09-10',
        ]);
        $term = $year->terms()->create(['name' => ['en' => 'First Term'], 'starts_on' => "{$start}-09-14", 'ends_on' => "{$start}-12-18"]);
        $year->events()->create([
            'academic_term_id' => $term->id,
            'type' => CalendarEventType::Activity,
            'title' => ['en' => $event],
            'starts_on' => "{$start}-11-03",
        ]);

        return $year;
    }

    public function test_calendar_without_a_published_year_says_so(): void
    {
        $this->year($this->campus('abidjan'));

        $this->get('/academic-calendar')->assertOk()->assertSee('will be available soon')->assertDontSee('2026-2027');
    }

    public function test_campuses_never_share_calendar_dates_or_contacts(): void
    {
        $abidjan = $this->campus('abidjan', ['is_primary' => true]);
        $nigeria = $this->campus('nigeria');
        $this->year($abidjan, event: 'Abidjan event')->publish();

        $this->get('/academic-calendar')->assertSee('Abidjan event')->assertDontSee('campus=nigeria');

        $this->year($nigeria, event: 'Nigeria event')->publish();

        $this->get('/academic-calendar')
            ->assertSee('Abidjan event')
            ->assertSee('campus=nigeria')
            ->assertSee('href="'.url('/').'#contact"', false)
            ->assertDontSee('Nigeria event')
            ->assertDontSee('nigeria@example.com');
        $this->get('/academic-calendar?campus=nigeria')
            ->assertSee('Nigeria event')
            ->assertSee('nigeria address')
            ->assertSee('nigeria@example.com')
            ->assertDontSee('Abidjan event')
            ->assertDontSee('abidjan address')
            ->assertDontSee('abidjan@example.com')
            // Le formulaire et la carte de l'accueil concernent Abidjan.
            ->assertDontSee('#contact"', false)
            ->assertDontSee('#maps"', false);
        $this->get('/academic-calendar?campus=unknown')->assertNotFound();
        $this->get('/academic-calendar?campus[]=nigeria')->assertNotFound();
    }

    public function test_only_secondary_campus_calendar_is_clearly_named(): void
    {
        $this->campus('abidjan', ['is_primary' => true]);
        $nigeria = $this->campus('nigeria');
        $this->year($nigeria)->publish();

        $this->get('/academic-calendar')
            ->assertSee('<p class="campus-selector">Nigeria</p>', false)
            ->assertSee('nigeria address')
            ->assertDontSee('abidjan address');
        $this->get('/academic-calendar?campus=abidjan')->assertNotFound();

        $nigeria->update(['is_published' => false]);
        $this->get('/academic-calendar')->assertSee('will be available soon')->assertDontSee('2026-2027');
        $this->get('/academic-calendar?campus=nigeria')->assertNotFound();
    }

    /** @return array<string, array{callable(AcademicYear): mixed, string}> */
    public static function problems(): array
    {
        return [
            'année non vérifiée' => [fn ($year) => $year->update(['is_confirmed' => false]), 'ne sont pas vérifiées'],
            'sans trimestre' => [function ($year) {
                $year->events()->delete();
                $year->terms()->delete();
            }, 'au moins un trimestre'],
            'trimestre non vérifié' => [fn ($year) => $year->terms()->update(['is_confirmed' => false]), 'non vérifiés'],
            'date non vérifiée' => [fn ($year) => $year->events()->update(['is_confirmed' => false]), 'non vérifiés'],
            'trimestres qui se chevauchent' => [fn ($year) => $year->terms()->create(['name' => ['en' => 'Second'], 'starts_on' => '2026-12-18', 'ends_on' => '2027-04-01']), 'chevauche le trimestre'],
            'date hors de l\'année' => [fn ($year) => $year->events()->update(['starts_on' => '2026-09-13']), 'en dehors'],
            'fin hors de l\'année' => [fn ($year) => $year->events()->update(['ends_on' => '2027-09-11']), 'en dehors'],
            'fin avant le début' => [fn ($year) => $year->events()->update(['ends_on' => '2026-11-02']), 'avant de commencer'],
            'sans texte anglais' => [fn ($year) => $year->events()->first()->replaceTranslations('title', ['fr' => 'Fête'])->save(), 'texte anglais'],
            'ancienne année dans un texte' => [fn ($year) => $year->events()->first()->update(['description' => ['fr' => 'Rentrée 2025']]), 'autre année (2025)'],
            'années qui se chevauchent' => [fn ($year) => AcademicYear::create(['campus_id' => $year->campus_id, 'label' => '2027-2028', 'starts_on' => '2027-09-10', 'ends_on' => '2028-07-01']), 'chevauche une autre année'],
            'trimestre d\'une autre année' => [function ($year) {
                $other = AcademicYear::create(['campus_id' => $year->campus_id, 'label' => '2030-2031', 'starts_on' => '2030-09-01', 'ends_on' => '2031-07-01']);
                $term = $other->terms()->create(['name' => ['en' => 'Other'], 'starts_on' => '2030-09-01', 'ends_on' => '2030-12-01']);
                $year->events()->update(['academic_term_id' => $term->id]);
            }, 'trimestre d\'une autre année'],
        ];
    }

    #[DataProvider('problems')]
    public function test_an_incoherent_year_can_never_be_published(callable $break, string $message): void
    {
        $year = $this->year($this->campus('abidjan'));
        $this->assertSame([], $year->problems());

        $break($year);
        $this->assertStringContainsString($message, implode(' ', $year->refresh()->problems()));

        try {
            $year->publish();
            $this->fail('La publication aurait dû être refusée.');
        } catch (DomainException) {
            $this->assertFalse($year->fresh()->is_published);
        }
    }

    public function test_there_is_only_one_current_year_per_campus(): void
    {
        $abidjan = $this->campus('abidjan');
        $old = $this->year($abidjan, 2025, 'Old event');
        $new = $this->year($abidjan, 2026, 'New event');
        $other = $this->year($this->campus('nigeria'));

        $old->publish();
        $other->publish();
        $new->publish();

        $this->assertFalse($old->fresh()->is_current);
        $this->assertTrue($new->fresh()->is_current);
        $this->assertTrue($other->fresh()->is_current);
        $this->get('/academic-calendar?campus=abidjan')->assertSee('New event')->assertDontSee('Old event');

        $new->fresh()->unpublish();
        $this->get('/academic-calendar?campus=abidjan')->assertNotFound();

        // La base de données le garantit aussi, sans passer par le modèle.
        DB::table('academic_years')->where('id', $old->id)->update(['is_current' => true]);
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('academic_years')->where('id', $new->id)->update(['is_current' => true]);
    }

    public function test_failed_publication_keeps_the_current_year_online(): void
    {
        $abidjan = $this->campus('abidjan');
        $old = $this->year($abidjan, 2025, 'Old event');
        $old->publish();
        $new = $this->year($abidjan);
        $new->events()->update(['is_confirmed' => false]);

        $this->assertThrows(fn () => $new->publish(), DomainException::class);

        $this->get('/academic-calendar')->assertSee('Old event');
    }

    public function test_next_year_is_a_draft_where_everything_must_be_checked(): void
    {
        $year = $this->year($this->campus('abidjan'), 2027);
        $year->events()->create([
            'type' => CalendarEventType::Holiday,
            'category' => HolidayCategory::Islamic,
            'title' => ['en' => 'Leap day', 'fr' => 'Jour bissextile'],
            'description' => ['en' => 'In 2027'],
            'starts_on' => '2028-02-29',
            'is_tentative' => true,
        ]);
        $year->publish();

        $next = $year->prepareNext();

        $this->assertSame('2028-2029', $next->label);
        $this->assertSame('2028-09-14', $next->starts_on->toDateString());
        $this->assertFalse($next->fresh()->is_published);
        $this->assertFalse($next->fresh()->is_current);
        $this->assertFalse($next->fresh()->is_confirmed);
        $this->assertSame(0, $next->terms()->where('is_confirmed', true)->count() + $next->events()->where('is_confirmed', true)->count());
        $this->assertSame([1, 2], [$next->terms()->count(), $next->events()->count()]);

        $term = $next->terms()->sole();
        $this->assertSame($term->id, $next->events()->where('type', CalendarEventType::Activity)->sole()->academic_term_id);
        $holiday = $next->events()->where('type', CalendarEventType::Holiday)->sole();
        $this->assertSame('2029-02-28', $holiday->starts_on->toDateString());
        $this->assertNull($holiday->ends_on);
        $this->assertTrue($holiday->is_tentative);
        $this->assertSame('Jour bissextile', $holiday->getTranslation('title', 'fr'));

        $this->assertThrows(fn () => $next->publish(), DomainException::class);
        $this->assertStringContainsString('autre année (2027)', implode(' ', $next->problems()));

        // L'année d'origine ne change pas et ne peut pas être copiée deux fois.
        $this->assertTrue($year->fresh()->is_current);
        $this->assertSame([], $year->fresh()->problems());
        $this->assertThrows(fn () => $year->prepareNext(), DomainException::class);
        $this->assertSame(2, AcademicYear::count());
    }

    public function test_texts_are_escaped_and_tabs_depend_on_content(): void
    {
        $year = $this->year($this->campus('abidjan'));
        $add = fn (CalendarEventType $type, array $data = []) => $year->events()->create([
            'type' => $type, 'title' => ['en' => '<script>alert(1)</script>'], 'description' => ['en' => '<img src=x onerror=alert(1)>'], 'starts_on' => '2026-10-01', ...$data,
        ]);
        $year->publish();

        $this->get('/academic-calendar')->assertDontSee('data-tab="holidays"', false)->assertDontSee('data-tab="exams"', false)->assertDontSee('Key Dates');

        $add(CalendarEventType::Holiday, ['category' => HolidayCategory::Islamic, 'is_tentative' => true]);
        $add(CalendarEventType::Exam);
        $add(CalendarEventType::KeyDate);

        $this->get('/academic-calendar')
            ->assertSee('data-tab="holidays"', false)
            ->assertSee('data-tab="exams"', false)
            ->assertSee('Key Dates')
            ->assertSee('Islamic Holidays')
            ->assertSee('Tentative date')
            ->assertDontSee('National & Christian Holidays')
            ->assertDontSee('<script>alert', false)
            ->assertDontSee('<img src=x', false);
    }

    public function test_year_badge_depends_on_today(): void
    {
        $this->year($this->campus('abidjan'))->publish();

        foreach (['2026-09-13' => [], '2026-09-14' => ['Current Year'], '2027-09-10' => ['Current Year'], '2027-09-11' => ['Past Year']] as $date => $badges) {
            $this->travelTo($date.' 12:00');
            $response = $this->get('/academic-calendar');

            foreach (['Current Year', 'Past Year'] as $badge) {
                in_array($badge, $badges, true) ? $response->assertSee($badge) : $response->assertDontSee($badge);
            }
        }
    }

    public function test_used_records_cannot_be_deleted(): void
    {
        $user = $this->userWithRole(Role::Secretary);
        $admin = $this->userWithRole(Role::Admin);
        $campus = $this->campus('nigeria');
        $this->assertTrue($admin->can('delete', $campus));

        $year = $this->year($campus);
        $term = $year->terms()->sole();
        $this->assertFalse($admin->can('delete', $campus));
        $this->assertFalse($user->can('delete', $year));
        $this->assertFalse($user->can('delete', $term));

        $year->events()->delete();
        $this->assertTrue($user->can('delete', $term->fresh()));

        // Le dernier trimestre d'une année publiée est conservé.
        $year->refresh()->publish();
        $this->assertFalse($user->can('delete', AcademicTerm::find($term->id)));
        $this->assertFalse($user->can('delete', $year->fresh()));
    }

    public function test_date_ranges_are_readable(): void
    {
        $date = fn (string $value) => CarbonImmutable::parse($value);

        $this->assertSame('1, 2025', DateRange::days($date('2025-10-01')));
        $this->assertSame('6–7, 2025', DateRange::days($date('2025-11-06'), $date('2025-11-07')));
        $this->assertSame('27 – Sep 11, 2026', DateRange::days($date('2026-07-27'), $date('2026-09-11')));
        $this->assertSame('22, 2025 – Jan 5, 2026', DateRange::days($date('2025-12-22'), $date('2026-01-05')));
        $this->assertSame('1, 2025 – Oct 2, 2026', DateRange::days($date('2025-10-01'), $date('2026-10-02')));
        $this->assertSame('Wednesday, October 1, 2025', DateRange::long($date('2025-10-01'), $date('2025-10-01')));
        $this->assertSame('Monday, December 22, 2025 – Monday, January 5, 2026', DateRange::long($date('2025-12-22'), $date('2026-01-05')));
        $this->assertSame(13, (new AcademicTerm(['starts_on' => '2025-09-22', 'ends_on' => '2025-12-19']))->weeks());
    }

    public function test_demo_calendar_is_coherent(): void
    {
        $this->seedDemoContent();

        $this->assertSame([], AcademicYear::sole()->problems());
        $this->get('/academic-calendar')
            ->assertSee('Academic Calendar 2025-2026')
            ->assertSee('Democracy Day')
            ->assertSee('22, 2025 – Jan 5, 2026')
            ->assertSee('(13 weeks)')
            ->assertDontSee('Eid-ul-Maulud');
    }
}
