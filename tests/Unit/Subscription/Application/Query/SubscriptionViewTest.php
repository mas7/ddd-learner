<?php

namespace Tests\Unit\Subscription\Application\Query;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Subscription\Application\Query\SubscriptionView;
use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use Subscription\Domain\ValueObject\TenantId;

class SubscriptionViewTest extends TestCase
{
    #[Test]
    public function it_projects_a_trialing_subscription_with_no_canceled_at(): void
    {
        $now = new \DateTimeImmutable('2025-01-01 10:00:00');
        $tenantId = TenantId::generate();
        $planId = PlanId::generate();

        $sub = Subscription::startWithTrial($tenantId, $planId, $now, 14);

        $view = SubscriptionView::fromAggregate($sub);

        $this->assertSame((string) $sub->id, $view->id);
        $this->assertSame((string) $tenantId, $view->tenantId);
        $this->assertSame((string) $planId, $view->planId);
        $this->assertSame('trialing', $view->status);
        $this->assertSame($now->format(\DateTimeImmutable::ATOM), $view->startedAt);
        $this->assertSame($now->modify('+14 days')->format(\DateTimeImmutable::ATOM), $view->trialEndsAt);
        $this->assertSame($now->format(\DateTimeImmutable::ATOM), $view->currentPeriodStart);
        $this->assertSame($now->modify('+14 days')->format(\DateTimeImmutable::ATOM), $view->currentPeriodEnd);
        $this->assertNull($view->canceledAt);
    }

    #[Test]
    public function it_projects_a_canceled_subscription_with_canceled_at_set(): void
    {
        $now = new \DateTimeImmutable('2025-01-01 10:00:00');
        $canceledAt = new \DateTimeImmutable('2025-06-15 12:00:00');

        $sub = Subscription::reconstitute(
            SubscriptionId::generate(),
            TenantId::generate(),
            PlanId::generate(),
            SubscriptionStatus::Canceled,
            $now,
            $now->modify('+14 days'),
            $now,
            $now->modify('+14 days'),
            $canceledAt
        );

        $view = SubscriptionView::fromAggregate($sub);

        $this->assertSame('canceled', $view->status);
        $this->assertSame($canceledAt->format(\DateTimeImmutable::ATOM), $view->canceledAt);
    }

    #[Test]
    public function it_returns_snake_case_keys_in_to_array(): void
    {
        $now = new \DateTimeImmutable('2025-01-01 10:00:00');
        $sub = Subscription::startWithTrial(
            TenantId::generate(),
            PlanId::generate(),
            $now,
            14,
        );

        $array = SubscriptionView::fromAggregate($sub)->toArray();

        $this->assertSame([
            'id',
            'tenant_id',
            'plan_id',
            'status',
            'started_at',
            'trial_ends_at',
            'current_period_start',
            'current_period_end',
            'canceled_at',
        ], array_keys($array));

        $this->assertArrayNotHasKey('tenantId', $array);
        $this->assertArrayNotHasKey('planId', $array);
        $this->assertArrayNotHasKey('startedAt', $array);
        $this->assertArrayNotHasKey('currentPeriodStart', $array);
    }
}
