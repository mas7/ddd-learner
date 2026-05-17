<?php

namespace Subscription\Infrastructure\Event;

use Subscription\Domain\Event\DomainEvent;
use Subscription\Domain\Event\EventDispatcher;

final class InMemoryEventDispatcher implements EventDispatcher
{
    /** @var DomainEvent[] */
    private array $dispatched = [];

    public function dispatch(DomainEvent $event): void
    {
        $this->dispatched[] = $event;
    }

    /** @return DomainEvent[] */
    public function dispatched(): array
    {
        return $this->dispatched;
    }
}
