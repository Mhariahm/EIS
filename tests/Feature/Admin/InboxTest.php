<?php

namespace Tests\Feature\Admin;

use App\Enums\ContactStatus;
use App\Enums\Role;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Pages\EditContactMessage;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Jobs\SendContactNotification;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Support\Csv;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    private User $secretary;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->secretary = $this->userWithRole(Role::Secretary);
        $this->actingAs($this->secretary);
    }

    private function edit(ContactMessage $message): Testable
    {
        return Livewire::test(EditContactMessage::class, ['record' => $message->id]);
    }

    /** @return array<int, array<int, string>> */
    private function rows(Testable $test): array
    {
        $content = base64_decode($test->effects['download']['content']);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $file = tmpfile();
        fwrite($file, substr($content, 3));
        rewind($file);
        $rows = [];

        while (($row = fgetcsv($file, null, ';', '"', '')) !== false) {
            $rows[] = $row;
        }

        return $rows;
    }

    public function test_secretary_follows_a_message_without_changing_it(): void
    {
        $message = ContactMessage::factory()->create(['name' => 'Awa', 'message' => "<script>alert(1)</script>\nLine 2"]);
        $this->assertSame('1', ContactMessageResource::getNavigationBadge());

        $this->edit($message)
            ->assertSee('Awa')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;<br>', false)
            ->assertDontSee('<script>alert(1)', false)
            ->fillForm(['status' => ContactStatus::Done, 'handled_by' => $this->secretary->id])
            ->set('data.name', 'Changed')
            ->set('data.message', 'Changed')
            ->call('save')
            ->assertHasNoFormErrors();

        $message->refresh();
        $this->assertSame('Awa', $message->name);
        $this->assertSame("<script>alert(1)</script>\nLine 2", $message->message);
        $this->assertSame(ContactStatus::Done, $message->status);
        $this->assertTrue($message->handler->is($this->secretary));
        $this->assertNotNull($message->handled_at);
        $this->assertNull(ContactMessageResource::getNavigationBadge());
    }

    public function test_only_authorised_people_can_be_responsible(): void
    {
        $this->edit(ContactMessage::factory()->create())
            ->fillForm(['handled_by' => $this->userWithRole(Role::Editor)->id])
            ->call('save')
            ->assertHasFormErrors(['handled_by']);
    }

    public function test_messages_can_be_searched_and_filtered(): void
    {
        [$first, $second] = [
            ContactMessage::factory()->create(['name' => 'Awa Koné', 'subject' => 'Admission']),
            ContactMessage::factory()->create(['name' => 'Paul', 'email' => 'paul@example.com', 'subject' => 'Partnership', 'status' => ContactStatus::Done]),
        ];

        foreach (['Awa' => $first, 'paul@example.com' => $second, 'Partnership' => $second] as $search => $found) {
            Livewire::test(ListContactMessages::class)
                ->searchTable($search)
                ->assertCanSeeTableRecords([$found])
                ->assertCanNotSeeTableRecords([$found->is($first) ? $second : $first]);
        }

        Livewire::test(ListContactMessages::class)
            ->filterTable('status', ContactStatus::Done->value)
            ->assertCanSeeTableRecords([$second])
            ->assertCanNotSeeTableRecords([$first]);
    }

    public function test_failed_notification_can_be_sent_again(): void
    {
        Queue::fake();
        $message = ContactMessage::factory()->create();

        $this->edit($message)->assertActionHidden('retryNotification');
        $message->forceFill(['notification_failed_at' => now()])->save();
        $this->edit($message)->assertActionVisible('retryNotification')->callAction('retryNotification')->assertNotified('Nouvel envoi demandé');

        Queue::assertPushed(SendContactNotification::class, 1);
        $this->assertNull($message->fresh()->notification_failed_at);

        $message->forceFill(['notified_at' => now(), 'notification_failed_at' => now()])->save();
        $this->edit($message)->assertActionHidden('retryNotification');
    }

    public function test_export_follows_filters_blocks_formulas_and_is_logged(): void
    {
        ContactMessage::factory()->create(['name' => '=HYPERLINK("https://evil.test")', 'phone' => '+225 01', 'subject' => 'A;B "quoted"', 'message' => "Line 1\nLine 2"]);
        ContactMessage::factory()->create(['name' => 'Already done', 'status' => ContactStatus::Done]);

        $rows = $this->rows(Livewire::test(ListContactMessages::class)
            ->filterTable('status', ContactStatus::New->value)
            ->callAction('export')
            ->assertFileDownloaded('messages-'.now()->format('Y-m-d').'.csv'));

        $this->assertCount(2, $rows);
        $this->assertSame('\'=HYPERLINK("https://evil.test")', $rows[1][2]);
        $this->assertSame("'+225 01", $rows[1][4]);
        $this->assertSame('A;B "quoted"', $rows[1][8]);
        $this->assertSame("Line 1\nLine 2", $rows[1][9]);

        $activity = Activity::where('log_name', 'exports')->sole();
        $this->assertTrue($activity->causer->is($this->secretary));
        $this->assertSame(1, $activity->properties['rows']);
        $this->assertStringNotContainsString('HYPERLINK', $activity->toJson());
    }

    /** @return array<int, array{string, bool}> */
    public static function cells(): array
    {
        return [
            ['=1+1', true], ['+1', true], ['-1', true], ['@SUM(A1)', true],
            [' =1+1', true], ["\t=1+1", true], ["\r=1", true], ["\n=1", true], ["\ttext", true],
            ["\u{00A0}=1", true], ["\u{200B}=1", true], ["\u{FEFF}=1", true], ['＝1+1', true], ['＠SUM', true],
            ["\xFF=1", true],
            ['Awa Koné', false], ['a=b', false], ['awa@example.com', false], ['10-12', false], ['', false],
        ];
    }

    #[DataProvider('cells')]
    public function test_csv_cells_can_never_start_a_formula(string $value, bool $escaped): void
    {
        $this->assertSame($escaped ? "'".$value : $value, Csv::safe($value));
    }

    public function test_only_active_subscribers_are_exported_with_a_working_unsubscribe_link(): void
    {
        $make = fn (string $email, array $data = []) => NewsletterSubscriber::forceCreate(['email' => $email, 'locale' => 'en', ...$data]);
        $active = $make('active@example.com', ['confirmed_at' => now()]);
        $make('pending@example.com', ['token_hash' => str_repeat('a', 64)]);
        $make('gone@example.com', ['confirmed_at' => now(), 'unsubscribed_at' => now()]);

        Livewire::test(ListNewsletterSubscribers::class)->assertForbidden();

        $this->actingAs($this->userWithRole(Role::Admin));
        $rows = $this->rows(Livewire::test(ListNewsletterSubscribers::class)
            ->assertSee('À confirmer')
            ->assertDontSee(str_repeat('a', 64))
            ->callAction('export'));

        $this->assertCount(2, $rows);
        $this->assertSame('active@example.com', $rows[1][0]);
        $this->assertSame(1, Activity::where('log_name', 'exports')->sole()->properties['rows']);

        $this->post($rows[1][3])->assertOk();
        $this->assertFalse($active->fresh()->isActive());
    }
}
