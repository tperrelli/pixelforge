<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use App\Domain\Repositories\GenerationRepositoryInterface;
use App\Domain\Repositories\LedgerRepositoryInterface;
use App\Domain\Repositories\TransactionManagerInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Repositories\WebhookRepositoryInterface;
use App\Infrastructure\Persistence\EloquentGenerationRepository;
use App\Infrastructure\Persistence\EloquentLedgerRepository;
use App\Infrastructure\Persistence\EloquentTransactionManager;
use App\Infrastructure\Persistence\EloquentUserRepository;
use App\Infrastructure\Persistence\EloquentWebhookRepository;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(GenerationRepositoryInterface::class, EloquentGenerationRepository::class);
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(LedgerRepositoryInterface::class, EloquentLedgerRepository::class);
        $this->app->bind(WebhookRepositoryInterface::class, EloquentWebhookRepository::class);
        $this->app->bind(TransactionManagerInterface::class, EloquentTransactionManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
