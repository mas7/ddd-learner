<?php

namespace Subscription\Infrastructure\Laravel;

use Illuminate\Support\ServiceProvider;
use Subscription\Domain\Event\EventDispatcher;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Infrastructure\Event\InMemoryEventDispatcher;
use Subscription\Infrastructure\Repository\EloquentSubscriptionRepository;
use Subscription\Domain\Clock\Clock;
use Subscription\Infrastructure\Clock\SystemClock;

final class SubscriptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            SubscriptionRepository::class,
            EloquentSubscriptionRepository::class,
        );

        $this->app->singleton(
            EventDispatcher::class,
            InMemoryEventDispatcher::class,
        );

        $this->app->singleton(
            Clock::class,
            SystemClock::class,
        );
    }
}
