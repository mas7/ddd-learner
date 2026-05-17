<?php

namespace BillingAndPayments\Domain\Event;

interface EventDispatcher
{
    public function dispatch(DomainEvent $event): void;
}
