<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\AdmissionItem;
use App\Models\CalendarEvent;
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
use App\Models\User;
use Database\Seeders\StructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    private const SETUP = '/admin/multi-factor-authentication/set-up';

    /** @return array<string, array{?Role, bool, bool, bool}> */
    public static function roles(): array
    {
        return [
            'administrateur' => [Role::Admin, true, true, true],
            'éditeur' => [Role::Editor, true, true, false],
            'secrétariat' => [Role::Secretary, true, false, false],
            'sans rôle' => [null, false, false, false],
        ];
    }

    #[DataProvider('roles')]
    public function test_each_role_only_reaches_its_pages(?Role $role, bool $panel, bool $content, bool $users): void
    {
        $post = Post::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($this->userWithRole($role));

        $this->seed(StructureSeeder::class);
        $page = Page::where('key', Page::HOME)->value('id');
        $schoolPage = Page::where('key', Page::CALENDAR)->value('id');
        $setting = Setting::value('id');
        $campus = Campus::create(['name' => ['en' => 'Test'], 'slug' => 'test', 'country' => 'CI'])->id;
        $year = AcademicYear::create(['campus_id' => $campus, 'label' => '2026-2027', 'starts_on' => '2026-09-14', 'ends_on' => '2027-09-10'])->id;
        $message = ContactMessage::factory()->create()->id;
        $school = in_array($role, [Role::Admin, Role::Secretary], true);

        $pages = [
            '/admin' => $panel,
            '/admin/posts' => $content,
            '/admin/posts/create' => $content,
            "/admin/posts/{$post->id}/edit" => $content,
            '/admin/news-categories' => $content,
            '/admin/news-categories/create' => $content,
            "/admin/news-categories/{$post->category_id}/edit" => $content,
            "/preview/news/{$post->id}" => $content,
            '/admin/programs' => $content,
            '/admin/programs/create' => $content,
            '/admin/stats/create' => $content,
            '/admin/testimonials/create' => $content,
            '/admin/gallery-albums/create' => $content,
            '/admin/pages' => $content || $school,
            '/admin/translations' => $content || $school,
            "/admin/pages/{$page}/edit" => $content,
            "/admin/pages/{$schoolPage}/edit" => $content || $school,
            '/admin/contact-messages' => $school,
            "/admin/contact-messages/{$message}/edit" => $school,
            '/admin/contact-messages/create' => false,
            '/admin/newsletter-subscribers' => $users,
            '/admin/academic-years' => $school,
            '/admin/academic-years/create' => $school,
            "/admin/academic-years/{$year}/edit" => $school,
            '/admin/grade-levels' => $school,
            '/admin/grade-levels/create' => $school,
            '/admin/admission-items' => $school,
            '/admin/admission-items/create' => $school,
            '/admin/campuses' => $users,
            '/admin/campuses/create' => $users,
            "/admin/campuses/{$campus}/edit" => $users,
            '/admin/settings' => $users,
            "/admin/settings/{$setting}/edit" => $users,
            '/admin/users' => $users,
            '/admin/users/create' => $users,
            "/admin/users/{$other->id}/edit" => $users,
        ];

        foreach ($pages as $url => $allowed) {
            $status = $this->get($url)->status();
            $allowed
                ? $this->assertSame(200, $status, $url)
                // 404 : la page ne fait pas partie de celles que l'utilisateur peut voir.
                : $this->assertContains($status, [403, 404], $url);
        }
    }

    #[DataProvider('roles')]
    public function test_policies_protect_every_action(?Role $role, bool $panel, bool $content, bool $users): void
    {
        $user = $this->userWithRole($role);
        $post = Post::factory()->create();

        foreach (['view', 'update', 'delete'] as $action) {
            $this->assertSame($content, $user->can($action, $post), "post {$action}");
            $this->assertSame($users, $user->can($action, User::factory()->create()), "user {$action}");
        }

        foreach (['viewAny', 'create'] as $action) {
            $this->assertSame($content, $user->can($action, Post::class));
            $this->assertSame($content, $user->can($action, NewsCategory::class));
            $this->assertSame($users, $user->can($action, User::class));
        }

        foreach ([Program::class, Stat::class, Testimonial::class, GalleryAlbum::class, GalleryPhoto::class] as $model) {
            foreach (['viewAny', 'create', 'reorder'] as $action) {
                $this->assertSame($content, $user->can($action, $model), "{$model} {$action}");
            }

            foreach (['update', 'delete'] as $action) {
                $this->assertSame($content, $user->can($action, new $model), "{$model} {$action}");
            }
        }

        $school = in_array($role, [Role::Admin, Role::Secretary], true);

        foreach ([AcademicYear::class, AcademicTerm::class, CalendarEvent::class, GradeLevel::class, AdmissionItem::class] as $model) {
            foreach (['viewAny', 'create'] as $action) {
                $this->assertSame($school, $user->can($action, $model), "{$model} {$action}");
            }

            $this->assertSame($school, $user->can('update', new $model), "{$model} update");
            $this->assertFalse($user->can('deleteAny', $model));
        }

        foreach (['view', 'update', 'delete'] as $action) {
            $this->assertSame($school, $user->can($action, new ContactMessage), "message {$action}");
        }

        $this->assertSame($school, $user->can('export', ContactMessage::class));
        $this->assertFalse($user->can('create', ContactMessage::class));
        $this->assertSame($users, $user->can('viewAny', NewsletterSubscriber::class));
        $this->assertSame($users, $user->can('export', NewsletterSubscriber::class));
        $this->assertSame($users, $user->can('delete', new NewsletterSubscriber));
        $this->assertFalse($user->can('create', NewsletterSubscriber::class));
        $this->assertFalse($user->can('update', new NewsletterSubscriber));

        foreach (Page::SCHOOL as $key) {
            $this->assertSame($content || $school, $user->can('update', new Page(['key' => $key])));
        }

        foreach ([Page::HOME, 'privacy'] as $key) {
            $this->assertSame($content, $user->can('update', new Page(['key' => $key])));
        }

        $this->assertSame($users, $user->can('update', new Setting));
        $this->assertSame($users, $user->can('update', new Campus));
        $this->assertFalse($user->can('delete', new Campus(['is_primary' => true])));

        foreach ([Page::class, Setting::class] as $model) {
            $this->assertFalse($user->can('create', $model));
            $this->assertFalse($user->can('delete', new $model));
        }

        $this->assertSame($users, $user->can('viewAny', Activity::class));
        $this->assertFalse($user->can('delete', new Activity));
        // Une catégorie utilisée et son propre compte ne peuvent pas être supprimés.
        $this->assertFalse($user->can('delete', $post->category));
        $this->assertFalse($user->can('delete', $user));
        $this->assertSame($content, $user->can('delete', NewsCategory::factory()->create()));
    }

    public function test_guests_are_sent_to_login_and_cannot_register(): void
    {
        $post = Post::factory()->create();

        foreach (['/admin', '/admin/posts', "/preview/news/{$post->id}"] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }

        $this->get('/admin/login')->assertOk();
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_admin_without_two_factor_can_only_set_it_up(): void
    {
        $post = Post::factory()->create();
        $this->actingAs($this->userWithRole(Role::Admin, twoFactor: false));

        foreach (['/admin', '/admin/posts', '/admin/users', '/admin/profile', "/preview/news/{$post->id}"] as $url) {
            $this->get($url)->assertRedirect(self::SETUP);
        }

        $this->get(self::SETUP)->assertOk();
    }

    public function test_two_factor_is_optional_for_other_roles(): void
    {
        $this->actingAs($this->userWithRole(Role::Editor, twoFactor: false));

        $this->get('/admin/posts')->assertOk();
    }

    public function test_two_factor_secrets_are_encrypted_and_hidden(): void
    {
        $user = $this->userWithRole(Role::Admin);
        $user->saveAppAuthenticationRecoveryCodes(['code-secret']);
        $row = DB::table('users')->find($user->id);

        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', $row->app_authentication_secret);
        $this->assertStringNotContainsString('code-secret', $row->app_authentication_recovery_codes);
        $this->assertArrayNotHasKey('app_authentication_secret', $user->fresh()->toArray());
        $this->assertArrayNotHasKey('app_authentication_recovery_codes', $user->fresh()->toArray());
    }

    public function test_preview_shows_a_draft_without_caching_or_indexing_it(): void
    {
        $post = Post::factory()->create(['title' => ['en' => 'Draft title', 'fr' => 'Titre du brouillon']]);
        $this->actingAs($this->userWithRole(Role::Editor));

        $response = $this->get("/preview/news/{$post->id}")
            ->assertOk()
            ->assertSee('Draft title')
            ->assertSee('Aperçu réservé')
            ->assertSee('noindex, nofollow', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->get("/preview/news/{$post->id}?locale=fr")->assertSee('Titre du brouillon');
        $this->get("/preview/news/{$post->id}?locale=xx")->assertSee('Draft title');
        $this->get("/news/{$post->slug}")->assertNotFound();
    }
}
