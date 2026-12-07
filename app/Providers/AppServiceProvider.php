<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // A logo uploaded from Admin → Logo (stored in storage/app/public/branding) wins over SITE_LOGO.
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
            $file = public_path('storage/branding/logo.'.$ext);
            if (is_file($file)) {
                config(['app.logo' => '/storage/branding/logo.'.$ext.'?v='.filemtime($file), 'app.logo_custom' => true]);
                break;
            }
        }
        // A tab icon (favicon) uploaded from Admin → Logo.
        foreach (['png', 'ico', 'jpg', 'jpeg', 'webp'] as $ext) {
            $file = public_path('storage/branding/favicon.'.$ext);
            if (is_file($file)) {
                config(['app.favicon' => '/storage/branding/favicon.'.$ext.'?v='.filemtime($file)]);
                break;
            }
        }
    }
}
