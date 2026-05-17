<?php

namespace Tests\Unit\BillingAndPayments\Domain\ValueObject;

use PHPUnit\Framework\TestCase;
use BillingAndPayments\Domain\ValueObject\InvoiceLine;
use BillingAndPayments\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;

class InvoiceLineTest extends TestCase
{
    #[Test]
    public function it_can_be_created_with_a_description_and_amount(): void
    {
        $line = new InvoiceLine('Monthly subscription', new Money(1999, 'USD'));

        $this->assertSame('Monthly subscription', $line->description);
        $this->assertSame(1999, $line->amount->amount);
        $this->assertSame('USD', $line->amount->currency);
    }

    #[Test]
    public function it_trims_whitespace_from_the_description(): void
    {
        $line = new InvoiceLine('  Monthly subscription  ', new Money(1999, 'USD'));

        $this->assertSame('Monthly subscription', $line->description);
    }

    #[Test]
    public function it_throws_when_description_is_empty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invoice line description cannot be empty.');
        new InvoiceLine('   ', new Money(100, 'USD'));
    }

    #[Test]
    public function it_throws_when_description_exceeds_200_chars(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invoice line description cannot exceed 200 characters.');
        new InvoiceLine(str_repeat('a', 201), new Money(100, 'USD'));
    }

    #[Test]
    #[DataProvider('invalidAmounts')]
    public function it_throws_when_amount_is_zero_or_negative(int $amount, string $expectedMessage): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);
        new InvoiceLine('Valid line item', new Money($amount, 'USD'));
    }

    public static function invalidAmounts(): array
    {
        return [
            'zero' => [0, 'Invoice line amount must be positive, got: 0'],
            'negative' => [-100, 'Amount must not be negative, got: -100'],
        ];
    }

    #[Test]
    public function it_considers_two_lines_equal_when_description_and_amount_match(): void
    {
        $line1 = new InvoiceLine('Monthly subscription', new Money(1999, 'USD'));
        $line2 = new InvoiceLine('Monthly subscription', new Money(1999, 'USD'));

        $this->assertTrue($line1->equals($line2));
    }
}
