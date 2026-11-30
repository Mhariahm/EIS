<?php

namespace Database\Seeders;

use App\Enums\AdmissionItemType;
use App\Enums\CalendarEventType as Type;
use App\Enums\HolidayCategory;
use App\Models\AcademicYear;
use App\Models\AdmissionItem;
use App\Models\Campus;
use App\Models\GradeLevel;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Calendrier 2025-2026 et admissions de l'ancien site, pour le développement uniquement.
 *
 * L'école n'a pas confirmé à quel campus ils correspondent (question C3), ni
 * corrigé leurs contradictions (question C12). Ils sont rattachés à Abidjan
 * pour conserver l'affichage actuel en local.
 */
class DemoSchoolSeeder extends Seeder
{
    public function run(): void
    {
        $campus = Campus::where('slug', 'abidjan')->first();

        if ($campus === null) {
            return;
        }

        $this->pages();

        if (AcademicYear::doesntExist()) {
            $this->calendar($campus);
        }

        if (GradeLevel::doesntExist()) {
            $this->grades($campus);
        }

        if (AdmissionItem::doesntExist()) {
            $this->admissionItems($campus);
        }
    }

    private function pages(): void
    {
        $calendar = Page::where('key', Page::CALENDAR)->sole();

        if (blank($calendar->content)) {
            $calendar->update(['content' => ['en' => [
                'subtitle' => 'Important dates, holidays, and academic schedules for Excellence International Schools',
                'description' => 'Academic calendar and important dates for Excellence International Schools in Abidjan, Côte d\'Ivoire.',
                'footer_title' => 'Questions about our Academic Calendar?',
                'footer_text' => 'Contact our administration office for more information',
            ]]]);
        }

        $admissions = Page::where('key', Page::ADMISSIONS)->sole();

        if (blank($admissions->content)) {
            $admissions->update(['content' => ['en' => [
                'subtitle' => 'Join our community of learners and begin your journey of academic and spiritual excellence',
                'description' => 'Apply to Excellence International Schools - Islamic education in Abidjan, Côte d\'Ivoire. Learn about our admission process, requirements, and how to apply.',
                'intro_title' => 'Welcome to Excellence International Schools',
                'intro_body' => '<p>At Excellence International Schools, we believe that every child deserves access to quality education that nurtures both academic excellence and Islamic values. Our admissions process is designed to ensure that each student and family finds the right fit within our educational community.</p>',
                'image_alt' => 'Students at EIS',
                'steps_title' => 'Application Process',
                'steps_subtitle' => 'Simple steps to join our school community',
                'classes_title' => 'Available Classes',
                'classes_subtitle' => 'Enrollment open from Nursery through Senior Secondary School',
                'requirements_title' => 'Admission Requirements',
                'requirements_subtitle' => 'Prepare the following documents before submitting your application',
                'footer_title' => 'Questions About Admissions?',
                'footer_text' => 'Our admissions team is here to help you through the application process',
            ]]]);
            $admissions->addMedia(public_path('images/students-college.jpg'))
                ->preservingOriginal()
                ->toMediaCollection(Page::ADMISSIONS_IMAGE);
        }
    }

