<?php

namespace Subscription\Domain\Event;

interface EventDispatcher
{
    public function dispatch(DomainEvent $event): void;
}
