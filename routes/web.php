<?php

use App\Http\Controllers\AdmissionsController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\SearchEngineController;
use App\Http\Middleware\EnsureAdminHasTwoFactor;
use App\Http\Middleware\EnsureTranslated;
use App\Http\Middleware\RejectSpam;
use App\Http\Middleware\SetLocale;
use App\Models\Page;
use App\Support\Localization;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SearchEngineController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SearchEngineController::class, 'robots'])->name('robots');

Route::get('/preview/news/{post}', [NewsController::class, 'preview'])
    ->middleware(['auth', EnsureAdminHasTwoFactor::class, 'can:view,post'])
    ->name('news.preview');

// Formulaires et liens de la newsletter. Ils restent utilisables même si une
// traduction vient d'être masquée : un message ne doit jamais être perdu.
$forms = function (): void {
    Route::post('/contact', ContactController::class)
        ->middleware(['throttle:contact', RejectSpam::class])
        ->name('contact.store');

    Route::post('/newsletter', [NewsletterController::class, 'subscribe'])
        ->middleware(['throttle:newsletter', RejectSpam::class])
        ->name('newsletter.subscribe');

    Route::middleware('throttle:newsletter-links')->group(function () {
        Route::get('/newsletter/confirm/{subscriber}/{token}', [NewsletterController::class, 'showConfirm'])->name('newsletter.confirm');
        Route::post('/newsletter/confirm/{subscriber}/{token}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm.store');

        Route::middleware('signed:relative')->group(function () {
            Route::get('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'showUnsubscribe'])->name('newsletter.unsubscribe');
            Route::post('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe.store');
        });
    });
};

// Les noms sont repris dans Localization::PAGES.
$pages = function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/academic-calendar', CalendarController::class)->name('academic-calendar');
    Route::get('/admissions', AdmissionsController::class)->name('admissions');
    Route::get('/news', [NewsController::class, 'index'])->name('news.index');
    Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');
    Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
    Route::get('/gallery/{slug}', [GalleryController::class, 'show'])->name('gallery.show');
    Route::get('/{key}', LegalPageController::class)->whereIn('key', array_keys(Page::LEGAL))->name('legal');
};

// L'anglais n'a pas de préfixe. Les autres langues ont le leur (/fr).
foreach (array_keys(Localization::LOCALES) as $locale) {
    $isDefault = $locale === Localization::DEFAULT;

    Route::prefix($isDefault ? '' : $locale)
        ->name($isDefault ? '' : $locale.'.')
        ->middleware(SetLocale::class.':'.$locale)
        ->group(function () use ($forms, $pages, $isDefault): void {
            Route::group([], $forms);
            Route::middleware($isDefault ? [] : [EnsureTranslated::class])->group($pages);
        });
}

// Anciennes adresses du site statique.
Route::permanentRedirect('/index.html', '/');
Route::permanentRedirect('/Index.html', '/');
Route::permanentRedirect('/academic-calendar.html', '/academic-calendar');
Route::permanentRedirect('/admissions.html', '/admissions');
