<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer;

use Illuminate\Support\ServiceProvider;
use function config_path;

final class AILogAnalyzerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ai-log-analyzer.php', 'ai-log-analyzer');

        $this->app->singleton(AIManager::class, static function ($app): AIManager {
            return new AIManager((array) $app['config']->get('ai-log-analyzer', []));
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/ai-log-analyzer.php' => config_path('ai-log-analyzer.php'),
        ], 'ai-log-analyzer-config');
    }
}
