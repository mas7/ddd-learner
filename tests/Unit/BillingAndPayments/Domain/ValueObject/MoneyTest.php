<?php

namespace Tests\Unit\BillingAndPayments\Domain\ValueObject;

use PHPUnit\Framework\TestCase;
use BillingAndPayments\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\Test;

class MoneyTest extends TestCase
{
    #[Test]
    public function it_can_be_created_with_valid_amount_and_currency(): void
    {
        $money = new Money(100, 'USD');
        $this->assertInstanceOf(Money::class, $money);
        $this->assertSame(100, $money->amount);
        $this->assertSame('USD', $money->currency);
    }

    #[Test]
    public function it_throws_when_amount_is_negative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount must not be negative, got: -100');
        new Money(-100, 'USD');
    }

    #[Test]
    public function it_throws_when_currency_is_not_3_uppercase_letters(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Currency must be 3 uppercase letters (e.g. USD, EUR), got: 'usd'");
        new Money(100, 'usd');
    }

    #[Test]
    public function it_throws_when_currency_is_wrong(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Currency must be 3 uppercase letters (e.g. USD, EUR), got: 'USDD'");
        new Money(100, 'USDD');
    }

    #[Test]
    public function it_adds_two_amounts_in_the_same_currency(): void
    {
        $money1 = new Money(100, 'USD');
        $money2 = new Money(200, 'USD');
        $result = $money1->add($money2);
        $this->assertInstanceOf(Money::class, $result);
        $this->assertSame(300, $result->amount);
        $this->assertSame('USD', $result->currency);
    }

    #[Test]
    public function it_throws_when_adding_amounts_in_different_currencies(): void
    {
        $money1 = new Money(100, 'USD');
        $money2 = new Money(200, 'EUR');
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Currencies must be the same to add, got: USD and EUR");
        $money1->add($money2);
    }

    #[Test]
    public function it_throws_when_subtract_would_go_negative(): void
    {
        $money1 = new Money(100, 'USD');
        $money2 = new Money(200, 'USD');
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Amount must be greater than the other amount to subtract, got: 100 and 200");
        $money1->subtract($money2);
    }

    #[Test]
    public function it_considers_two_money_objects_equal_when_amount_and_currency_match(): void
    {
        $money1 = new Money(100, 'USD');
        $money2 = new Money(100, 'USD');
        $this->assertTrue($money1->equals($money2));
    }
}
