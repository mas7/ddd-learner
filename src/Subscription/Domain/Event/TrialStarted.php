<?php

namespace Subscription\Domain\Event;

use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\TenantId;

final class TrialStarted implements DomainEvent
{
    public readonly SubscriptionId $subscriptionId;
    public readonly TenantId $tenantId;
    public readonly PlanId $planId;
    public readonly \DateTimeImmutable $trialEndsAt;
    public readonly \DateTimeImmutable $occurredAt;

    public function __construct(
        SubscriptionId $subscriptionId,
        TenantId $tenantId,
        PlanId $planId,
        \DateTimeImmutable $trialEndsAt,
        \DateTimeImmutable $occurredAt
    ) {
        $this->subscriptionId = $subscriptionId;
        $this->tenantId       = $tenantId;
        $this->planId         = $planId;
        $this->trialEndsAt    = $trialEndsAt;
        $this->occurredAt     = $occurredAt;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
