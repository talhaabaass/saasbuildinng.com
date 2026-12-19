<?php

use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// ---- Public site (all content comes from the database) --------------------
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/services', [SiteController::class, 'services'])->name('services');
Route::get('/insights', [SiteController::class, 'insights'])->name('insights');
Route::get('/insights/{slug}', [SiteController::class, 'post'])->name('post');
Route::get('/about', [SiteController::class, 'about'])->name('about');
Route::get('/privacy-policy', [SiteController::class, 'privacy'])->name('privacy');
Route::get('/terms-and-conditions', [SiteController::class, 'terms'])->name('terms');
Route::post('/quote', [SiteController::class, 'quote'])->middleware('throttle:5,1')->name('quote');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// ---- Admin panel shell (data is loaded from /api/admin/* with a Sanctum token) ----
Route::view('/admin/login', 'admin.login')->name('admin.login');
Route::view('/admin/{any?}', 'admin.app')->where('any', '.*')->name('admin');
