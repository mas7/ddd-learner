<?php

namespace Tests\Unit\Subscription\Domain\Aggregate;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Subscription\Domain\Aggregate\Subscription;
use Subscription\Infrastructure\Repository\InMemorySubscriptionRepository;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use Subscription\Domain\ValueObject\TenantId;

class InMemorySubscriptionRepositoryTest extends TestCase
{
    #[Test]
    public function it_returns_null_when_subscription_is_not_found(): void
    {
        $repo = new InMemorySubscriptionRepository();
        // Generate a SubscriptionId that is valid, but not persisted
        $unpersistedId = SubscriptionId::generate();
        $result = $repo->findById($unpersistedId);
        $this->assertNull($result);
    }

    #[Test]
    public function it_saves_and_retrieves_a_subscription(): void
    {
        $repo = new InMemorySubscriptionRepository();

        $subscriptionId = SubscriptionId::generate();
        $now = new \DateTimeImmutable('2025-01-01');

        $subscription = Subscription::reconstitute(
            $subscriptionId,
            TenantId::generate(),
            PlanId::generate(),
            SubscriptionStatus::Trialing,
            $now,
            $now->modify('+14 days'),
            $now,
            $now->modify('+14 days'),
            null
        );

        $repo->save($subscription);

        $retrieved = $repo->findById($subscriptionId);

        // Assert the retrieved object is the exact same instance (reference equality)
        $this->assertSame($subscription, $retrieved);
    }

    #[Test]
    public function it_overwrites_an_existing_subscription_with_the_same_id(): void
    {
        $repo = new InMemorySubscriptionRepository();

        $subscriptionId = SubscriptionId::generate();
        $now = new \DateTimeImmutable('2025-01-01');

        // Create and save the original (active/trialing) subscription
        $subscription = Subscription::reconstitute(
            $subscriptionId,
            TenantId::generate(),
            PlanId::generate(),
            SubscriptionStatus::Trialing,
            $now,
            $now->modify('+14 days'),
            $now,
            $now->modify('+14 days'),
            null
        );

        $repo->save($subscription);

        // "Mutate" by constructing a new Subscription object with the canceled status but same ID
        $canceled = Subscription::reconstitute(
            $subscriptionId,
            $subscription->tenantId,
            $subscription->planId(),
            SubscriptionStatus::Canceled,
            $subscription->startedAt(),
            $subscription->trialEndsAt(),
            $subscription->currentPeriodStart(),
            $subscription->currentPeriodEnd(),
            $now
        );

        $repo->save($canceled);

        $retrieved = $repo->findById($subscriptionId);

        $this->assertSame($canceled, $retrieved);
        $this->assertSame(SubscriptionStatus::Canceled, $retrieved->status());
    }

    #[Test]
    public function it_distinguishes_subscriptions_by_id(): void
    {
        $repo = new InMemorySubscriptionRepository();

        $subscriptionId1 = SubscriptionId::generate();
        $subscriptionId2 = SubscriptionId::generate();
        $now = new \DateTimeImmutable('2025-01-01');

        $subscription1 = Subscription::reconstitute(
            $subscriptionId1,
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
            $subscriptionId2,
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

        $retrieved1 = $repo->findById($subscriptionId1);
        $retrieved2 = $repo->findById($subscriptionId2);

        $this->assertSame($subscription1, $retrieved1);
        $this->assertSame($subscription2, $retrieved2);
        $this->assertNotSame($retrieved1, $retrieved2);
    }
}
