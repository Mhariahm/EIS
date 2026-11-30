<?php

namespace App\Models;

use App\Enums\ContactCategory;
use App\Enums\ContactChannel;
use App\Enums\ContactStatus;
use App\Jobs\SendContactNotification;
use App\Support\Site;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Throwable;

#[Fillable(['campus_id', 'name', 'email', 'phone', 'category', 'subject', 'message', 'channel', 'status', 'handled_by'])]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory, LogsActivity, MassPrunable;

    protected $attributes = ['status' => 'new'];

    protected static function booted(): void
    {
        static::saving(function (ContactMessage $message): void {
            if ($message->isDirty('status')) {
                $message->handled_at = $message->status === ContactStatus::Done ? now() : null;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'category' => ContactCategory::class,
            'channel' => ContactChannel::class,
            'status' => ContactStatus::class,
            'handled_at' => 'datetime',
            'notified_at' => 'datetime',
            'notification_failed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Campus, $this> */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /** @return BelongsTo<User, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Demande l'envoi de l'e-mail à l'école.
     *
     * Le message est déjà enregistré : une panne de la file d'attente ou de
     * l'e-mail ne doit jamais le faire perdre ni afficher une erreur au visiteur.
     */
    public function notifySchool(): void
    {
        try {
            SendContactNotification::dispatch($this);
        } catch (Throwable $exception) {
            $this->forceFill(['notification_failed_at' => now()])->saveQuietly();
            report($exception);
        }
    }

    /** Adresse des réglages, sinon celle du campus choisi, sinon celle du campus principal. */
    public function recipient(): ?string
    {
        $site = app(Site::class);

        return $site->setting('notification_email') ?? ($this->campus?->email ?: ($site->campus()?->email ?: null));
    }

    /** Lien prérempli. L'ouvrir ne prouve pas que le message a été envoyé. */
    public function whatsAppUrl(): ?string
    {
        $number = $this->campus?->whatsapp;

        if ($this->channel !== ContactChannel::WhatsApp || blank($number)) {
            return null;
        }

        $text = implode("\n", array_filter([
            __('New message from the :school website', ['school' => app(Site::class)->name()]),
            __('Name: :value', ['value' => $this->name]),
            __('Email: :value', ['value' => $this->email]),
            filled($this->phone) ? __('Phone: :value', ['value' => $this->phone]) : null,
            __('I am: :value', ['value' => $this->category->publicLabel()]),
            __('Subject: :value', ['value' => $this->subject]),
            __('Message:')."\n".$this->message,
        ]));

        return "https://wa.me/{$number}?text=".rawurlencode($text);
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subMonthsNoOverflow(config('eis.message_retention_months')));
    }

    /** Ni texte ni coordonnées : l'historique est conservé plus longtemps que les messages. */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'handled_by'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
