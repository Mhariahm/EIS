<?php

namespace App\Models;

use App\Jobs\SendNewsletterConfirmation;
use App\Support\Localization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use SensitiveParameter;
use Throwable;

/**
 * Inscription à la newsletter, active seulement après confirmation par e-mail.
 * Le jeton de confirmation n'est enregistré que sous forme de hachage.
 */
#[Fillable(['email', 'locale'])]
#[Hidden(['token_hash'])]
class NewsletterSubscriber extends Model
{
    use MassPrunable;

    protected function casts(): array
    {
        return [
            'token_created_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    /**
     * Inscrit une adresse et lui envoie un lien, sauf si elle est déjà abonnée.
     * Ne renvoie rien : la réponse du site ne doit pas révéler si l'adresse est connue.
     */
    public static function subscribe(string $email, string $locale): void
    {
        $token = Str::random(64);

        $subscriber = DB::transaction(function () use ($email, $locale, $token): ?self {
            static::query()->insertOrIgnore([
                'email' => $email, 'locale' => $locale, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $subscriber = static::where('email', $email)->lockForUpdate()->firstOrFail();

            if ($subscriber->isActive()) {
                return null;
            }

            $subscriber->forceFill([
                'locale' => $locale,
                'token_hash' => hash('sha256', $token),
                'token_created_at' => now(),
            ])->save();

            return $subscriber;
        });

        if ($subscriber === null) {
            return;
        }

        try {
            SendNewsletterConfirmation::dispatch($subscriber, $token);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function isActive(): bool
    {
        return $this->confirmed_at !== null && $this->unsubscribed_at === null;
    }

    public function acceptsToken(#[SensitiveParameter] string $token): bool
    {
        return $this->token_hash !== null
            && $this->token_created_at?->addDays(config('eis.newsletter_confirmation_days'))->isFuture() === true
            && hash_equals($this->token_hash, hash('sha256', $token));
    }

    /** Le jeton ne sert qu'une fois, même si deux demandes arrivent en même temps. */
    public function confirm(#[SensitiveParameter] string $token): bool
    {
        return DB::transaction(function () use ($token): bool {
            $subscriber = static::whereKey($this->getKey())->lockForUpdate()->first();

            if (! $subscriber?->acceptsToken($token)) {
                return false;
            }

            return $subscriber->forceFill([
                'confirmed_at' => now(),
                'unsubscribed_at' => null,
                'token_hash' => null,
                'token_created_at' => null,
            ])->save();
        });
    }

    public function unsubscribe(): void
    {
        $this->forceFill([
            'unsubscribed_at' => $this->unsubscribed_at ?? now(),
            'token_hash' => null,
            'token_created_at' => null,
        ])->save();
    }

    /** Lien permanent et signé, à ajouter à chaque campagne. */
    public function unsubscribeUrl(): string
    {
        $prefix = $this->locale === Localization::DEFAULT || ! array_key_exists($this->locale, Localization::LOCALES) ? '' : $this->locale.'.';

        return url(URL::signedRoute($prefix.'newsletter.unsubscribe', ['subscriber' => $this->getKey()], absolute: false));
    }

    /** @param Builder<static> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
    }

    /**
     * Supprime les inscriptions jamais confirmées et les anciennes désinscriptions,
     * sauf si un lien de confirmation est encore valable.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $linkLimit = now()->subDays(config('eis.newsletter_confirmation_days'));

        return static::query()
            ->where(fn (Builder $query) => $query->whereNull('token_created_at')->orWhere('token_created_at', '<', $linkLimit))
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->whereNull('confirmed_at')->where('created_at', '<', $linkLimit))
                ->orWhere('unsubscribed_at', '<', now()->subMonthsNoOverflow(config('eis.message_retention_months'))));
    }
}
