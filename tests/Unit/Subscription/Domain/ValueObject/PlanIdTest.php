<?php

namespace Tests\Unit\Subscription\Domain\ValueObject;

use PHPUnit\Framework\TestCase;
use Subscription\Domain\ValueObject\PlanId;
use PHPUnit\Framework\Attributes\Test;

class PlanIdTest extends TestCase
{
    #[Test]
    public function it_can_be_generated(): void
    {
        $planId = PlanId::generate();
        $this->assertInstanceOf(PlanId::class, $planId);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string) $planId);
    }

    #[Test]
    public function it_can_be_constructed_from_a_valid_uuid_string(): void
    {
        $planId = PlanId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $this->assertInstanceOf(PlanId::class, $planId);
        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', (string) $planId);
    }

    #[Test]
    public function it_throws_when_uuid_is_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid plan ID format, got: invalid-uuid');
        PlanId::fromString('invalid-uuid');
    }

    #[Test]
    public function it_considers_two_plan_ids_equal_when_value_matches(): void
    {
        $planId1 = PlanId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $planId2 = PlanId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $this->assertTrue($planId1->equals($planId2));
    }

    #[Test]
    public function it_considers_two_plan_ids_different_when_value_does_not_match(): void
    {
        $planId1 = PlanId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $planId2 = PlanId::fromString('123e4567-e89b-12d3-a456-426614174001');
        $this->assertFalse($planId1->equals($planId2));
    }
}