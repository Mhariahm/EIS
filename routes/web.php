<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsController;
use App\Http\Middleware\EnsureAdminHasTwoFactor;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/academic-calendar', 'pages.academic-calendar')->name('academic-calendar');
Route::view('/admissions', 'pages.admissions')->name('admissions');

Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/preview/news/{post}', [NewsController::class, 'preview'])
    ->middleware(['auth', EnsureAdminHasTwoFactor::class, 'can:view,post'])
    ->name('news.preview');

// Anciennes adresses du site statique.
Route::permanentRedirect('/index.html', '/');
Route::permanentRedirect('/Index.html', '/');
Route::permanentRedirect('/academic-calendar.html', '/academic-calendar');
Route::permanentRedirect('/admissions.html', '/admissions');
