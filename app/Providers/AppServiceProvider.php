<?php

namespace App\Providers;

use Spatie\Permission\Middleware\RoleMiddleware;
use Livewire\Livewire;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\HasPermissionTo;
use App\Services\Translators\DeepTranslate\DeepTranslate;
use App\Services\Translators\NlpTranslation\NlpTranslation;
use Filament\Support\Assets\Css;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\Assets\Js;
use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\ServiceProvider;
use Opcodes\LogViewer\Facades\LogViewer;
use Romanlazko\Telegram\App\Bot;
use Romanlazko\Telegram\Models\TelegramBot;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind('rapid-api-translator', function () {
            return new NlpTranslation(env('RAPID_API_KEY'));
        });

        $this->app->bind('bot', function () {
            return new Bot(env('TELEGRAM_BOT_TOKEN', TelegramBot::first()->token));
        });

        if ($this->app->isLocal() && class_exists(\Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider::class)) {
            $this->app->register(\Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider::class);
        }

        $this->app->bind('htmlpurifier', function ($app) {
            $config = HTMLPurifier_Config::createDefault();
            return new HTMLPurifier($config);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        FilamentColor::register([
            'danger' => Color::Red,
            'gray' => Color::Zinc,
            'info' => Color::Blue,
            'primary' => Color::Indigo,
            'success' => Color::Green,
            'warning' => Color::Amber,
            'neutral' => Color::Neutral,
            'white' => Color::hex('#ffffff'),
            'pink' => Color::Pink,
            'orange' => Color::Orange,
            'dark' => Color::hex('#1f2937'),
            'slate' => Color::Slate,
            'stone' => Color::Stone,
        ]);

        FilamentAsset::register([
            Js::make('ops-map', __DIR__ . '../../../resources/js/ops-map.js'),
            Css::make('ops-map', __DIR__.'../../../resources/css/ops-map.css'),
        ]);

        // Re-check admin access on every Livewire update, not only on page load
        Livewire::addPersistentMiddleware([
            RoleMiddleware::class,
            HasPermissionTo::class,
            EnsureEmailIsVerified::class,
        ]);

        LogViewer::auth(function ($request) {
            return (bool) $request->user()?->hasRole('super-duper-admin');
        });
    }
}
