<?php

namespace Subscription\Infrastructure\Event;

use Illuminate\Contracts\Events\Dispatcher;
use Subscription\Domain\Event\DomainEvent;
use Subscription\Domain\Event\EventDispatcher;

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
