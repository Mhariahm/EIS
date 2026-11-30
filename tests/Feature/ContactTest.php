<?php

namespace Tests\Feature;

use App\Enums\ContactChannel;
use App\Enums\ContactStatus;
use App\Http\Middleware\RejectSpam;
use App\Jobs\SendContactNotification;
use App\Mail\ContactMessageReceived;
use App\Models\Campus;
use App\Models\ContactMessage;
use App\Models\Setting;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDemoContent();
    }

    /** @return array<string, mixed> */
    private function data(array $data = []): array
    {
        return [
            'channel' => 'email',
            'name' => 'Awa Koné',
            'email' => 'awa@example.com',
            'phone' => '+225 01 02 03 04 05',
            'category' => 'parent',
            'subject' => 'Admission question',
            'message' => "First line\nSecond line",
            ...$data,
        ];
    }

    private function send(array $data = []): TestResponse
    {
        return $this->post('/contact', $this->data($data));
    }

    private function secondCampus(array $data = []): Campus
    {
        $campus = Campus::where('slug', 'nigeria')->sole();
        $campus->update(['address' => ['en' => 'Address'], 'email' => 'second@example.com', 'whatsapp' => '2348000000000', 'is_published' => true, ...$data]);

        return $campus;
    }

    public function test_message_is_saved_and_the_school_is_notified(): void
    {
        Mail::fake();

        $this->send()->assertRedirect(route('home').'#contact')->assertSessionHasNoErrors();

        $message = ContactMessage::sole();
        $this->assertSame('Awa Koné', $message->name);
        $this->assertSame("First line\nSecond line", $message->message);
        $this->assertSame(ContactStatus::New, $message->status);
        $this->assertSame('abidjan', $message->campus->slug);
        $this->assertNotNull($message->notified_at);
        Mail::assertSent(ContactMessageReceived::class, fn (ContactMessageReceived $mail) => $mail->hasTo('info@excellenceinternationalschools.com')
            && $mail->hasReplyTo('awa@example.com'));

        $this->get('/')->assertSee('Your message has been saved')->assertDontSee('Open WhatsApp');
    }

    public function test_message_survives_a_mail_failure(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new TransportException('Server down'));

        $this->send()->assertRedirect(route('home').'#contact')->assertSessionHas('contact_status', 'saved');

        $message = ContactMessage::sole();
        $this->assertNull($message->notified_at);
        $this->assertNotNull($message->notification_failed_at);
    }

    public function test_message_survives_a_queue_failure(): void
    {
        $this->mock(Dispatcher::class, fn (MockInterface $mock) => $mock->shouldReceive('dispatch')->andThrow(new RuntimeException('Queue down')));

        $this->send()->assertSessionHas('contact_status', 'saved');

        $this->assertNotNull(ContactMessage::sole()->notification_failed_at);
    }

    public function test_message_is_saved_before_the_job_is_queued(): void
    {
        Queue::fake();

        $this->send();

        Queue::assertPushed(SendContactNotification::class, fn (SendContactNotification $job) => $job->contactMessage->exists
            && $job->tries === 5
            && count($job->backoff()) === 4);
        $this->assertNull(ContactMessage::sole()->notified_at);
    }

    public function test_notification_is_retried_then_marked_as_failed_and_never_sent_twice(): void
    {
        Mail::fake();
        $message = ContactMessage::factory()->create();
        $job = new SendContactNotification($message);

        $job->failed(new RuntimeException);
        $this->assertNotNull($message->fresh()->notification_failed_at);

        $job->handle();
        $job->handle();
        Mail::assertSentCount(1);
        $this->assertNotNull($message->fresh()->notified_at);
        $this->assertNull($message->fresh()->notification_failed_at);
    }

    public function test_recipient_comes_from_settings_then_campus(): void
    {
        $second = $this->secondCampus();
        $message = ContactMessage::factory()->create(['campus_id' => $second->id]);
        $this->assertSame('second@example.com', $message->recipient());

        $second->update(['email' => null]);
        $this->assertSame('info@excellenceinternationalschools.com', $message->fresh()->recipient());

        $setting = Setting::sole();
        $setting->update(['value' => [...$setting->value, 'notification_email' => 'office@example.com']]);
        $this->app->forgetScopedInstances();
        $this->assertSame('office@example.com', $message->recipient());

        $setting->update(['value' => []]);
        Campus::query()->update(['email' => null]);
        $this->app->forgetScopedInstances();
        $this->assertNull($message->fresh()->recipient());
        $this->assertThrows(fn () => (new SendContactNotification($message->fresh()))->handle(), RuntimeException::class);
    }

    public function test_email_is_plain_text_and_contains_the_message(): void
    {
        $message = ContactMessage::factory()->create([
            'name' => "L'élève & <b>Co</b>", 'subject' => 'Question', 'message' => '<a href="https://evil.test">Click</a>',
        ]);
        $mail = new ContactMessageReceived($message);

        $mail->assertHasSubject('Nouveau message du site : Question');
        $mail->assertSeeInText("L'élève & <b>Co</b>");
        $mail->assertSeeInText('<a href="https://evil.test">Click</a>');
        $this->assertNull($mail->content()->view);
        $this->assertNull($mail->content()->markdown);
        $this->assertNull($mail->content()->html);
    }

    public function test_whatsapp_request_is_saved_before_the_link_is_offered(): void
    {
        Mail::fake();

        $response = $this->send(['channel' => 'whatsapp', 'message' => 'Hi & #welcome?']);

        $this->assertSame(ContactChannel::WhatsApp, ContactMessage::sole()->channel);
        $url = $response->getSession()->get('whatsapp_url');
        $this->assertStringStartsWith('https://wa.me/2250505944492?text=', $url);
        $this->assertStringContainsString('Hi%20%26%20%23welcome%3F', $url);
        Mail::assertSentCount(1);

        $this->get('/')->assertSee('Your message has been saved')->assertSee('then press Send in WhatsApp')->assertSee('Open WhatsApp')->assertSee($url);
        $this->get('/')->assertDontSee('Open WhatsApp');
    }

    public function test_visitor_can_choose_a_campus(): void
    {
        Mail::fake();
        $this->get('/')->assertDontSee('name="campus"', false);
        $campus = $this->secondCampus();
        $this->get('/')->assertSee('name="campus"', false);

        $response = $this->send(['channel' => 'whatsapp', 'campus' => 'nigeria']);
        $this->assertStringStartsWith('https://wa.me/2348000000000', $response->getSession()->get('whatsapp_url'));
        $this->assertSame($campus->id, ContactMessage::sole()->campus_id);
        Mail::assertSent(ContactMessageReceived::class, fn ($mail) => $mail->hasTo('second@example.com'));

        $campus->update(['whatsapp' => null]);
        $this->send(['channel' => 'whatsapp', 'campus' => 'nigeria'])->assertSessionHasErrors('channel', errorBag: 'contact');

        $campus->update(['is_published' => false]);
        $this->send(['campus' => 'nigeria'])->assertSessionHasErrors('campus', errorBag: 'contact');
        $this->assertDatabaseCount('contact_messages', 1);
    }

    /** @return array<string, array{string, mixed}> */
    public static function invalid(): array
    {
        return [
            'sans nom' => ['name', ''],
            'nom sur deux lignes' => ['name', "Name\r\nBcc: victim@example.com"],
            'nom trop long' => ['name', str_repeat('a', 101)],
            'e-mail invalide' => ['email', 'invalid'],
            'e-mail avec en-tête' => ['email', "a@example.com\nBcc: b@example.com"],
            'téléphone invalide' => ['phone', '<script>'],
            'profil inconnu' => ['category', 'admin'],
            'moyen inconnu' => ['channel', 'sms'],
            'objet sur deux lignes' => ['subject', "Subject\nBcc: victim@example.com"],
            'message vide' => ['message', '   '],
            'message trop long' => ['message', str_repeat('a', 3001)],
            'nom en tableau' => ['name', ['x']],
            'e-mail en tableau' => ['email', ['x']],
            'téléphone en tableau' => ['phone', ['x']],
            'profil en tableau' => ['category', ['x']],
            'moyen en tableau' => ['channel', ['x']],
            'message en tableau' => ['message', ['x']],
            'campus en tableau' => ['campus', ['abidjan']],
        ];
    }

    #[DataProvider('invalid')]
    public function test_invalid_data_is_rejected_without_losing_the_input(string $field, mixed $value): void
    {
        Queue::fake();

        $this->send([$field => $value])
            ->assertRedirect(route('home').'#contact')
            ->assertSessionHasErrors($field, errorBag: 'contact');

        $this->assertDatabaseCount('contact_messages', 0);
        Queue::assertNothingPushed();

        // Parcours complet du visiteur : erreur affichée et texte conservé.
        $this->followingRedirects()->post('/contact', $this->data([$field => $value]))
            ->assertOk()
            ->assertSee('Your message has not been sent')
            ->assertSee($field === 'subject' ? 'Awa Koné' : 'Admission question');
    }

    public function test_internal_fields_cannot_be_set_by_the_visitor(): void
    {
        Queue::fake();

        $this->send(['status' => 'done', 'handled_by' => 1, 'notified_at' => now(), 'campus_id' => 999, 'id' => 50]);

        $message = ContactMessage::sole();
        $this->assertSame(ContactStatus::New, $message->status);
        $this->assertNull($message->handled_by);
        $this->assertNull($message->notified_at);
        $this->assertSame('abidjan', $message->campus->slug);
        $this->assertNotSame(50, $message->id);
    }

    public function test_old_input_is_escaped(): void
    {
        $this->followingRedirects()
            ->post('/contact', $this->data(['email' => 'invalid', 'name' => '"><script>alert(1)</script>', 'message' => '</textarea><script>alert(1)</script>']))
            ->assertOk()
            ->assertSee('&lt;/textarea&gt;&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)', false);
    }

    public function test_robots_are_ignored_silently(): void
    {
        Queue::fake();

        $this->send([RejectSpam::FIELD => 'https://spam.test'])->assertRedirect(route('home'))->assertSessionHasNoErrors();
        $this->post('/newsletter', ['newsletter_email' => 'robot@example.com', RejectSpam::FIELD => 'x'])->assertRedirect(route('home'));

        $this->assertDatabaseCount('contact_messages', 0);
        $this->assertDatabaseCount('newsletter_subscribers', 0);
        Queue::assertNothingPushed();
        $this->get('/')->assertSee('name="'.RejectSpam::FIELD.'"', false);
    }

    public function test_messages_are_limited_per_visitor(): void
    {
        Queue::fake();

        foreach (range(1, 5) as $index) {
            $this->send(['subject' => "Message {$index}"])->assertSessionHasNoErrors();
        }

        $this->send()->assertRedirect(route('home').'#contact')->assertSessionHasErrors('limit', errorBag: 'contact');
        $this->followingRedirects()->post('/contact', $this->data())->assertOk()->assertSee('Too many attempts')->assertSee('Admission question');
        $this->assertDatabaseCount('contact_messages', 5);

        $this->travel(11)->minutes();
        $this->send()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('contact_messages', 6);
    }

    public function test_forms_are_protected_against_forgery(): void
    {
        foreach (['contact.store', 'newsletter.subscribe', 'newsletter.unsubscribe'] as $name) {
            $middleware = app('router')->gatherRouteMiddleware(app('router')->getRoutes()->getByName($name));
            $this->assertNotEmpty(array_filter($middleware, fn ($class) => is_string($class) && str_contains($class, 'Forgery')), $name);
        }

        $this->assertSame(2, substr_count($this->get('/')->getContent(), 'name="_token"'));
    }

    public function test_retention_is_displayed_and_applied(): void
    {
        config(['eis.message_retention_months' => 6]);
        $this->get('/')->assertSee('They are deleted from this site after 6 months')->assertSee('medical or other sensitive information');

        $old = ContactMessage::factory()->create(['subject' => 'Old']);
        $recent = ContactMessage::factory()->create();
        DB::table('contact_messages')->where('id', $old->id)->update(['created_at' => now()->subMonthsNoOverflow(6)->subMinute()]);
        DB::table('contact_messages')->where('id', $recent->id)->update(['created_at' => now()->subMonthsNoOverflow(6)->addMinute()]);

        $this->artisan('model:prune', ['--model' => [ContactMessage::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    public function test_history_never_contains_personal_data(): void
    {
        $message = ContactMessage::factory()->create(['name' => 'Private name', 'email' => 'private@example.com', 'message' => 'Private text']);
        $message->update(['status' => ContactStatus::Done]);
        $this->assertNotNull($message->handled_at);
        $message->update(['status' => ContactStatus::InProgress]);
        $this->assertNull($message->handled_at);
        $message->delete();

        $log = DB::table('activity_log')->where('subject_type', ContactMessage::class)->get()->toJson();
        $this->assertStringContainsString('status', $log);
        $this->assertStringNotContainsStringIgnoringCase('private', $log);
    }

    public function test_mail_command_reports_when_no_email_is_really_sent(): void
    {
        config(['mail.default' => 'array']);

        $this->artisan('eis:test-mail', ['address' => 'test@example.com'])
            ->expectsOutputToContain('Aucun e-mail réel')
            ->assertSuccessful();
        $this->artisan('eis:test-mail', ['address' => 'invalid'])->assertFailed();

        Mail::shouldReceive('raw')->andThrow(new TransportException('Server down'));
        $this->artisan('eis:test-mail', ['address' => 'test@example.com'])->assertFailed();
    }
}
