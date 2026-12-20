<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\ContentItemController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\NotFoundController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\RedirectController;
use App\Http\Controllers\Api\SeoController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API  (prefix /api/admin) - protected with Laravel Sanctum tokens
|--------------------------------------------------------------------------
| Every route needs a signed-in, active staff user ("admin" middleware).
| "perm:a,b" additionally requires ANY ONE of the listed permissions;
| roles and their permissions are defined in config/roles.php.
*/
Route::prefix('admin')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware(['auth:sanctum', 'admin'])->group(function () {
        // Any staff member
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('profile', [AuthController::class, 'updateProfile']);
        Route::get('dashboard', DashboardController::class);
        Route::post('upload', [UploadController::class, 'store']);
        Route::post('upload/editor', [UploadController::class, 'editor']);

        // Blog posts: authors (own posts) and anyone who can edit all posts
        Route::middleware('perm:posts.own,posts.all')->group(function () {
            Route::post('posts/analyze', [PostController::class, 'analyze']);
            Route::post('posts/rescan', [PostController::class, 'rescanAll']);
            Route::apiResource('posts', PostController::class);
        });

        Route::middleware('perm:content.manage')->group(function () {
            Route::apiResource('services', ServiceController::class);
            Route::apiResource('packages', PackageController::class);
            Route::apiResource('faqs', FaqController::class);
            Route::get('content-items/types', [ContentItemController::class, 'types']);
            Route::apiResource('content-items', ContentItemController::class);
        });

        Route::middleware('perm:pages.manage')->group(function () {
            Route::apiResource('pages', PageController::class)->only(['index', 'show', 'store', 'update']);
        });

        Route::middleware('perm:inquiries.manage')->group(function () {
            Route::apiResource('inquiries', InquiryController::class)->only(['index', 'update', 'destroy']);
            Route::get('chat/conversations', [ChatController::class, 'index']);
            Route::get('chat/conversations/{conversation}/messages', [ChatController::class, 'messages']);
            Route::post('chat/conversations/{conversation}/reply', [ChatController::class, 'reply']);
            Route::post('chat/conversations/{conversation}/close', [ChatController::class, 'close']);
        });

        Route::middleware('perm:seo.view')->group(function () {
            Route::get('seo/site', [SeoController::class, 'site']);
            Route::post('seo/site/run', [SeoController::class, 'run']);
        });

        Route::middleware('perm:redirects.manage')->group(function () {
            Route::get('not-found', [NotFoundController::class, 'index']);
            Route::delete('not-found', [NotFoundController::class, 'clear']);
            Route::delete('not-found/{id}', [NotFoundController::class, 'destroy']);
            Route::apiResource('redirects', RedirectController::class);
        });

        // The controller shows each user only the setting groups their role may edit
        Route::middleware('perm:settings.manage,settings.seo')->group(function () {
            Route::get('settings', [SettingController::class, 'index']);
            Route::put('settings', [SettingController::class, 'update']);
        });

        Route::middleware('perm:users.manage')->group(function () {
            Route::get('users/roles', [UserController::class, 'roles']);
            Route::apiResource('users', UserController::class);
        });
    });
});
