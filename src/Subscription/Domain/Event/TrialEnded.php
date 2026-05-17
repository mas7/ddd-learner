<?php

namespace Subscription\Domain\Event;

use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\TenantId;

final class TrialEnded implements DomainEvent
{
    public function __construct(
        public readonly SubscriptionId $subscriptionId,
        public readonly TenantId $tenantId,
        public readonly \DateTimeImmutable $newPeriodStart,
        public readonly \DateTimeImmutable $newPeriodEnd,
        public readonly \DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
