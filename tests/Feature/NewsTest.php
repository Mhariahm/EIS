<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\NewsCategory;
use App\Models\Post;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoNewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_post_is_visible_everywhere(): void
    {
        $post = Post::factory()->published()->create(['title' => ['en' => 'Visible post']]);

        $this->get('/')->assertOk()->assertSee('Visible post');
        $this->get('/news')->assertOk()->assertSee('Visible post');
        $this->get("/news/{$post->slug}")->assertOk()->assertSee('Visible post')->assertDontSee('Aperçu réservé');
    }

    public function test_draft_scheduled_and_untranslated_posts_are_hidden(): void
    {
        $hidden = [
            Post::factory()->create(['title' => ['en' => 'Hidden post']]),
            // Un brouillon dont la date est passée reste un brouillon.
            Post::factory()->create(['title' => ['en' => 'Hidden post'], 'published_at' => now()->subYear()]),
            Post::factory()->scheduled()->create(['title' => ['en' => 'Hidden post']]),
            Post::factory()->published()->create(['title' => ['fr' => 'Hidden post']]),
            Post::factory()->published()->create(['title' => ['en' => 'Hidden post'], 'excerpt' => ['fr' => 'Résumé']]),
            Post::factory()->published()->create(['title' => ['en' => 'Hidden post'], 'body' => null]),
        ];

        $this->get('/')->assertOk()->assertDontSee('Hidden post');
        $this->get('/news')->assertOk()->assertDontSee('Hidden post');

        foreach ($hidden as $post) {
            $this->get("/news/{$post->slug}")->assertNotFound();
        }
    }

    public function test_scheduled_post_appears_without_any_task(): void
    {
        $post = Post::factory()->scheduled()->create();

        $this->get("/news/{$post->slug}")->assertNotFound();
        $this->travel(2)->days();
        $this->get("/news/{$post->slug}")->assertOk();
    }

    public function test_publishing_without_a_date_uses_the_current_date(): void
    {
        $this->freezeSecond();

        $post = Post::factory()->create(['status' => PostStatus::Published]);

        $this->assertTrue($post->published_at->equalTo(now()));
    }

    public function test_home_shows_three_posts_with_featured_first_and_hides_empty_section(): void
    {
        $this->get('/')->assertDontSee('Latest Updates');

        Post::factory()->published()->create(['title' => ['en' => 'Old featured'], 'is_featured' => true, 'published_at' => now()->subYear()]);
        foreach ([1, 2, 3] as $days) {
            Post::factory()->published()->create(['title' => ['en' => "Recent {$days}"], 'published_at' => now()->subDays($days)]);
        }

        $this->get('/')->assertSeeInOrder(['Old featured', 'Recent 1', 'Recent 2'])->assertDontSee('Recent 3');
    }

    public function test_list_is_paginated_and_keeps_the_category(): void
    {
        $category = NewsCategory::factory()->create(['slug' => 'events']);
        Post::factory()->published()->count(10)->for($category, 'category')->create();
        Post::factory()->published()->create(['title' => ['en' => 'Other category']]);

        $this->get('/news?category=events')
            ->assertOk()
            ->assertSee('Page 1 of 2')
            ->assertSee('category=events&amp;page=2', false)
            ->assertDontSee('Other category');
        $this->get('/news?category=unknown')->assertNotFound();
        $this->get('/news?category[]=events')->assertOk();
    }

    public function test_category_without_public_post_is_not_listed(): void
    {
        Post::factory()->for(NewsCategory::factory()->create(['name' => ['en' => 'Secret category']]), 'category')->create();

        $this->get('/news')->assertDontSee('Secret category');
    }

    public function test_body_is_sanitised_and_other_fields_are_escaped(): void
    {
        $post = Post::factory()->published()->create([
            'title' => ['en' => '<script>alert("title")</script>'],
            'excerpt' => ['en' => '<img src=x onerror=alert("excerpt")>'],
            'body' => ['en' => '<p style="position:fixed" class="x" onclick="alert(1)">Safe <strong>text</strong></p>'
                .'<script>alert("body")</script><iframe src="https://evil.test"></iframe><img src="x" onerror="alert(1)">'
                .'<a href="javascript:alert(1)">bad</a><a href="https://example.com" target="_blank">good</a>'],
        ]);

        $body = $post->safeBody();
        $this->assertStringContainsString('<p>Safe <strong>text</strong></p>', $body);
        $this->assertStringContainsString('href="https://example.com"', $body);
        $this->assertStringContainsString('rel="noopener noreferrer"', $body);

        foreach (['script', 'iframe', '<img', 'javascript:', 'onclick', 'onerror', 'style=', 'class=', 'target='] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $body);
        }

        foreach (['/', '/news', "/news/{$post->slug}"] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('<script>alert(', false)
                ->assertDontSee('<img src=x', false);
        }
    }

    public function test_only_valid_youtube_ids_are_embedded(): void
    {
        $post = Post::factory()->published()->create(['type' => PostType::Video, 'body' => null, 'youtube_id' => 'BtZ6tX41eUA']);
        $this->get("/news/{$post->slug}")->assertSee('https://www.youtube-nocookie.com/embed/BtZ6tX41eUA', false);

        $post->update(['youtube_id' => '"><script>']);
        $this->get("/news/{$post->slug}")->assertOk()->assertDontSee('youtube-nocookie', false);
    }

    public function test_event_dates_are_displayed(): void
    {
        $post = Post::factory()->create([
            'type' => PostType::Event,
            'event_starts_at' => '2026-12-10 09:00',
            'event_ends_at' => '2026-12-12 17:00',
        ]);

        $this->assertSame('December 10, 2026 – December 12, 2026', $post->displayDate());
    }

    public function test_demo_news_are_only_seeded_locally_and_only_once(): void
    {
        Storage::fake('public');
        Storage::fake('originals');

        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('posts', 0);

        $this->seed(DemoNewsSeeder::class);
        $this->seed(DemoNewsSeeder::class);
        $this->assertDatabaseCount('posts', 3);
        $this->get('/')->assertSeeInOrder(['Information Night', 'Annual Auction', 'School Video']);
    }
}
