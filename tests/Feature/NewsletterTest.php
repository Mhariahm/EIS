<?php

namespace Tests\Feature;

use App\Jobs\SendNewsletterConfirmation;
use App\Mail\ConfirmNewsletter;
use App\Models\NewsletterSubscriber;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    private function subscribe(string $email = 'awa@example.com'): TestResponse
    {
        return $this->from('/admissions')->post('/newsletter', ['newsletter_email' => $email]);
    }

    /** Inscrit une adresse et renvoie le lien reçu par e-mail. */
    private function confirmationUrl(string $email = 'awa@example.com'): string
    {
        Mail::fake();
        $this->subscribe($email);

        return Mail::sent(ConfirmNewsletter::class)->last()->url;
    }

    private function active(string $email = 'awa@example.com'): NewsletterSubscriber
    {
        return NewsletterSubscriber::forceCreate(['email' => $email, 'locale' => 'en', 'confirmed_at' => now()]);
    }

    public function test_subscription_needs_a_click_on_the_confirmation_button(): void
    {
        $url = $this->confirmationUrl(' AWA@Example.com ');
        $subscriber = NewsletterSubscriber::sole();
        $this->assertSame('awa@example.com', $subscriber->email);
        $this->assertFalse($subscriber->isActive());

        // Ouvrir le lien, comme le fait un antivirus, ne confirme rien.
        $response = $this->get($url)->assertOk()->assertSee('Confirm my subscription');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Referrer-Policy', 'same-origin');
        $this->assertFalse($subscriber->fresh()->isActive());

        $this->post($url)->assertOk()->assertSee('Subscription confirmed');
        $this->assertTrue($subscriber->fresh()->isActive());
        $this->assertNull($subscriber->fresh()->token_hash);

        // Le lien ne sert qu'une fois.
        $this->get($url)->assertStatus(410);
        $this->post($url)->assertStatus(410);
        $this->assertTrue($subscriber->fresh()->isActive());
    }

    public function test_wrong_old_and_expired_links_are_rejected(): void
    {
        $first = $this->confirmationUrl();
        $second = $this->confirmationUrl();
        $subscriber = NewsletterSubscriber::sole();

        foreach ([$first, "/newsletter/confirm/{$subscriber->id}/".str_repeat('a', 64)] as $url) {
            $this->get($url)->assertStatus(410)->assertSee('no longer valid');
            $this->post($url)->assertStatus(410);
        }

        $this->get('/newsletter/confirm/999999/token')->assertNotFound();

        $this->travel(config('eis.newsletter_confirmation_days'))->days();
        $this->travel(1)->minutes();
        $this->post($second)->assertStatus(410);
        $this->assertFalse($subscriber->fresh()->isActive());
    }

    public function test_response_never_reveals_who_is_subscribed(): void
    {
        Mail::fake();
        $this->active();

        $known = $this->subscribe();
        $unknown = $this->subscribe('new@example.com');

        foreach ([$known, $unknown] as $response) {
            $response->assertRedirect(url('/admissions').'#newsletter')->assertSessionHas('newsletter_status', true)->assertSessionHasNoErrors();
        }

        $this->get('/admissions')->assertSee('If this address is not already subscribed');
        Mail::assertSentCount(1);
        $this->assertNull(NewsletterSubscriber::where('email', 'awa@example.com')->value('token_hash'));
        $this->assertDatabaseCount('newsletter_subscribers', 2);
    }

    public function test_token_is_only_stored_as_a_hash_and_the_job_is_encrypted(): void
    {
        config(['queue.default' => 'database']);
        $this->subscribe();

        $payload = DB::table('jobs')->value('payload');
        $this->assertNotNull($payload);
        $this->assertContains(ShouldBeEncrypted::class, class_implements(SendNewsletterConfirmation::class));
        $command = json_decode($payload, true)['data']['command'];
        $this->assertStringNotContainsString('SendNewsletterConfirmation', $command);

        $job = unserialize(decrypt($command));
        $this->assertStringNotContainsString($job->token, $payload);
        $this->assertSame(hash('sha256', $job->token), NewsletterSubscriber::sole()->token_hash);
        $this->assertArrayNotHasKey('token_hash', NewsletterSubscriber::sole()->toArray());
    }

    public function test_visitor_gets_no_error_when_mail_is_down(): void
    {
        Mail::shouldReceive('to')->andThrow(new TransportException('Server down'));

        $this->subscribe()->assertSessionHas('newsletter_status', true);
        $this->assertDatabaseCount('newsletter_subscribers', 1);
    }

    public function test_outdated_confirmation_is_not_sent(): void
    {
        Queue::fake();
        $this->subscribe();
        $this->subscribe();
        Mail::fake();

        Queue::pushed(SendNewsletterConfirmation::class)->each->handle();

        Mail::assertSentCount(1);
    }

    public function test_unsubscribing_needs_a_signed_link_and_a_click(): void
    {
        $subscriber = $this->active();
        $other = $this->active('other@example.com');
        $url = $subscriber->unsubscribeUrl();

        $this->get("/newsletter/unsubscribe/{$subscriber->id}")->assertForbidden();
        $this->post("/newsletter/unsubscribe/{$subscriber->id}")->assertForbidden();
        $this->post(str_replace("/{$subscriber->id}?", "/{$other->id}?", $url))->assertForbidden();

        $this->get($url)->assertOk()->assertSee('Unsubscribe');
        $this->assertTrue($subscriber->fresh()->isActive());

        $this->travel(2)->years();
        $this->post($url)->assertOk()->assertSee('You are unsubscribed');
        $this->assertFalse($subscriber->fresh()->isActive());
        $this->assertTrue($other->fresh()->isActive());

        $date = $subscriber->fresh()->unsubscribed_at;
        $this->travel(1)->days();
        $this->post($url)->assertOk();
        $this->assertTrue($date->equalTo($subscriber->fresh()->unsubscribed_at));
    }

    public function test_unsubscribed_person_can_subscribe_again_but_must_confirm(): void
    {
        $subscriber = $this->active();
        $subscriber->unsubscribe();

        $url = $this->confirmationUrl();
        $this->assertFalse($subscriber->fresh()->isActive());

        $this->post($url)->assertOk();
        $this->assertTrue($subscriber->fresh()->isActive());

        // Une désinscription annule aussi un lien de confirmation en attente.
        $subscriber->refresh()->unsubscribe();
        $pending = $this->confirmationUrl();
        $subscriber->refresh()->unsubscribe();
        $this->post($pending)->assertStatus(410);
    }

    public function test_subscriptions_are_limited_per_visitor_and_per_address(): void
    {
        Queue::fake();

        foreach (range(1, 3) as $attempt) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$attempt}"])->subscribe()->assertSessionHasNoErrors();
        }

        // Autre visiteur, même adresse écrite autrement.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->subscribe(' AWA@example.com')->assertSessionHasErrors('limit', errorBag: 'newsletter');
        Queue::assertCount(3);

        foreach (range(1, 5) as $attempt) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->subscribe("person{$attempt}@example.com")->assertSessionHasNoErrors();
        }

        $this->subscribe('person6@example.com')->assertSessionHasErrors('limit', errorBag: 'newsletter');
        Queue::assertCount(8);
    }

    public function test_invalid_addresses_are_rejected(): void
    {
        foreach (['invalid', "a@example.com\nBcc: b@example.com"] as $email) {
            $this->subscribe($email)->assertRedirect(url('/admissions').'#newsletter')->assertSessionHasErrors('newsletter_email', errorBag: 'newsletter');
        }

        $this->from('/admissions')->post('/newsletter', ['newsletter_email' => ['a@example.com']])->assertSessionHasErrors('newsletter_email', errorBag: 'newsletter');
        $this->followingRedirects()->from('/admissions')->post('/newsletter', ['newsletter_email' => ['a@example.com']])->assertOk()->assertSee('email address');
        $this->assertDatabaseCount('newsletter_subscribers', 0);
    }

    public function test_old_data_is_deleted_but_active_subscribers_are_kept(): void
    {
        $days = config('eis.newsletter_confirmation_days');
        $make = fn (string $email, array $data) => NewsletterSubscriber::forceCreate(['email' => $email, 'locale' => 'en', ...$data]);

        $expired = $make('expired@example.com', ['created_at' => now()->subDays($days + 1), 'token_created_at' => now()->subDays($days + 1)]);
        $gone = $make('gone@example.com', ['confirmed_at' => now()->subYears(3), 'unsubscribed_at' => now()->subMonths(13), 'created_at' => now()->subYears(3)]);
        $kept = [
            $make('active@example.com', ['confirmed_at' => now()->subYears(5), 'created_at' => now()->subYears(5)]),
            $make('pending@example.com', ['created_at' => now()->subDays($days + 30), 'token_created_at' => now()]),
            $make('recent@example.com', ['confirmed_at' => now()->subYear(), 'unsubscribed_at' => now()->subMonths(2), 'created_at' => now()->subYear()]),
            $make('back@example.com', ['confirmed_at' => now()->subYears(3), 'unsubscribed_at' => now()->subMonths(13), 'token_created_at' => now()]),
        ];

        $this->artisan('model:prune', ['--model' => [NewsletterSubscriber::class]])->assertSuccessful();

        $this->assertModelMissing($expired);
        $this->assertModelMissing($gone);
        array_map($this->assertModelExists(...), $kept);
    }

    public function test_confirmation_email_is_plain_text(): void
    {
        $url = $this->confirmationUrl();
        $mail = Mail::sent(ConfirmNewsletter::class)->last();

        $mail->assertSeeInText($url);
        $this->assertNull($mail->content()->view);
        $this->assertNull($mail->content()->markdown);
    }
}
