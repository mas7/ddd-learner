<?php

namespace Tests\Unit\Subscription\Domain\ValueObject;

use PHPUnit\Framework\TestCase;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;

class SubscriptionStatusTest extends TestCase
{
    #[Test]
    public function it_allows_trialing_to_active(): void
    {
        $status = SubscriptionStatus::Trialing;
        $next = SubscriptionStatus::Active;
        $this->assertTrue($status->canTransitionTo($next));
    }

    #[Test]
    public function it_allows_active_to_past_due_and_back_to_active(): void
    {
        $status = SubscriptionStatus::Active;
        $next = SubscriptionStatus::PastDue;
        $this->assertTrue($status->canTransitionTo($next));
        $this->assertTrue($next->canTransitionTo($status));
    }

    #[Test]
    public function it_allows_any_state_to_canceled(): void
    {
        $status = SubscriptionStatus::Trialing;
        $next = SubscriptionStatus::Canceled;
        $this->assertTrue($status->canTransitionTo($next));
    }

    #[Test]
    public function it_forbids_transitions_from_canceled(): void
    {
        $status = SubscriptionStatus::Canceled;
        $next = SubscriptionStatus::Trialing;
        $this->assertFalse($status->canTransitionTo($next));
    }

    #[Test]
    public function it_forbids_returning_to_trialing(): void
    {
        $status = SubscriptionStatus::Canceled;
        $next = SubscriptionStatus::Trialing;
        $this->assertFalse($status->canTransitionTo($next));
    }

    #[Test]
    public function it_throws_DomainException_when_assert_called_on_forbidden_transition(): void
    {
        $status = SubscriptionStatus::Trialing;
        $next = SubscriptionStatus::PastDue;
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Cannot transition from trialing to past_due.");
        $status->assertCanTransitionTo($next);
    }

    #[Test]
    #[DataProvider('transitionCases')]
    public function it_validates_transitions(
        SubscriptionStatus $from,
        SubscriptionStatus $to,
        bool $expected
    ): void {
        $this->assertSame($expected, $from->canTransitionTo($to));
    }

    public static function transitionCases(): array
    {
        return [
            [SubscriptionStatus::Trialing, SubscriptionStatus::Active, true],
            [SubscriptionStatus::Trialing, SubscriptionStatus::Canceled, true],
            [SubscriptionStatus::Active, SubscriptionStatus::PastDue, true],
            [SubscriptionStatus::Active, SubscriptionStatus::Canceled, true],
            [SubscriptionStatus::PastDue, SubscriptionStatus::Active, true],
            [SubscriptionStatus::PastDue, SubscriptionStatus::Canceled, true],
            [SubscriptionStatus::Canceled, SubscriptionStatus::Trialing, false],
            [SubscriptionStatus::Canceled, SubscriptionStatus::Active, false],
            [SubscriptionStatus::Canceled, SubscriptionStatus::PastDue, false],
        ];
    }
}
