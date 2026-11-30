<?php

namespace App\Providers;

use App\Http\Middleware\RejectSpam;
use App\Policies\ActivityPolicy;
use App\Support\Localization;
use App\Support\Site;
use App\Support\TranslationAudit;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(Site::class);
        $this->app->scoped(TranslationAudit::class);
        $this->app->scoped(Localization::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Activity::class, ActivityPolicy::class);

        // En production, les adresses publiques ne dépendent jamais de la requête reçue.
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https');
        }

        $this->configureRateLimits();
    }

    /**
     * Limites des formulaires publics. Les adresses IP et e-mail servent seulement
     * de clés temporaires, hachées, dans le cache.
     */
    private function configureRateLimits(): void
    {
        $tooMany = fn (string $bag, string $anchor): Closure => fn () => redirect()
            ->to(app(Localization::class)->homeUrl().$anchor)
            ->withInput(request()->except(['_token', RejectSpam::FIELD]))
            ->withErrors(['limit' => __('Too many attempts. Please try again in a few minutes.')], $bag);

        RateLimiter::for('contact', fn (Request $request): array => [
            Limit::perMinutes(10, 5)->by('contact-short:'.$request->ip())->response($tooMany('contact', '#contact')),
            Limit::perDay(30)->by('contact-day:'.$request->ip())->response($tooMany('contact', '#contact')),
        ]);

        RateLimiter::for('newsletter', function (Request $request) use ($tooMany): array {
            $email = $request->input('newsletter_email');
            $email = is_string($email) ? mb_strtolower(trim($email)) : '';

            return [
                Limit::perMinutes(10, 5)->by('newsletter-ip:'.$request->ip())->response($tooMany('newsletter', '#newsletter')),
                // Empêche d'envoyer plusieurs e-mails à une même personne.
                Limit::perHour(3)->by('newsletter-email:'.hash('sha256', $email))->response($tooMany('newsletter', '#newsletter')),
            ];
        });

        RateLimiter::for('newsletter-links', fn (Request $request): Limit => Limit::perMinute(30)->by('newsletter-links:'.$request->ip()));
    }
}
