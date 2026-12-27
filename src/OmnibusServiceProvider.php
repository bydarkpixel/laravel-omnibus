<?php

namespace DarkPixel\Omnibus;

use DarkPixel\Omnibus\Commands\RecordPricesCommand;
use DarkPixel\Omnibus\View\Price as PriceComponent;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class OmnibusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/omnibus.php', 'omnibus');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'omnibus');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'omnibus');

        Blade::component(PriceComponent::class, 'omnibus-price');

        if ($this->app->runningInConsole()) {
            $this->registerConsole();
        }
    }

    protected function registerConsole(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->commands(RecordPricesCommand::class);

        $this->publishes([__DIR__.'/../config/omnibus.php' => config_path('omnibus.php')], 'omnibus-config');
        $this->publishes([__DIR__.'/../lang' => lang_path('vendor/omnibus')], 'omnibus-lang');
        $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/omnibus')], 'omnibus-views');
    }
}
