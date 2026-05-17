<?php

namespace Tests\Unit\Subscription\Domain\Aggregate;

use PHPUnit\Framework\TestCase;
use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\TenantId;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use PHPUnit\Framework\Attributes\Test;
use Subscription\Domain\Event\SubscriptionCanceled;
use Subscription\Domain\Event\SubscriptionMarkedPastDue;
use Subscription\Domain\Event\SubscriptionRecovered;
use Subscription\Domain\Event\TrialEnded;
use Subscription\Domain\Event\TrialStarted;

class SubscriptionTest extends TestCase
{
    #[Test]
    public function it_starts_with_a_trial(): void
    {
        $now          = new \DateTimeImmutable('now');
        $trialDays    = 14;
        $subscription = $this->startTrialFixture($now, $trialDays);

        $this->assertSame(SubscriptionStatus::Trialing, $subscription->status());
        $this->assertEquals($subscription->trialEndsAt(), $now->modify("+{$trialDays} days"));
        $this->assertNull($subscription->canceledAt());
    }

    #[Test]
    public function it_assigns_a_unique_id_on_start(): void
    {
        $now = new \DateTimeImmutable('now');
        $subscription1 = $this->startTrialFixture($now);
        $subscription2 = $this->startTrialFixture($now);
        $this->assertFalse($subscription1->equals($subscription2));
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidTrialDays')]
    public function it_throws_when_trial_days_is_not_positive(int $trialDays): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Subscription::startWithTrial(
            TenantId::generate(),
            PlanId::generate(),
            new \DateTimeImmutable('now'),
            $trialDays
        );
    }

    #[Test]
    public function it_can_be_canceled_during_trial(): void
    {
        $now = new \DateTimeImmutable('now');
        $trialDays = 14;
        $subscription = $this->startTrialFixture($now, $trialDays);

        $subscription->cancel($now);
        $this->assertSame(SubscriptionStatus::Canceled, $subscription->status());
        $this->assertEquals($subscription->canceledAt(), $now);
    }

    #[Test]
    public function it_throws_DomainException_when_canceling_an_already_canceled_subscription(): void
    {
        $now = new \DateTimeImmutable('now');
        $subscription = $this->startTrialFixture($now);
        $subscription->cancel($now);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Cannot transition from canceled to canceled.");
        $subscription->cancel($now);
    }

    #[Test]
    public function it_considers_two_subscriptions_equal_when_id_matches(): void
    {
        $now = new \DateTimeImmutable('now');
        $trialDays = 14;
        $subscription1 = Subscription::startWithTrial(TenantId::generate(), PlanId::generate(), $now, $trialDays);
        $subscription2 = Subscription::reconstitute($subscription1->id, $subscription1->tenantId, $subscription1->planId(), $subscription1->status(), $subscription1->startedAt(), $subscription1->trialEndsAt(), $subscription1->currentPeriodStart(), $subscription1->currentPeriodEnd(), $subscription1->canceledAt());
        $this->assertTrue($subscription1->equals($subscription2));
    }

