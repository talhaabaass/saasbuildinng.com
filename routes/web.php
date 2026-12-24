<?php

use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

// ---- Public site (all content comes from the database) --------------------
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/services', [SiteController::class, 'services'])->name('services');
Route::get('/blogs', [SiteController::class, 'blogs'])->name('blogs');
Route::get('/blogs/{slug}', [SiteController::class, 'post'])->name('post');
Route::redirect('/insights', '/blogs', 301)->name('legacy.insights');
Route::redirect('/insights/{slug}', '/blogs/{slug}', 301)->name('legacy.insight-post');
Route::get('/about', [SiteController::class, 'about'])->name('about');
Route::get('/privacy-policy', [SiteController::class, 'privacy'])->name('privacy');
Route::get('/terms-and-conditions', [SiteController::class, 'terms'])->name('terms');
Route::post('/quote', [SiteController::class, 'quote'])->middleware('throttle:5,1')->name('quote');
Route::post('/chat/conversations', [ChatController::class, 'start'])->middleware('throttle:8,1')->name('chat.start');
Route::get('/chat/conversations/{token}/messages', [ChatController::class, 'messages'])->name('chat.messages');
Route::post('/chat/conversations/{token}/messages', [ChatController::class, 'send'])->middleware('throttle:30,1')->name('chat.send');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// ---- Admin panel shell (data is loaded from /api/admin/* with a Sanctum token) ----
Route::view('/admin/login', 'admin.login')->name('admin.login');
Route::view('/admin/{any?}', 'admin.app')->where('any', '.*')->name('admin');
