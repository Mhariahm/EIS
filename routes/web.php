<?php

use App\Http\Controllers\AdmissionsController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\NewsController;
use App\Http\Middleware\EnsureAdminHasTwoFactor;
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

Route::get('/{key}', LegalPageController::class)->whereIn('key', array_keys(Page::LEGAL))->name('legal');

// Anciennes adresses du site statique.
Route::permanentRedirect('/index.html', '/');
Route::permanentRedirect('/Index.html', '/');
Route::permanentRedirect('/academic-calendar.html', '/academic-calendar');
Route::permanentRedirect('/admissions.html', '/admissions');
