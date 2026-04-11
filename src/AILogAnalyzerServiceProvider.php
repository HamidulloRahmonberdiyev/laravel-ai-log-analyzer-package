<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer;

use Hamidullo\AILogAnalyzer\Analysis\LogEntryAnalysisHandler;
use Hamidullo\AILogAnalyzer\Application\DebuggingChatService;
use Hamidullo\AILogAnalyzer\Application\Dispatch\QueueAnalysisJobDispatcher;
use Hamidullo\AILogAnalyzer\Application\Filtering\CompositeLogEventFilter;
use Hamidullo\AILogAnalyzer\Application\Filtering\EnabledPackageFilter;
use Hamidullo\AILogAnalyzer\Application\Filtering\LogLevelAllowedFilter;
use Hamidullo\AILogAnalyzer\Application\Filtering\MessagePatternIgnoreFilter;
use Hamidullo\AILogAnalyzer\Application\Filtering\SkipMarkerFilter;
use Hamidullo\AILogAnalyzer\Application\Filtering\TelegramNotificationReadyFilter;
use Hamidullo\AILogAnalyzer\Application\LogAnalysisCoordinator;
use Hamidullo\AILogAnalyzer\Console\AiDebuggingChatCommand;
use Hamidullo\AILogAnalyzer\Contracts\AI\AIProviderFactoryInterface;
use Hamidullo\AILogAnalyzer\Contracts\Analysis\LogEntryAnalysisHandlerInterface;
use Hamidullo\AILogAnalyzer\Contracts\Context\ContextExporterInterface;
use Hamidullo\AILogAnalyzer\Contracts\Context\ContextSanitizerInterface;
use Hamidullo\AILogAnalyzer\Contracts\Dispatch\AnalysisJobDispatcherInterface;
use Hamidullo\AILogAnalyzer\Contracts\Filtering\LogEventFilterInterface;
use Hamidullo\AILogAnalyzer\Contracts\Notification\NotificationSenderInterface;
use Hamidullo\AILogAnalyzer\Contracts\RateLimit\AnalysisRateLimiterInterface;
use Hamidullo\AILogAnalyzer\Drivers\AIProviderFactory;
use Hamidullo\AILogAnalyzer\Infrastructure\Context\DefaultContextSanitizer;
use Hamidullo\AILogAnalyzer\Infrastructure\Context\SafeContextExporter;
use Hamidullo\AILogAnalyzer\Infrastructure\Debugging\DebuggingCodeContextBuilder;
use Hamidullo\AILogAnalyzer\Infrastructure\Debugging\MigrationBasenameLister;
use Hamidullo\AILogAnalyzer\Infrastructure\Debugging\PhpSourceSnippetReader;
use Hamidullo\AILogAnalyzer\Infrastructure\Debugging\PhpUseImportsExtractor;
use Hamidullo\AILogAnalyzer\Infrastructure\Debugging\RecentLogTailReader;
use Hamidullo\AILogAnalyzer\Infrastructure\Debugging\StackTracePathExtractor;
use Hamidullo\AILogAnalyzer\Infrastructure\RateLimiting\LaravelAnalysisRateLimiter;
use Hamidullo\AILogAnalyzer\Infrastructure\Telegram\TelegramApiClient;
use Hamidullo\AILogAnalyzer\Jobs\RegisterTelegramWebhookJob;
use Hamidullo\AILogAnalyzer\Listeners\LogMessageListener;
use Hamidullo\AILogAnalyzer\Notifications\LogAnalysisNotificationBodyFormatter;
use Hamidullo\AILogAnalyzer\Notifications\TelegramNotificationSender;
use Hamidullo\AILogAnalyzer\Support\PackageQueueDispatch;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use function base_path;
use function config_path;

final class AILogAnalyzerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ai-log-analyzer.php', 'ai-log-analyzer');

        $this->app->singleton(LogEventFilterInterface::class, static function (): LogEventFilterInterface {
            return new CompositeLogEventFilter([
                new EnabledPackageFilter(),
                new TelegramNotificationReadyFilter(),
                new SkipMarkerFilter(),
                new LogLevelAllowedFilter(),
                new MessagePatternIgnoreFilter(),
            ]);
        });

        $this->app->singleton(ContextExporterInterface::class, SafeContextExporter::class);
        $this->app->singleton(ContextSanitizerInterface::class, DefaultContextSanitizer::class);
        $this->app->singleton(AnalysisRateLimiterInterface::class, LaravelAnalysisRateLimiter::class);
        $this->app->singleton(AIProviderFactoryInterface::class, AIProviderFactory::class);
        $this->app->singleton(TelegramApiClient::class);
        $this->app->singleton(NotificationSenderInterface::class, TelegramNotificationSender::class);
        $this->app->singleton(AnalysisJobDispatcherInterface::class, QueueAnalysisJobDispatcher::class);
        $this->app->singleton(LogAnalysisNotificationBodyFormatter::class);
        $this->app->singleton(LogEntryAnalysisHandlerInterface::class, LogEntryAnalysisHandler::class);
        $this->app->singleton(LogAnalysisCoordinator::class);
        $this->app->singleton(RecentLogTailReader::class);
        $this->app->singleton(MigrationBasenameLister::class);
        $this->app->singleton(StackTracePathExtractor::class);
        $this->app->singleton(PhpUseImportsExtractor::class);
        $this->app->singleton(PhpSourceSnippetReader::class);
        $this->app->singleton(DebuggingCodeContextBuilder::class, static function ($app): DebuggingCodeContextBuilder {
            return new DebuggingCodeContextBuilder(
                (string) $app->basePath(),
                $app->make(StackTracePathExtractor::class),
                $app->make(PhpUseImportsExtractor::class),
                $app->make(PhpSourceSnippetReader::class),
            );
        });
        $this->app->singleton(DebuggingChatService::class);

        $this->app->singleton(AIManager::class, static function ($app): AIManager {
            return new AIManager(
                $app->make(LogAnalysisCoordinator::class),
                $app['config'],
                $app->make(DebuggingChatService::class)
            );
        });

        $this->commands([
            AiDebuggingChatCommand::class,
        ]);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/ai-log-analyzer.php' => config_path('ai-log-analyzer.php'),
        ], 'ai-log-analyzer-config');

        $this->publishes([
            __DIR__ . '/../routes/telegram.php' => base_path('routes/ai-log-analyzer-telegram.php'),
        ], 'ai-log-analyzer-routes');

        $this->loadRoutesFrom(__DIR__ . '/../routes/telegram.php');

        if (! (bool) config('ai-log-analyzer.enabled', false)) {
            return;
        }

        Event::listen(MessageLogged::class, LogMessageListener::class);
        $this->registerTelegramWebhookIfNeeded();
    }

    private function registerTelegramWebhookIfNeeded(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $tg = config('ai-log-analyzer.telegram', []);
        $wh = is_array($tg['webhook'] ?? null) ? $tg['webhook'] : [];
        if (! (bool) ($wh['enabled'] ?? true)) {
            return;
        }

        if (! (bool) ($wh['register_on_boot'] ?? true)) {
            return;
        }

        $token = trim((string) ($tg['bot_token'] ?? ''));
        if ($token === '') {
            return;
        }

        $hash = RegisterTelegramWebhookJob::desiredHash($this->app['config']);
        if (Cache::get('ai-log-analyzer-telegram-webhook-hash') === $hash) {
            return;
        }

        $pending = RegisterTelegramWebhookJob::dispatch();
        PackageQueueDispatch::configure($pending, $this->app['config']);
    }
}
