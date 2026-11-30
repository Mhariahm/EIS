<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\Page;
use App\Models\Program;
use App\Models\Setting;
use App\Models\Stat;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Contenus de l'ancien site, pour le développement uniquement.
 * L'école ne les a pas validés (questions C1 à C8 du plan).
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $settings = Setting::where('key', Setting::GENERAL)->sole();

        if (! isset($settings->value['footer_description'])) {
            $settings->update(['value' => [
                ...($settings->value ?? []),
                'footer_description' => ['en' => 'Premier Islamic international school in Abidjan offering bilingual and trilingual education in English, French, and Arabic from Pre-K through 8th Grade.'],
                'copyright' => ['en' => 'Excellence International Schools. All Rights Reserved.'],
            ]]);
        }

        $home = Page::where('key', Page::HOME)->sole();

        if (blank($home->content)) {
            $home->update(['content' => [
                'en' => [
                    'hero_title' => "EXCELLENCE\nINTERNATIONAL\nSCHOOLS",
                    'hero_motto' => '"Good Readers are Leaders"',
                    'hero_tagline' => 'Nurturing excellence through faith-based education',
                    'hero_grades' => 'Pre-K through 8th Grade',
                    'hero_location' => '📍 Premier Islamic International School in Abidjan, Côte d\'Ivoire',
                    'programs_title' => 'Our Educational Programs',
                    'programs_subtitle' => 'Comprehensive multilingual education that prepares students for global success',
                    'about_title' => 'Who We Are',
                    'about_body' => '<p><strong>Excellence International Group of Schools</strong> is a premier Islamic educational institution in Abidjan, Côte d\'Ivoire, providing high-quality bilingual and trilingual education in English, French, and Arabic from Pre-K through 8th Grade in an environment of faith, virtue, and academic excellence.</p><p>We build an active partnership between <strong>school, family, and community</strong>. Our graduates are well-prepared to meet the challenges of higher education and global opportunities, with a strong foundation in Islamic faith, morals, values, and multilingual communication skills essential for success in today\'s interconnected world.</p><p>Located in the heart of Abidjan, our students are guided to serve others and contribute positively to society. We are committed to excellence and follow internationally recognized educational standards while maintaining our Islamic identity and cultural heritage.</p>',
                    'about_image_alt' => 'Students learning at EIS',
                    'news_title' => 'News & Events',
                    'news_subtitle' => 'Stay updated with our latest activities and achievements',
                    'contact_title' => 'Contact The Director\'s Office',
                    'contact_subtitle' => 'Fill out the form below and choose how you\'d like to send your message.',
                    'map_title' => 'Find Us',
                    'map_subtitle' => 'Visit our campus in Abidjan, Côte d\'Ivoire',
                    'cta_title' => 'Schedule a Visit at Excellence International School',
                    'cta_text' => 'Experience our educational excellence firsthand',
                    'seo_title' => 'Excellence International Schools - Premier Islamic Education in Abidjan, Côte d\'Ivoire',
                    'seo_description' => 'Excellence International Schools offers premium Islamic education in English, French, and Arabic. Located in Abidjan, Côte d\'Ivoire. Pre-K through 8th Grade. \'Good Readers are Leaders\'',
                    'about_highlights' => ['Faith-Based Education', 'Community Partnership', 'Excellence Standards'],
                ],
                'fr' => [
                    'hero_motto' => '"Les Bons Lecteurs sont des Leaders"',
                    'hero_tagline' => 'Cultiver l\'excellence par l\'éducation basée sur la foi',
                    'hero_grades' => 'Pré-maternelle à la 8e année',
                    'programs_title' => 'Nos Programmes Éducatifs',
                    'programs_subtitle' => 'Éducation multilingue complète qui prépare les étudiants au succès mondial',
                    'contact_title' => 'Contacter le Bureau du Directeur',
                    'contact_subtitle' => 'Remplissez le formulaire ci-dessous et choisissez comment vous souhaitez envoyer votre message.',
                ],
            ]]);
            $this->image($home, Page::ABOUT, 'students-college.jpg');
        }

        $this->once(Campus::class, 'slug', 'abidjan', [
            'name' => ['en' => 'Abidjan', 'fr' => 'Abidjan'],
            'country' => 'CI',
            'address' => ['en' => '01 BP Abidjan, Côte d\'Ivoire, Abobo'],
            'phones' => ['(225) 050 594 4492'],
            'email' => 'info@excellenceinternationalschools.com',
            'admissions_email' => 'admissions@excellenceinternationalschools.com',
            'whatsapp' => '2250505944492',
            'hours' => ['en' => 'Monday - Friday: 8:00 AM - 5:00 PM'],
            'map_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d4175.859265839304!2d-4.035590445113884!3d5.441766050352815!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xfc1954f29200f69%3A0xd81049aa234510bf!2sEXCELLENCE%20INTERNATIONAL%20SCHOOLS!5e0!3m2!1sfr!2sci!4v1757935885165!5m2!1sfr!2sci',
            'is_primary' => Campus::where('is_primary', true)->doesntExist(),
            'is_published' => true,
            'position' => 1,
        ]);

        // Coordonnées non confirmées (question C2) : campus masqué.
        $this->once(Campus::class, 'slug', 'nigeria', [
            'name' => ['en' => 'Nigeria', 'fr' => 'Nigeria'],
            'country' => 'NG',
            'is_published' => false,
            'position' => 2,
        ]);

        $this->once(Program::class, 'slug', 'english', [
            'title' => ['en' => 'English Excellence', 'fr' => 'Excellence en Anglais'],
            'excerpt' => ['en' => 'Master the global language with our comprehensive English curriculum designed for international standards.', 'fr' => 'Maîtrisez la langue mondiale avec notre programme d\'anglais complet conçu pour les normes internationales.'],
            'description' => ['en' => 'Our English Excellence program provides students with comprehensive language skills through immersive learning experiences. Students develop proficiency in reading, writing, speaking, and listening while engaging with contemporary literature and global perspectives. The curriculum aligns with international standards and prepares students for higher education and global careers.'],
            'features' => [
                'en' => ['International Standards', 'Global Communication'],
                'fr' => ['Normes Internationales', 'Communication Mondiale'],
            ],
            'icon' => 'fa-globe-americas',
            'image_alt' => ['en' => 'Students learning English at Excellence International Schools in Abidjan, Côte d\'Ivoire'],
            'position' => 1,
            'is_published' => true,
        ], Program::IMAGE, 'students-college.jpg');

        $this->once(Program::class, 'slug', 'french', [
            'title' => ['en' => 'French Excellence', 'fr' => 'Excellence en Français'],
            'excerpt' => ['en' => 'Immerse in Francophone culture and master French language skills for academic and professional success.', 'fr' => 'Immergez-vous dans la culture francophone et maîtrisez les compétences linguistiques françaises pour le succès académique et professionnel.'],
            'description' => ['en' => 'The French Excellence program offers students an authentic Francophone education experience. Through literature, culture, and language immersion, students develop advanced French proficiency while gaining deep appreciation for French-speaking cultures worldwide. This program prepares students for French universities and international opportunities.'],
            'features' => [
                'en' => ['Cultural Immersion', 'Academic Excellence'],
                'fr' => ['Immersion Culturelle', 'Excellence Académique'],
            ],
            'icon' => 'fa-language',
            'image_alt' => ['en' => 'French language education program at Excellence International Schools in Côte d\'Ivoire'],
            'position' => 2,
            'is_published' => true,
        ], Program::IMAGE, 'students-university.jpg');

        $this->once(Program::class, 'slug', 'arabic', [
            'title' => ['en' => 'Arabic Windows', 'fr' => 'Fenêtres Arabes'],
            'excerpt' => ['en' => 'Connect with Islamic heritage through Arabic language mastery and cultural understanding.', 'fr' => 'Connectez-vous au patrimoine islamique grâce à la maîtrise de la langue arabe et à la compréhension culturelle.'],
            'description' => ['en' => 'Our Arabic Windows program provides students with a comprehensive understanding of Arabic language, Islamic culture, and heritage. Students learn classical and modern Arabic while exploring Islamic literature, history, and values. This program strengthens students\' connection to their Islamic identity and prepares them for advanced Islamic studies.'],
            'features' => [
                'en' => ['Islamic Heritage', 'Cultural Connection'],
                'fr' => ['Patrimoine Islamique', 'Connexion Culturelle'],
            ],
            'icon' => 'fa-mosque',
            'image_alt' => ['en' => 'Arabic and Islamic studies program at Excellence International Schools in Abidjan'],
            'position' => 3,
            'is_published' => true,
        ], Program::IMAGE, 'students-primary.jpg');

        foreach ([['500+', 'Students', 'Élèves'], ['50+', 'Teachers', 'Enseignants'], ['15+', 'Years', 'Ans']] as $index => [$value, $english, $french]) {
            if (Stat::where('label->en', $english)->doesntExist()) {
                Stat::create([
                    'value' => $value,
                    'label' => ['en' => $english, 'fr' => $french],
                    'position' => $index + 1,
                    'is_published' => true,
                ]);
            }
        }

        $this->once(Testimonial::class, 'author_name', 'Alh. Abdul Fatah', [
            'quote' => ['en' => 'At Excellence International Group of Schools, we ignite curiosity and nurture faith, offering young Muslims a journey of excellence to become enlightened and responsible leaders.'],
            'author_role' => ['en' => 'Director', 'fr' => 'Directeur'],
            'position' => 1,
            'is_published' => true,
        ]);
    }

    /**
     * Crée un contenu absent. Ne modifie jamais un contenu existant.
     *
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $attributes
     */
    private function once(string $model, string $key, string $value, array $attributes, ?string $collection = null, ?string $image = null): void
    {
        if ($model::where($key, $value)->exists()) {
            return;
        }

        $record = $model::create([$key => $value, ...$attributes]);

        if ($collection !== null && $image !== null) {
            $this->image($record, $collection, $image);
        }
    }

    private function image(Model $record, string $collection, string $image): void
    {
        $record->addMedia(public_path("images/{$image}"))->preservingOriginal()->toMediaCollection($collection);
    }
}
