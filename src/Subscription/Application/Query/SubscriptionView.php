<?php

namespace Subscription\Application\Query;

use Subscription\Domain\Aggregate\Subscription;

final class SubscriptionView
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $planId,
        public readonly string $status,
        public readonly string $startedAt,
        public readonly ?string $trialEndsAt,
        public readonly string $currentPeriodStart,
        public readonly string $currentPeriodEnd,
        public readonly ?string $canceledAt,
    ) {}

    public static function fromAggregate(Subscription $sub): self
    {
        return new self(
            id: (string) $sub->id,
            tenantId: (string) $sub->tenantId,
            planId: (string) $sub->planId(),
            status: $sub->status()->value,
            startedAt: $sub->startedAt()->format(\DateTimeImmutable::ATOM),
            trialEndsAt: $sub->trialEndsAt()?->format(\DateTimeImmutable::ATOM),
            currentPeriodStart: $sub->currentPeriodStart()->format(\DateTimeImmutable::ATOM),
            currentPeriodEnd: $sub->currentPeriodEnd()->format(\DateTimeImmutable::ATOM),
            canceledAt: $sub->canceledAt()?->format(\DateTimeImmutable::ATOM),
        );
    }

    /** @return array<string, string|null> */
    public function toArray(): array
    {
        return [
            'id'                   => $this->id,
            'tenant_id'            => $this->tenantId,
            'plan_id'              => $this->planId,
            'status'               => $this->status,
            'started_at'           => $this->startedAt,
            'trial_ends_at'        => $this->trialEndsAt,
            'current_period_start' => $this->currentPeriodStart,
            'current_period_end'   => $this->currentPeriodEnd,
            'canceled_at'          => $this->canceledAt,
        ];
    }
}
