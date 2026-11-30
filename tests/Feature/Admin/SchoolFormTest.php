<?php

namespace Tests\Feature\Admin;

use App\Enums\AdmissionItemType;
use App\Enums\CalendarEventType;
use App\Enums\HolidayCategory;
use App\Enums\Role;
use App\Filament\Resources\AcademicYears\Pages\CreateAcademicYear;
use App\Filament\Resources\AcademicYears\Pages\EditAcademicYear;
use App\Filament\Resources\AcademicYears\RelationManagers\EventsRelationManager;
use App\Filament\Resources\AcademicYears\RelationManagers\TermsRelationManager;
use App\Filament\Resources\AdmissionItems\Pages\CreateAdmissionItem;
use App\Filament\Resources\GradeLevels\Pages\CreateGradeLevel;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\AcademicYear;
use App\Models\AdmissionItem;
use App\Models\Campus;
use App\Models\GradeLevel;
use App\Models\Page;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Toutes ces actions sont faites par le secrétariat. */
class SchoolFormTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDemoContent();
        Filament::setCurrentPanel('admin');
        $this->actingAs($this->userWithRole(Role::Secretary));
        $this->year = AcademicYear::sole();
    }

    private function manager(string $class, ?AcademicYear $year = null): Testable
    {
        return Livewire::test($class, ['ownerRecord' => $year ?? $this->year, 'pageClass' => EditAcademicYear::class]);
    }

    private function editYear(?AcademicYear $year = null): Testable
    {
        return Livewire::test(EditAcademicYear::class, ['record' => ($year ?? $this->year)->id]);
    }

    public function test_secretary_prepares_checks_and_publishes_a_year(): void
    {
        $this->editYear()->callAction('prepareNext')->assertHasNoActionErrors();
        $next = AcademicYear::where('label', '2026-2027')->sole();

        $this->editYear($next)->callAction('publish')->assertNotified();
        $this->assertFalse($next->fresh()->is_published);
        $this->get('/academic-calendar')->assertSee('2025-2026');

        // L'utilisateur vérifie chaque trimestre et chaque date, un par un.
        foreach ($next->terms as $term) {
            $name = str_replace(['2026', '2025'], ['2027', '2026'], $term->getTranslation('name', 'en'));
            $this->manager(TermsRelationManager::class, $next)
                ->callAction(TestAction::make('edit')->table($term), ['name' => ['en' => $name, 'fr' => null], 'is_confirmed' => true])
                ->assertHasNoFormErrors();
        }

        foreach ($next->events as $event) {
            $text = $event->getTranslation('description', 'en', false);
            $this->manager(EventsRelationManager::class, $next)
                ->callAction(TestAction::make('edit')->table($event), [
                    'description' => ['en' => str_replace(['2026', '2025'], ['2027', '2026'], (string) $text), 'fr' => null],
                    'is_confirmed' => true,
                ])
                ->assertHasNoFormErrors();
        }

        $this->editYear($next)->fillForm(['is_confirmed' => true])->call('save')->assertHasNoFormErrors();
        $this->assertSame([], $next->fresh()->problems());

        $this->editYear($next)->callAction('publish')->assertNotified('Année publiée');

        $this->assertTrue($next->fresh()->is_current);
        $this->assertFalse($this->year->fresh()->is_current);
        $this->get('/academic-calendar')->assertSee('Academic Calendar 2026-2027');
        $this->assertTrue($next->activitiesAsSubject()->where('event', 'updated')->get()
            ->contains(fn ($activity) => ($activity->attribute_changes['attributes']['is_published'] ?? null) == true));
    }

    public function test_year_form_rejects_wrong_labels_dates_and_overlaps(): void
    {
        $campus = Campus::where('slug', 'abidjan')->value('id');
        $valid = ['campus_id' => $campus, 'label' => '2026-2027', 'starts_on' => '2026-09-14', 'ends_on' => '2027-09-10'];

        foreach ([
            ['label', ['label' => '2026-2028']],
            ['label', ['label' => '2026']],
            ['label', ['label' => '2025-2026']],
            ['ends_on', ['ends_on' => '2026-09-14']],
            ['starts_on', ['starts_on' => '2026-09-11']],
            ['campus_id', ['campus_id' => null]],
        ] as [$field, $change]) {
            Livewire::test(CreateAcademicYear::class)->fillForm([...$valid, ...$change])->call('create')->assertHasFormErrors([$field]);
        }

        // Le même libellé et les mêmes dates sont possibles sur un autre campus.
        $nigeria = Campus::where('slug', 'nigeria')->value('id');
        Livewire::test(CreateAcademicYear::class)
            ->fillForm(['campus_id' => $nigeria, 'label' => '2025-2026', 'starts_on' => '2025-09-22', 'ends_on' => '2026-09-11'])
            ->call('create')
            ->assertHasNoFormErrors();
        Livewire::test(CreateAcademicYear::class)->fillForm($valid)->call('create')->assertHasNoFormErrors();

        $this->assertFalse(AcademicYear::where('label', '2026-2027')->sole()->is_published);
    }

    public function test_published_year_stays_coherent(): void
    {
        $nigeria = Campus::where('slug', 'nigeria')->value('id');

        $this->editYear()->fillForm(['starts_on' => '2025-10-01'])->call('save')->assertHasFormErrors(['starts_on']);
        $this->editYear()->fillForm(['ends_on' => '2026-07-01'])->call('save')->assertHasFormErrors(['starts_on']);
        $this->editYear()->fillForm(['is_confirmed' => false])->call('save')->assertHasFormErrors(['is_confirmed']);
        $this->editYear()->set('data.campus_id', $nigeria)->set('data.is_published', false)->call('save');

        $year = $this->year->fresh();
        $this->assertNotSame($nigeria, $year->campus_id);
        $this->assertTrue($year->is_published);
        $this->assertSame([], $year->problems());
    }

    public function test_terms_and_dates_are_validated(): void
    {
        $create = TestAction::make('create')->table();
        $term = ['name' => ['en' => 'Extra term'], 'starts_on' => '2026-04-06', 'ends_on' => '2026-04-24', 'is_confirmed' => true];

        foreach ([
            ['starts_on', ['starts_on' => '2026-04-03']],
            ['starts_on', ['starts_on' => '2025-09-01']],
            ['ends_on', ['ends_on' => '2026-04-01']],
            ['ends_on', ['ends_on' => '2026-09-12']],
            ['name.en', ['name' => ['en' => null]]],
            ['is_confirmed', ['is_confirmed' => false]],
        ] as [$field, $change]) {
            $this->manager(TermsRelationManager::class)->callAction($create, [...$term, ...$change])->assertHasFormErrors([$field]);
        }

        $event = ['type' => CalendarEventType::Activity, 'title' => ['en' => 'Sports day'], 'starts_on' => '2026-05-15', 'is_confirmed' => true];

        foreach ([
            ['starts_on', ['starts_on' => '2026-09-12']],
            ['ends_on', ['ends_on' => '2026-05-14']],
            ['category', ['type' => CalendarEventType::Holiday, 'category' => null]],
            ['title.en', ['title' => ['en' => null]]],
            ['is_confirmed', ['is_confirmed' => false]],
        ] as [$field, $change]) {
            $this->manager(EventsRelationManager::class)->callAction($create, [...$event, ...$change])->assertHasFormErrors([$field]);
        }

        $this->manager(EventsRelationManager::class)
            ->callAction($create, [...$event, 'type' => CalendarEventType::Holiday, 'category' => HolidayCategory::Islamic, 'title' => ['en' => 'New holiday', 'fr' => 'Nouvelle fête']])
            ->assertHasNoFormErrors();

        $this->assertSame('Nouvelle fête', $this->year->events()->where('title->en', 'New holiday')->sole()->getTranslation('title', 'fr'));
        $this->assertSame([], $this->year->fresh()->problems());
        $this->get('/academic-calendar')->assertSee('New holiday');
    }

    public function test_event_cannot_use_a_term_from_another_year(): void
    {
        $other = AcademicYear::create(['campus_id' => $this->year->campus_id, 'label' => '2030-2031', 'starts_on' => '2030-09-01', 'ends_on' => '2031-07-01']);
        $term = $other->terms()->create(['name' => ['en' => 'Other'], 'starts_on' => '2030-09-01', 'ends_on' => '2030-12-01']);

        $this->manager(EventsRelationManager::class)
            ->callAction(TestAction::make('create')->table(), [
                'type' => CalendarEventType::Activity, 'title' => ['en' => 'Wrong term'], 'starts_on' => '2026-05-15',
                'academic_term_id' => $term->id, 'is_confirmed' => true,
            ])
            ->assertHasFormErrors(['academic_term_id']);
    }

    public function test_year_can_be_hidden(): void
    {
        $this->editYear()->callAction('unpublish')->assertNotified('Année masquée');

        $this->get('/academic-calendar')->assertSee('will be available soon');
    }

    public function test_classes_and_admission_items_are_created_for_a_campus(): void
    {
        $abidjan = Campus::where('slug', 'abidjan')->value('id');
        $class = ['name' => 'New class', 'description' => 'Text', 'icon' => 'fa-school', 'is_published' => true];

        Livewire::test(CreateGradeLevel::class)->fillForm([...$class, 'campuses' => []])->call('create')->assertHasFormErrors(['campuses']);
        Livewire::test(CreateGradeLevel::class)->fillForm([...$class, 'campuses' => [$abidjan]])->call('create')->assertHasNoFormErrors();
        $this->assertSame([$abidjan], GradeLevel::where('name->en', 'New class')->sole()->campuses->pluck('id')->all());

        Livewire::test(CreateAdmissionItem::class)
            ->fillForm(['type' => AdmissionItemType::Step, 'campus_id' => $abidjan, 'title' => 'New step', 'items' => ['Point A'], 'is_published' => true])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame(['Point A'], AdmissionItem::where('title->en', 'New step')->sole()->getTranslation('items', 'en'));

        $this->get('/admissions')->assertSee(['New class', 'New step', 'Point A']);
    }

    public function test_secretary_edits_only_school_pages(): void
    {
        $admissions = Page::where('key', Page::ADMISSIONS)->sole();
        $home = Page::where('key', Page::HOME)->sole();

        Livewire::test(ListPages::class)
            ->assertCanSeeTableRecords(Page::whereIn('key', Page::SCHOOL)->get())
            ->assertCanNotSeeTableRecords(Page::whereNotIn('key', Page::SCHOOL)->get());

        Livewire::test(EditPage::class, ['record' => $admissions->id])
            ->assertFormFieldHidden('content.en.hero_motto')
            ->assertFormFieldHidden('is_published')
            ->fillForm([
                'content.en.intro_title' => 'New welcome',
                Page::ADMISSIONS_IMAGE => UploadedFile::fake()->image('new.jpg', 1000, 700),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $admissions->refresh();
        $this->assertSame('Available Classes', $admissions->content['en']['classes_title']);
        $this->assertSame('originals', $admissions->getFirstMedia(Page::ADMISSIONS_IMAGE)->disk);
        $this->get('/admissions')->assertSee('New welcome')->assertSee($admissions->imageUrl(Page::ADMISSIONS_IMAGE, 'large'), false);

        foreach (Page::whereNotIn('key', Page::SCHOOL)->pluck('id') as $id) {
            $this->get("/admin/pages/{$id}/edit")->assertNotFound();
            Livewire::test(EditPage::class, ['record' => $id])->assertNotFound();
        }

        $this->assertSame($home->content, $home->fresh()->content);
    }
}
