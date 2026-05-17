<?php

namespace BillingAndPayments\Infrastructure\Event;

use BillingAndPayments\Domain\Event\DomainEvent;
use BillingAndPayments\Domain\Event\EventDispatcher;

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
