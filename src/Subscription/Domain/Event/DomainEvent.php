<?php

namespace Subscription\Domain\Event;

interface DomainEvent
{
    public function occurredAt(): \DateTimeImmutable;
}
