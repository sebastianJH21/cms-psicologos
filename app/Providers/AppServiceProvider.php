<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\ThemeManager;
use App\Support\ZonasHorarias;
use App\View\Composers\HeaderComposer;
use App\View\Composers\PublicLayoutComposer;
use App\View\Composers\SidebarComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ThemeManager::class, fn () => new ThemeManager());
    }

    public function boot(): void
    {
        if (!$this->app->environment('local')) {
            $appUrl = (string) config('app.url');
            if ($appUrl !== '') {
                URL::forceRootUrl($appUrl);
                if (str_starts_with($appUrl, 'https://')) {
                    URL::forceScheme('https');
                }
            }
        } elseif (request()->header('X-Forwarded-Proto') === 'https') {
            // Tunel https local (ngrok) sobre "php artisan serve": Laravel ve la
            // conexion entrante como http porque el tunel la reenvia asi, sin
            // proxies de confianza configurados que traduzcan esta cabecera.
            URL::forceScheme('https');
        }

        $zonaHoraria = Setting::get('general.zona_horaria', ZonasHorarias::DEFECTO);
        if (ZonasHorarias::esValida($zonaHoraria)) {
            config(['app.timezone' => $zonaHoraria]);
            date_default_timezone_set($zonaHoraria);
        }

        View::composer('dashboard.partials.sidebar', SidebarComposer::class);
        View::composer('dashboard.partials.header', HeaderComposer::class);

        Paginator::defaultView('vendor.pagination.dashboard');
        Paginator::defaultSimpleView('vendor.pagination.dashboard');

        $themeManager = $this->app->make(ThemeManager::class);
        $activeSlug = $themeManager->activeSlug();
        $viewsPath = $themeManager->viewsPath($activeSlug);

        $hasViews = File::isDirectory($viewsPath) && File::exists($viewsPath . '/landing.blade.php');
        if (!$hasViews) {
            $viewsPath = $themeManager->viewsPath('tema-base');
        }

        if (File::isDirectory($viewsPath)) {
            View::addNamespace('theme', $viewsPath);
        }

        View::composer('theme::*', PublicLayoutComposer::class);
    }
}
