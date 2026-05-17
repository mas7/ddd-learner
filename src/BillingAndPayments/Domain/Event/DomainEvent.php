<?php

namespace BillingAndPayments\Domain\Event;

interface DomainEvent
{
    public function occurredAt(): \DateTimeImmutable;
}
