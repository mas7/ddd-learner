<?php

namespace BillingAndPayments\Infrastructure\Event;

use BillingAndPayments\Domain\Event\DomainEvent;
use BillingAndPayments\Domain\Event\EventDispatcher;
use Illuminate\Contracts\Events\Dispatcher;

final class LaravelEventDispatcher implements EventDispatcher
{
    public function __construct(
        private Dispatcher $events,
    ) {}

    public function dispatch(DomainEvent $event): void
    {
        $this->events->dispatch($event);
    }
}
