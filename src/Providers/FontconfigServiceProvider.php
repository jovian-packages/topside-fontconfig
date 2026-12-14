<?php

namespace Jovian\Fonts\Fontconfig\Providers;

use Surface\Fonts\FontFinderManager;
use Voyager\Contracts\Core\FrameworkCore;
use Voyager\NutsAndBolts\ServiceProvider;
use Jovian\Fonts\Fontconfig\Fonts\FontconfigFontFinder;

class FontconfigServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigs();

        $this->callAfterResolving(
            FontFinderManager::class,
            fn(FontFinderManager $finders) => $finders->extend(
                'fontconfig',
                fn(FrameworkCore $app) => new FontconfigFontFinder($app),
            ),
        );
    }

    public function boot(): void
    {
        $this->publishConfigs();
    }

    protected function configs(): array
    {
        $dir = dirname(__DIR__, 2).'/config';

        return ['fonts.finders.drivers.fontconfig' => "{$dir}/fontconfig.php"];
    }

    protected function mergeConfigs(): void
    {
        foreach ($this->configs() as $key => $path) {
            $this->mergeConfigFrom($path, $key);
        }
    }

    protected function publishConfigs(): void
    {
        $published = [];
        foreach ($this->configs() as $key => $path) {
            $published[$path] = $this->app->configPath("{$key}.php");
        }

        $this->publishes($published, 'surface-config');
    }
}
