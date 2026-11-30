<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');
Route::view('/academic-calendar', 'pages.academic-calendar')->name('academic-calendar');
Route::view('/admissions', 'pages.admissions')->name('admissions');

// Anciennes adresses du site statique.
Route::permanentRedirect('/index.html', '/');
Route::permanentRedirect('/Index.html', '/');
Route::permanentRedirect('/academic-calendar.html', '/academic-calendar');
Route::permanentRedirect('/admissions.html', '/admissions');