    #[Test]
    public function it_can_end_trial(): void
    {
        $now = new \DateTimeImmutable('now');
        $billingInterval = new \DateInterval('P1M');
        $subscription = $this->startTrialFixture($now);
        $subscription->endTrial($now, $billingInterval);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status());
        $this->assertEquals($subscription->currentPeriodStart(), $now);
        $this->assertEquals($subscription->currentPeriodEnd(), $now->add($billingInterval));
    }

    #[Test]
    public function it_throws_when_ending_trial_on_an_already_active_subscription(): void
    {
        $now = new \DateTimeImmutable('now');
        $billingInterval = new \DateInterval('P1M');
        $subscription = $this->startTrialFixture($now);
        $subscription->endTrial($now, $billingInterval);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Cannot transition from active to active.");
        $subscription->endTrial($now, $billingInterval);
    }

    #[Test]
    public function it_can_mark_past_due_when_active(): void
    {
        $now             = new \DateTimeImmutable('now');
        $trialDays       = 7;
        $billingInterval = new \DateInterval('P7D');
        $subscription    = $this->startTrialFixture($now, $trialDays);

        $subscription->endTrial($now, $billingInterval);
        $periodEndBefore = $subscription->currentPeriodEnd();
        $subscription->markPastDue($now);

        $this->assertSame(SubscriptionStatus::PastDue, $subscription->status());
        $this->assertEquals($periodEndBefore, $subscription->currentPeriodEnd());
    }

    #[Test]
    public function it_throws_when_marking_past_due_on_a_trialing_subscription(): void
    {
        $now          = new \DateTimeImmutable('now');
        $subscription = $this->startTrialFixture($now);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Cannot transition from trialing to past_due.");
        $subscription->markPastDue($now);
    }

    #[Test]
    public function it_can_recover_from_past_due(): void
    {
        $now             = new \DateTimeImmutable('now');
        $trialDays       = 7;
        $billingInterval = new \DateInterval('P7D');
        $subscription    = $this->startTrialFixture($now, $trialDays);

        $subscription->endTrial($now, $billingInterval);
        $subscription->markPastDue($now);
        $subscription->recover($now);

        $this->assertSame(SubscriptionStatus::Active, $subscription->status());
    }

    #[Test]
    public function it_throws_when_recovering_from_an_active_subscription(): void
    {
        $now             = new \DateTimeImmutable('now');
        $trialDays       = 7;
        $billingInterval = new \DateInterval('P7D');
        $subscription    = $this->startTrialFixture($now, $trialDays);
        $subscription->endTrial($now, $billingInterval);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Cannot transition from active to active.");
        $subscription->recover($now);
    }

    #[Test]
    public function it_records_a_trial_started_event_when_starting_with_trial(): void
    {
        $now = new \DateTimeImmutable('now');
        $trialDays = 7;
        $subscription = $this->startTrialFixture($now, $trialDays);
        $events = $subscription->pullEvents();
        $event = $events[0];
        $this->assertCount(1, $events);
        $this->assertInstanceOf(TrialStarted::class, $event);
        $this->assertTrue($event->subscriptionId->equals($subscription->id));
        $this->assertEquals($now, $event->occurredAt);
    }

    #[Test]
    public function it_drains_events_after_pulling(): void
    {
        $now = new \DateTimeImmutable('now');
        $trialDays = 7;
        $subscription = $this->startTrialFixture($now, $trialDays);
        $events = $subscription->pullEvents();
        $this->assertCount(0, $subscription->pullEvents());
    }

    #[Test]
    public function it_does_not_record_events_when_reconstituting(): void
    {
        $now = new \DateTimeImmutable('now');
        $trialDays = 7;
        $subscription = $this->startTrialFixture($now, $trialDays);
        $subscription->pullEvents();
        $reconstituted = Subscription::reconstitute($subscription->id, $subscription->tenantId, $subscription->planId(), $subscription->status(), $subscription->startedAt(), $subscription->trialEndsAt(), $subscription->currentPeriodStart(), $subscription->currentPeriodEnd(), $subscription->canceledAt());
        $this->assertCount(0, $reconstituted->pullEvents());
    }

    #[Test]
    public function it_records_a_subscription_canceled_event(): void
    {
        $now = new \DateTimeImmutable('now');
        $subscription = $this->startTrialFixture($now);
        $subscription->cancel($now);

        $events = $subscription->pullEvents();
        $this->assertCount(2, $events);

        $this->assertInstanceOf(TrialStarted::class, $events[0]);
        $this->assertInstanceOf(SubscriptionCanceled::class, $events[1]);

        /** @var SubscriptionCanceled $canceled */
        $canceled = $events[1];
        $this->assertTrue($canceled->subscriptionId->equals($subscription->id));
        $this->assertEquals($now, $canceled->occurredAt);
        $this->assertEquals($now, $canceled->canceledAt);
    }

    #[Test]
    public function it_records_a_trial_ended_event(): void
    {
        $now = new \DateTimeImmutable('now');
        $subscription = $this->startTrialFixture($now);

        $subscription->endTrial($now, new \DateInterval('P1M'));
        $events = $subscription->pullEvents();

        // Should record both TrialStarted (from start) and TrialEnded (upon end)
        $this->assertCount(2, $events);

        // The second event should be TrialEnded with correct properties
        $this->assertInstanceOf(TrialEnded::class, $events[1]);
        /** @var TrialEnded $event */
        $event = $events[1];
        $this->assertTrue($event->subscriptionId->equals($subscription->id));
        $this->assertTrue($subscription->tenantId->equals($event->tenantId));
        $this->assertEquals($now, $event->occurredAt);
        $this->assertEquals($now, $event->newPeriodStart);
        $this->assertEquals($now->add(new \DateInterval('P1M')), $event->newPeriodEnd);
    }

    #[Test]
    public function it_records_a_marked_past_due_event(): void
    {
        $now = new \DateTimeImmutable('now');
        $subscription = $this->startTrialFixture($now);
        $subscription->endTrial($now, new \DateInterval('P1M'));
        $subscription->markPastDue($now);

        $events = $subscription->pullEvents();
        $this->assertCount(3, $events);

        // Find the SubscriptionMarkedPastDue event (should be the last)
        $event = $events[2];
        $this->assertInstanceOf(SubscriptionMarkedPastDue::class, $event);
        $this->assertTrue($event->subscriptionId->equals($subscription->id));
        $this->assertEquals($now, $event->occurredAt);
    }

    #[Test]
    public function it_records_a_recovered_event(): void
    {
        $now = new \DateTimeImmutable('now');
        $subscription = $this->startTrialFixture($now);
        $subscription->endTrial($now, new \DateInterval('P1M'));
        $subscription->markPastDue($now);
        $subscription->recover($now);

        $events = $subscription->pullEvents();
        $this->assertCount(4, $events);

        // First event: TrialStarted
        $this->assertInstanceOf(TrialStarted::class, $events[0]);
        // Second event: TrialEnded
        $this->assertInstanceOf(TrialEnded::class, $events[1]);
        // Third event: SubscriptionMarkedPastDue
        $this->assertInstanceOf(SubscriptionMarkedPastDue::class, $events[2]);
        // Fourth event: SubscriptionRecovered
        $this->assertInstanceOf(SubscriptionRecovered::class, $events[3]);

        /** @var SubscriptionRecovered $event */
        $event = $events[3];
        $this->assertTrue($event->subscriptionId->equals($subscription->id));
        $this->assertEquals($now, $event->occurredAt);
    }


    private function startTrialFixture(\DateTimeImmutable $now, int $trialDays = 7): Subscription
    {
        return Subscription::startWithTrial(
            TenantId::generate(),
            PlanId::generate(),
            $now,
            $trialDays
        );
    }

    public static function invalidTrialDays(): array
    {
        return [
            'zero'     => [0],
            'negative' => [-5],
            'minus one' => [-1],
        ];
    }
}
