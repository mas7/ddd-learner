<?php

namespace BillingAndPayments\Infrastructure\Laravel;

use BillingAndPayments\Domain\Event\EventDispatcher;
use BillingAndPayments\Domain\Repository\InvoiceRepository;
use BillingAndPayments\Infrastructure\Event\LaravelEventDispatcher;
use BillingAndPayments\Infrastructure\EventSubscriber\IssueInvoiceOnTrialEnded;
use BillingAndPayments\Infrastructure\Repository\EloquentInvoiceRepository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Subscription\Domain\Event\TrialEnded;

final class BillingAndPaymentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            InvoiceRepository::class,
            EloquentInvoiceRepository::class,
        );

        $this->app->singleton(
            EventDispatcher::class,
            LaravelEventDispatcher::class,
        );
    }

    public function boot(): void
    {
        $events = $this->app->make(Dispatcher::class);

        $events->listen(
            TrialEnded::class,
            [IssueInvoiceOnTrialEnded::class, 'handle'],
        );
    }
}
