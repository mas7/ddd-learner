<?php

namespace Tests\Unit\Subscription\Domain\Entity;

use PHPUnit\Framework\TestCase;
use Subscription\Domain\Entity\Plan;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\Test;

class PlanTest extends TestCase
{
    #[Test]
    public function it_can_be_created_with_a_name_and_price(): void
    {
        $plan = Plan::create('Test Plan', new Money(100, 'USD'));
        $this->assertInstanceOf(Plan::class, $plan);
        $this->assertSame('Test Plan', $plan->name());
        $this->assertSame(100, $plan->price()->amount);
        $this->assertSame('USD', $plan->price()->currency);
    }

    #[Test]
    public function it_assigns_a_unique_id_on_create(): void
    {
        $plan1 = Plan::create('Test Plan', new Money(100, 'USD'));
        $plan2 = Plan::create('Test Plan', new Money(100, 'USD'));
        $this->assertFalse($plan1->equals($plan2));
    }

    #[Test]
    public function it_can_be_reconstituted_with_a_given_id(): void
    {
        $planId = PlanId::generate();
        $plan = Plan::reconstitute($planId, 'Test Plan', new Money(100, 'USD'));
        $this->assertInstanceOf(Plan::class, $plan);
        $this->assertSame('Test Plan', $plan->name());
        $this->assertSame(100, $plan->price()->amount);
        $this->assertSame('USD', $plan->price()->currency);
    }

    #[Test]
    public function it_throws_when_name_is_empty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Name cannot be empty");
        Plan::create('', new Money(100, 'USD'));
    }

    #[Test]
    public function it_throws_when_name_exceeds_100_chars(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Name cannot be longer than 100 characters");
        Plan::create('a'.str_repeat('a', 101), new Money(100, 'USD'));
    }

    #[Test]
    public function it_can_be_renamed(): void
    {
        $plan = Plan::create('Test Plan', new Money(100, 'USD'));
        $plan->rename('New Test Plan');
        $this->assertSame('New Test Plan', $plan->name());
    }

    #[Test]
    public function it_can_change_price_in_the_same_currency(): void
    {
        $plan = Plan::create('Test Plan', new Money(100, 'USD'));
        $plan->changePrice(new Money(200, 'USD'));
        $this->assertSame(200, $plan->price()->amount);
        $this->assertSame('USD', $plan->price()->currency);
    }

    #[Test]
    public function it_throws_when_changing_price_to_different_currency(): void
    {
        $plan = Plan::create('Test Plan', new Money(100, 'USD'));
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Currency must be the same as the current price");
        $plan->changePrice(new Money(200, 'EUR'));
    }

    #[Test]
    public function it_considers_two_plans_equal_when_id_matches_even_if_name_and_price_differ(): void
    {
        $plan1 = Plan::create('Test Plan', new Money(100, 'USD'));
        $plan2 = Plan::reconstitute($plan1->id, 'Different Name', new Money(100, 'USD'));
        $this->assertTrue($plan1->equals($plan2));
    }
}