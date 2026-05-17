<?php

namespace Subscription\Domain\Event;

use Subscription\Domain\ValueObject\SubscriptionId;

final class SubscriptionRecovered implements DomainEvent
{
    public function __construct(
        public readonly SubscriptionId $subscriptionId,
        public readonly \DateTimeImmutable $occurredAt
    ) {
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
