<?php

namespace Subscription\Domain\Aggregate;

use Subscription\Domain\Event\DomainEvent;
use Subscription\Domain\Event\SubscriptionCanceled;
use Subscription\Domain\Event\SubscriptionMarkedPastDue;
use Subscription\Domain\Event\SubscriptionRecovered;
use Subscription\Domain\Event\TrialEnded;
use Subscription\Domain\Event\TrialStarted;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\TenantId;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionStatus;

class Subscription
{
    public readonly SubscriptionId $id;
    public readonly TenantId $tenantId;
    private PlanId $planId;
    private SubscriptionStatus $status;
    private \DateTimeImmutable $startedAt;
    private ?\DateTimeImmutable $trialEndsAt;
    private \DateTimeImmutable $currentPeriodStart;
    private \DateTimeImmutable $currentPeriodEnd;
    private ?\DateTimeImmutable $canceledAt;
    private array $recordedEvents = [];

    private function __construct(
        SubscriptionId $id,
        TenantId $tenantId,
        PlanId $planId,
        SubscriptionStatus $status,
        \DateTimeImmutable $startedAt,
        ?\DateTimeImmutable $trialEndsAt,
        \DateTimeImmutable $currentPeriodStart,
        \DateTimeImmutable $currentPeriodEnd,
        ?\DateTimeImmutable $canceledAt
    ) {
        $this->id                  = $id;
        $this->tenantId            = $tenantId;
        $this->planId              = $planId;
        $this->status              = $status;
        $this->startedAt           = $startedAt;
        $this->trialEndsAt         = $trialEndsAt;
        $this->currentPeriodStart  = $currentPeriodStart;
        $this->currentPeriodEnd    = $currentPeriodEnd;
        $this->canceledAt          = $canceledAt;
    }

    public static function startWithTrial(
        TenantId $tenantId,
        PlanId $planId,
        \DateTimeImmutable $now,
        int $trialDays
    ): self {
        if ($trialDays <= 0) {
            throw new \InvalidArgumentException("Trial days must be greater than 0, got: {$trialDays}");
        }

        $startedAt          = $now;
        $trialEndsAt        = $now->modify("+{$trialDays} days");
        $currentPeriodStart = $now;
        $currentPeriodEnd   = $trialEndsAt;

        $subscription = new self(
            SubscriptionId::generate(),
            $tenantId,
            $planId,
            SubscriptionStatus::Trialing,
            $startedAt,
            $trialEndsAt,
            $currentPeriodStart,
            $currentPeriodEnd,
            null
        );

        $subscription->recordEvent(new TrialStarted($subscription->id, $tenantId, $planId, $trialEndsAt, $now));

        return $subscription;
    }

    public static function reconstitute(
        SubscriptionId $id,
        TenantId $tenantId,
        PlanId $planId,
        SubscriptionStatus $status,
        \DateTimeImmutable $startedAt,
        ?\DateTimeImmutable $trialEndsAt,
        \DateTimeImmutable $currentPeriodStart,
        \DateTimeImmutable $currentPeriodEnd,
        ?\DateTimeImmutable $canceledAt
    ): self {
        return new self($id, $tenantId, $planId, $status, $startedAt, $trialEndsAt, $currentPeriodStart, $currentPeriodEnd, $canceledAt);
    }

    public function cancel(\DateTimeImmutable $now): void
    {
        $this->status->assertCanTransitionTo(SubscriptionStatus::Canceled);
        $this->status = SubscriptionStatus::Canceled;
        $this->canceledAt = $now;

        $this->recordEvent(new SubscriptionCanceled($this->id, $now, $now));
    }

    public function endTrial(\DateTimeImmutable $now, \DateInterval $billingInterval): void
    {
        $this->status->assertCanTransitionTo(SubscriptionStatus::Active);
        $this->status = SubscriptionStatus::Active;

        $this->currentPeriodStart = $now;
        $this->currentPeriodEnd = $now->add($billingInterval);

        $this->recordEvent(new TrialEnded(
            $this->id,
            $this->tenantId,
            $this->currentPeriodStart,
            $this->currentPeriodEnd,
            $now,
        ));
    }

    public function markPastDue(\DateTimeImmutable $now): void
    {
        $this->status->assertCanTransitionTo(SubscriptionStatus::PastDue);
        $this->status = SubscriptionStatus::PastDue;

        $this->recordEvent(new SubscriptionMarkedPastDue($this->id, $now));
    }

    public function recover(\DateTimeImmutable $now): void
    {
        $this->status->assertCanTransitionTo(SubscriptionStatus::Active);
        $this->status = SubscriptionStatus::Active;

        $this->recordEvent(new SubscriptionRecovered($this->id, $now));
    }

    public function planId(): PlanId
    {
        return $this->planId;
    }

    public function status(): SubscriptionStatus
    {
        return $this->status;
    }

    public function startedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function trialEndsAt(): ?\DateTimeImmutable
    {
        return $this->trialEndsAt;
    }

    public function currentPeriodStart(): \DateTimeImmutable
    {
        return $this->currentPeriodStart;
    }

    public function currentPeriodEnd(): \DateTimeImmutable
    {
        return $this->currentPeriodEnd;
    }

    public function canceledAt(): ?\DateTimeImmutable
    {
        return $this->canceledAt;
    }

    public function equals(Subscription $other): bool
    {
        return $this->id->equals($other->id);
    }

    private function recordEvent(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }

    public function pullEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];
        return $events;
    }
}
