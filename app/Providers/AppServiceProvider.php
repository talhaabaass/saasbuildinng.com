<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Every public view receives all site settings as $s (e.g. $s['site_name']).
        View::composer(['layouts.site', 'site.*', 'partials.*'], function ($view) {
            $view->with('s', Setting::map());
        });
    }
}
