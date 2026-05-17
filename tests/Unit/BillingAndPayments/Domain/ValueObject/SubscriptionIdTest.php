<?php

namespace Tests\Unit\BillingAndPayments\Domain\ValueObject;

use PHPUnit\Framework\TestCase;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use PHPUnit\Framework\Attributes\Test;

class SubscriptionIdTest extends TestCase
{
    #[Test]
    public function it_can_be_generated(): void
    {
        $subscriptionId = SubscriptionId::generate();
        $this->assertInstanceOf(SubscriptionId::class, $subscriptionId);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string) $subscriptionId);
    }

    #[Test]
    public function it_can_be_constructed_from_a_valid_uuid_string(): void
    {
        $subscriptionId = SubscriptionId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $this->assertInstanceOf(SubscriptionId::class, $subscriptionId);
        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', (string) $subscriptionId);
    }

    #[Test]
    public function it_throws_when_uuid_is_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid subscription ID format, got: invalid-uuid');
        SubscriptionId::fromString('invalid-uuid');
    }

    #[Test]
    public function it_considers_two_subscription_ids_equal_when_value_matches(): void
    {
        $subscriptionId1 = SubscriptionId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $subscriptionId2 = SubscriptionId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $this->assertTrue($subscriptionId1->equals($subscriptionId2));
    }

    #[Test]
    public function it_considers_two_subscription_ids_different_when_value_does_not_match(): void
    {
        $subscriptionId1 = SubscriptionId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $subscriptionId2 = SubscriptionId::fromString('123e4567-e89b-12d3-a456-426614174001');
        $this->assertFalse($subscriptionId1->equals($subscriptionId2));
    }
}