    private function calendar(Campus $campus): void
    {
        $year = AcademicYear::create([
            'campus_id' => $campus->id,
            'label' => '2025-2026',
            'starts_on' => '2025-09-22',
            'ends_on' => '2026-09-11',
        ]);

        $terms = [];

        foreach ([
            ['First Term 2025', '2025-09-22', '2025-12-19'],
            ['Second Term 2026', '2026-01-05', '2026-04-03'],
            ['Third Term 2026', '2026-04-27', '2026-07-24'],
        ] as [$name, $start, $end]) {
            $terms[] = $year->terms()->create(['name' => ['en' => $name], 'starts_on' => $start, 'ends_on' => $end])->id;
        }

        $islamic = HolidayCategory::Islamic;
        $national = HolidayCategory::National;
        $lessons = 'Teaching and learning activities. Continuous assessments.';

        // Type, catégorie, trimestre, titre, description, début, fin, provisoire.
        // L'Eid-ul-Maulud du 5 septembre 2025 est exclu : il précède l'année scolaire.
        foreach ([
            [Type::KeyDate, null, null, 'First Term Resumption', 'Resumption for First Term 2025', '2025-09-22'],
            [Type::KeyDate, null, null, 'End of First Term', 'Vacation from 22nd December 2025 – 5th January 2026', '2025-12-19'],
            [Type::KeyDate, null, null, 'Second Term Resumption', 'Resumption for Second Term 2026', '2026-01-05'],
            [Type::KeyDate, null, null, 'Second Term Ends', 'Vacation from 6th April – 24th April 2026', '2026-04-03'],
            [Type::KeyDate, null, null, 'Third Term Resumption', 'Resumption for Third Term 2026', '2026-04-27'],
            [Type::KeyDate, null, null, 'End of Third Term', 'Vacation from 27th July – 11th September 2026', '2026-07-24'],

            [Type::Period, null, 0, 'First Half', $lessons, '2025-09-22', '2025-11-07'],
            [Type::Period, null, 0, 'Second Half', 'Revision and end-of-term assessments.', '2025-11-10', '2025-12-19'],
            [Type::Period, null, 1, 'First Half', $lessons, '2026-01-05', '2026-02-20'],
            [Type::Period, null, 1, 'Second Half', 'Revision and end-of-term assessments.', '2026-02-23', '2026-04-03'],
            [Type::Period, null, 2, 'First Half', $lessons, '2026-04-27', '2026-06-05'],
            [Type::Period, null, 2, 'Second Half', 'Revision and final examinations.', '2026-06-15', '2026-07-24'],

            [Type::Activity, null, 0, 'Open Day (Primary)', null, '2025-11-04'],
            [Type::Activity, null, 0, 'Open Day (Secondary)', null, '2025-11-05'],
            [Type::Activity, null, 0, 'World Teachers’ Day', '1-day celebration', '2025-10-05'],
            [Type::Activity, null, 1, 'Open Day (Primary)', null, '2026-02-24'],
            [Type::Activity, null, 1, 'Open Day (Secondary)', null, '2026-02-25'],
            [Type::Activity, null, 2, 'Open Day (Primary)', null, '2026-06-09'],
            [Type::Activity, null, 2, 'Open Day (Secondary)', null, '2026-06-10'],

            [Type::Holiday, $islamic, 1, 'Eid al-Fitr', 'End of Ramadan celebration', '2026-03-20'],
            [Type::Holiday, $islamic, 1, 'Eid al-Fitr', 'End of Ramadan celebration', '2026-03-23'],
            [Type::Holiday, $islamic, 2, 'Eid-ul-Adha', 'Festival of Sacrifice', '2026-05-27', '2026-05-28', true],
            [Type::Holiday, $national, 0, 'Independence Day', 'National Day (1-day public holiday)', '2025-10-01'],
            [Type::Holiday, $national, 1, 'Good Friday', 'Christian public holiday', '2026-04-03'],
            [Type::Holiday, $national, null, 'Easter Monday', 'Christian public holiday', '2026-04-06'],
            [Type::Holiday, $national, 2, 'Workers’ Day', 'Labour Day public holiday', '2026-05-01'],
            [Type::Holiday, $national, 2, 'Children’s Day', '1-day public holiday', '2026-05-27'],
            [Type::Holiday, $national, 2, 'Democracy Day', 'National celebration (1-day public holiday)', '2026-06-12'],

            [Type::Break, null, 0, 'First Term Mid-Term Break', '2-day mid-term break (Thursday–Friday)', '2025-11-06', '2025-11-07'],
            [Type::Break, null, 0, 'First Term Vacation', 'End of term holiday (about 2 weeks)', '2025-12-22', '2026-01-05'],
            [Type::Break, null, 1, 'Second Term Mid-Term Break', '2-day mid-term break (Thursday–Friday)', '2026-02-19', '2026-02-20'],
            [Type::Break, null, 1, 'Second Term Vacation', 'End of term holiday (3 weeks)', '2026-04-06', '2026-04-24'],
            [Type::Break, null, 2, 'Third Term Mid-Term Break', '2-day mid-term break (Thursday–Friday)', '2026-06-11', '2026-06-12'],
            [Type::Break, null, 2, 'Third Term Vacation', 'Long vacation (7 weeks)', '2026-07-27', '2026-09-11'],
        ] as $entry) {
            [$type, $category, $term, $title, $description, $start] = $entry;

            $year->events()->create([
                'type' => $type,
                'category' => $category,
                'academic_term_id' => $term === null ? null : $terms[$term],
                'title' => ['en' => $title],
                'description' => $description === null ? [] : ['en' => $description],
                'starts_on' => $start,
                'ends_on' => $entry[6] ?? null,
                'is_tentative' => $entry[7] ?? false,
            ]);
        }

        $year->publish();
    }

