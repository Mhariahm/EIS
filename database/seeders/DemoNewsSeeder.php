<?php

namespace Database\Seeders;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\NewsCategory;
use App\Models\Post;
use Illuminate\Database\Seeder;

/**
 * Actualités de l'ancien site (2024), pour le développement uniquement.
 * L'école ne les a pas validées (question C7 du plan).
 */
class DemoNewsSeeder extends Seeder
{
    public function run(): void
    {
        $this->post('open-house', 'Open House', [
            'type' => PostType::Event,
            'title' => ['en' => 'Islamic School Information Night and Open Houses'],
            'excerpt' => ['en' => 'Join us for our annual information sessions where prospective families can learn about our programs, meet our teachers, and tour our facilities.'],
            'body' => ['en' => '<p>Join us for our annual Islamic School Information Night and Open Houses from October 2-6, 2024. This special event provides prospective families with the perfect opportunity to:</p><ul><li>Tour our state-of-the-art facilities and classrooms</li><li>Meet our experienced teachers and staff members</li><li>Learn about our comprehensive Islamic education programs</li><li>Discover our English, French, and Arabic language curricula</li><li>Understand our faith-based approach to education</li><li>Explore our extracurricular activities and community programs</li><li>Get answers to all your questions about enrollment and admissions</li></ul><p>Our information sessions are designed to help families make informed decisions about their children\'s education. You\'ll have the chance to see firsthand how Excellence International Schools combines academic excellence with Islamic values to create well-rounded, confident students.</p><p>Schedule your visit today and experience the Excellence International Schools difference!</p>'],
            'image_alt' => ['en' => 'Islamic School Information Night'],
            'event_starts_at' => '2024-10-02 08:00:00',
            'event_ends_at' => '2024-10-06 17:00:00',
            'is_featured' => true,
            'published_at' => '2024-09-01 08:00:00',
        ], 'students-college.jpg');

        $this->post('annual-auction', 'Fundraiser', [
            'type' => PostType::Event,
            'title' => ['en' => 'Annual Auction Fundraiser'],
            'excerpt' => ['en' => 'Our annual auction procurement is underway. Help us raise funds for educational resources and facility improvements.'],
            'body' => ['en' => '<p>Join us for our Annual Auction Fundraiser on February 2, 2024! This exciting event is a cornerstone of our community engagement and plays a vital role in supporting Excellence International Schools.</p><h3>Event Highlights:</h3><ul><li>Live and silent auction with amazing items and experiences</li><li>Delicious dinner featuring local and international cuisine</li><li>Entertainment and performances by our talented students</li><li>Networking opportunities with fellow parents and community members</li><li>Raffle prizes and games for all ages</li></ul><h3>Fundraising Goals:</h3><p>The proceeds from this event will directly support:</p><ul><li>Educational technology upgrades and classroom equipment</li><li>Library resources and learning materials</li><li>Facility improvements and maintenance</li><li>Scholarship programs for deserving students</li><li>Extracurricular activities and sports programs</li></ul><h3>How You Can Help:</h3><ul><li>Donate items or services for the auction</li><li>Sponsor a table or the entire event</li><li>Volunteer to help with event setup and coordination</li><li>Attend the event and bid on amazing items</li><li>Spread the word to friends and family</li></ul><p>This is more than just a fundraiser – it\'s a celebration of our school community and a chance to come together in support of our children\'s education. Your participation makes a real difference in the lives of our students.</p><p>For more information about donating items, sponsoring, or purchasing tickets, please contact our Development Office at info@excellenceinternationalschools.com or call (225) 050 594 4492.</p>'],
            'image_alt' => ['en' => 'Auction Event'],
            'event_starts_at' => '2024-02-02 18:00:00',
            'published_at' => '2024-01-15 08:00:00',
        ], 'students-university.jpg');

        $this->post('school-video', 'Video', [
            'type' => PostType::Video,
            'title' => ['en' => 'Watch Our School Video'],
            'excerpt' => ['en' => 'Discover what makes Excellence International Schools the premier choice for Islamic education in Côte d\'Ivoire.'],
            'youtube_id' => 'BtZ6tX41eUA',
            'published_at' => '2024-01-01 08:00:00',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function post(string $slug, string $category, array $attributes, ?string $image = null): void
    {
        // Peut être relancé sans créer de doublon ni écraser les saisies.
        if (Post::where('slug', $slug)->exists()) {
            return;
        }

        $post = Post::create([
            ...$attributes,
            'slug' => $slug,
            'status' => PostStatus::Published,
            'category_id' => NewsCategory::firstOrCreate(
                ['slug' => str($category)->slug()->toString()],
                ['name' => ['en' => $category]],
            )->id,
        ]);

        if ($image !== null) {
            $post->addMedia(public_path("images/{$image}"))->preservingOriginal()->toMediaCollection(Post::COVER);
        }
    }
}
