<?php

namespace App\Providers;

use App\Application\Services\ClockInterface;
use App\Application\Services\IdempotencyKeyValidator;
use App\Application\Services\SystemClock;
use App\Domain\Repositories\IdempotencyKeyRepositoryInterface;
use App\Domain\Repositories\TransactionRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Repositories\WalletRepositoryInterface;
use App\Infrastructure\Repositories\EloquentIdempotencyKeyRepository;
use App\Infrastructure\Repositories\EloquentTransactionRepository;
use App\Infrastructure\Repositories\EloquentUserRepository;
use App\Infrastructure\Repositories\EloquentWalletRepository;
use Illuminate\Support\ServiceProvider;

class WalletServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repository bindings
        $this->app->bind(
            WalletRepositoryInterface::class,
            EloquentWalletRepository::class
        );

        $this->app->bind(
            TransactionRepositoryInterface::class,
            EloquentTransactionRepository::class
        );

        $this->app->bind(
            IdempotencyKeyRepositoryInterface::class,
            EloquentIdempotencyKeyRepository::class
        );

        $this->app->bind(
            UserRepositoryInterface::class,
            EloquentUserRepository::class
        );

        // Service bindings
        $this->app->bind(
            ClockInterface::class,
            SystemClock::class
        );

        $this->app->singleton(IdempotencyKeyValidator::class);
    }

    public function boot(): void
    {
        //
    }
}



