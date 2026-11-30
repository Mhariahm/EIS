<?php

use App\Http\Controllers\AdmissionsController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NewsletterController;
use App\Http\Middleware\EnsureAdminHasTwoFactor;
use App\Http\Middleware\RejectSpam;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/academic-calendar', CalendarController::class)->name('academic-calendar');
Route::get('/admissions', AdmissionsController::class)->name('admissions');

Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/preview/news/{post}', [NewsController::class, 'preview'])
    ->middleware(['auth', EnsureAdminHasTwoFactor::class, 'can:view,post'])
    ->name('news.preview');

Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/gallery/{slug}', [GalleryController::class, 'show'])->name('gallery.show');

Route::post('/contact', ContactController::class)
    ->middleware(['throttle:contact', RejectSpam::class])
    ->name('contact.store');

Route::post('/newsletter', [NewsletterController::class, 'subscribe'])
    ->middleware(['throttle:newsletter', RejectSpam::class])
    ->name('newsletter.subscribe');

Route::middleware('throttle:newsletter-links')->group(function () {
    Route::get('/newsletter/confirm/{subscriber}/{token}', [NewsletterController::class, 'showConfirm'])->name('newsletter.confirm');
    Route::post('/newsletter/confirm/{subscriber}/{token}', [NewsletterController::class, 'confirm']);

    Route::middleware('signed:relative')->group(function () {
        Route::get('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'showUnsubscribe'])->name('newsletter.unsubscribe');
        Route::post('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe']);
    });
});

Route::get('/{key}', LegalPageController::class)->whereIn('key', array_keys(Page::LEGAL))->name('legal');

// Anciennes adresses du site statique.
Route::permanentRedirect('/index.html', '/');
Route::permanentRedirect('/Index.html', '/');
Route::permanentRedirect('/academic-calendar.html', '/academic-calendar');
Route::permanentRedirect('/admissions.html', '/admissions');
