<?php

namespace Tests\Feature\Subscription\Infrastructure\Repository;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use Subscription\Domain\ValueObject\TenantId;
use Subscription\Infrastructure\Repository\EloquentSubscriptionRepository;
use Tests\TestCase;

class EloquentSubscriptionRepositoryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_returns_null_when_subscription_is_not_found(): void
    {
        $repo = new EloquentSubscriptionRepository();

        $result = $repo->findById(SubscriptionId::generate());

        $this->assertNull($result);
    }

    #[Test]
    public function it_persists_and_retrieves_a_trialing_subscription(): void
    {
        $original = $this->makeSavedTrialing();
        $repo = new EloquentSubscriptionRepository();

        $retrieved = $repo->findById($original->id);

        $this->assertNotNull($retrieved);
        $this->assertSubscriptionRoundTrip($original, $retrieved);
    }

    #[Test]
    public function it_updates_an_existing_subscription_when_saved_twice(): void
    {
        $repo = new EloquentSubscriptionRepository();
        $sub = $this->makeSavedTrialing($repo);

        $cancelNow = new \DateTimeImmutable('2025-06-15 12:00:00');
        $sub->cancel($cancelNow);
        $repo->save($sub);

        $retrieved = $repo->findById($sub->id);

        $this->assertNotNull($retrieved);
        $this->assertSame(SubscriptionStatus::Canceled, $retrieved->status());
        $this->assertEquals($cancelNow, $retrieved->canceledAt());
        $this->assertDatabaseCount('subscriptions', 1);
    }

    #[Test]
    public function it_persists_a_canceled_subscription_with_canceled_at(): void
    {
        $repo = new EloquentSubscriptionRepository();

        $now = new \DateTimeImmutable('2025-01-01 10:00:00');
        $canceledAt = new \DateTimeImmutable('2025-06-15 12:00:00');
        $subscriptionId = SubscriptionId::generate();

        $original = Subscription::reconstitute(
            $subscriptionId,
            TenantId::generate(),
            PlanId::generate(),
            SubscriptionStatus::Canceled,
            $now,
            $now->modify('+14 days'),
            $now,
            $now->modify('+14 days'),
            $canceledAt
        );

        $repo->save($original);

        $retrieved = $repo->findById($subscriptionId);

        $this->assertNotNull($retrieved);
        $this->assertSame(SubscriptionStatus::Canceled, $retrieved->status());
        $this->assertEquals($canceledAt, $retrieved->canceledAt());
    }

    #[Test]
    public function it_distinguishes_subscriptions_by_id(): void
    {
        $repo = new EloquentSubscriptionRepository();
        $now = new \DateTimeImmutable('2025-01-01');

        $subscription1 = Subscription::reconstitute(
            SubscriptionId::generate(),
            TenantId::generate(),
            PlanId::generate(),
            SubscriptionStatus::Active,
            $now,
            $now->modify('+30 days'),
            $now,
            $now->modify('+30 days'),
            null
        );

        $subscription2 = Subscription::reconstitute(
            SubscriptionId::generate(),
            TenantId::generate(),
            PlanId::generate(),
            SubscriptionStatus::Trialing,
            $now,
            $now->modify('+14 days'),
            $now,
            $now->modify('+14 days'),
            null
        );

        $repo->save($subscription1);
        $repo->save($subscription2);

        $retrieved1 = $repo->findById($subscription1->id);
        $retrieved2 = $repo->findById($subscription2->id);

        $this->assertNotNull($retrieved1);
        $this->assertNotNull($retrieved2);
        $this->assertFalse($retrieved1->id->equals($retrieved2->id));
        $this->assertFalse($retrieved1->tenantId->equals($retrieved2->tenantId));
        $this->assertFalse($retrieved1->planId()->equals($retrieved2->planId()));
        $this->assertSame(SubscriptionStatus::Active, $retrieved1->status());
        $this->assertSame(SubscriptionStatus::Trialing, $retrieved2->status());
        $this->assertDatabaseCount('subscriptions', 2);
    }

    private function makeSavedTrialing(?EloquentSubscriptionRepository $repo = null): Subscription
    {
        $repo ??= new EloquentSubscriptionRepository();

        $sub = Subscription::startWithTrial(
            TenantId::generate(),
            PlanId::generate(),
            new \DateTimeImmutable('2025-01-01 10:00:00'),
            14,
        );
        $repo->save($sub);

        return $sub;
    }

    private function assertSubscriptionRoundTrip(Subscription $original, Subscription $retrieved): void
    {
        $this->assertTrue($original->id->equals($retrieved->id));
        $this->assertTrue($original->tenantId->equals($retrieved->tenantId));
        $this->assertTrue($original->planId()->equals($retrieved->planId()));
        $this->assertSame($original->status(), $retrieved->status());
        $this->assertEquals($original->startedAt(), $retrieved->startedAt());
        $this->assertEquals($original->trialEndsAt(), $retrieved->trialEndsAt());
        $this->assertEquals($original->currentPeriodStart(), $retrieved->currentPeriodStart());
        $this->assertEquals($original->currentPeriodEnd(), $retrieved->currentPeriodEnd());
        $this->assertNull($retrieved->canceledAt());
    }
}