    private function grades(Campus $campus): void
    {
        foreach ([
            ['Nursery 1 – 3', 'Early childhood foundation', 'Structured play, phonics, numeracy, and Islamic values that prepare pupils for primary school readiness.', 'fa-seedling'],
            ['Primary 1 – 6', 'Core literacy and numeracy', 'Balanced curriculum covering English, Mathematics, Science, Arabic, Qur’an, and civic education with regular assessments.', 'fa-pencil-alt'],
            ['JSS 1 – 3', 'Junior secondary school', 'Preparation for BECE with emphasis on STEM, languages, Islamic studies, and leadership development.', 'fa-book-reader'],
            ['SSS 1 – 3', 'Senior secondary school', 'WAEC/NECO-focused pathways (Science, Arts, Commercial) with mentorship, career guidance, and spiritual growth.', 'fa-user-graduate'],
        ] as $index => [$name, $subtitle, $description, $icon]) {
            GradeLevel::create([
                'name' => ['en' => $name],
                'subtitle' => ['en' => $subtitle],
                'description' => ['en' => $description],
                'icon' => $icon,
                'position' => $index + 1,
                'is_published' => true,
            ])->campuses()->attach($campus);
        }
    }

    private function admissionItems(Campus $campus): void
    {
        foreach ([
            [AdmissionItemType::Step, 'Submit Application', 'Complete the online application form with student and family information', ['Student personal information', 'Previous school records', 'Emergency contacts', 'Medical information']],
            [AdmissionItemType::Step, 'Required Documents', 'Gather and submit all necessary documentation', ['Birth certificate', 'Previous school transcripts', 'Immunization records', 'Passport photos', 'Parent/Guardian ID']],
            [AdmissionItemType::Step, 'Assessment & Interview', 'Student assessment and family interview with administration', ['Academic assessment', 'Language proficiency test', 'Family interview', 'School tour']],
            [AdmissionItemType::Step, 'Acceptance & Enrollment', 'Receive acceptance notification and complete enrollment', ['Acceptance letter', 'Tuition payment', 'Uniform purchase', 'Orientation session']],
            [AdmissionItemType::Document, 'Birth certificate (original and photocopy)', null, null],
            [AdmissionItemType::Document, 'Two passport photographs of the student', null, null],
            [AdmissionItemType::Document, 'Result of the previous class or term', null, null],
            [AdmissionItemType::Document, 'Completed admission form (available at the school office)', null, null],
            [AdmissionItemType::NextStep, 'Submit documents to the admissions office', null, null],
            [AdmissionItemType::NextStep, 'Schedule an assessment/interview (where applicable)', null, null],
            [AdmissionItemType::NextStep, 'Await confirmation of placement and payment details', null, null],
            [AdmissionItemType::NextStep, 'Collect uniforms and onboarding materials', null, null],
        ] as $index => [$type, $title, $description, $points]) {
            AdmissionItem::create([
                'campus_id' => $campus->id,
                'type' => $type,
                'title' => ['en' => $title],
                'description' => $description === null ? [] : ['en' => $description],
                'items' => $points === null ? [] : ['en' => $points],
                'position' => $index + 1,
                'is_published' => true,
            ]);
        }
    }
}
