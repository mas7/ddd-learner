<?php

namespace Tests\Unit\BillingAndPayments\Domain\ValueObject;

use PHPUnit\Framework\TestCase;
use BillingAndPayments\Domain\ValueObject\InvoiceId;
use PHPUnit\Framework\Attributes\Test;

class InvoiceIdTest extends TestCase
{
    #[Test]
    public function it_can_be_generated(): void
    {
        $invoiceId = InvoiceId::generate();
        $this->assertInstanceOf(InvoiceId::class, $invoiceId);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string) $invoiceId);
    }

    #[Test]
    public function it_can_be_constructed_from_a_valid_uuid_string(): void
    {
        $invoiceId = InvoiceId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $this->assertInstanceOf(InvoiceId::class, $invoiceId);
        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', (string) $invoiceId);
    }

    #[Test]
    public function it_throws_when_uuid_is_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid invoice ID format, got: invalid-uuid');
        InvoiceId::fromString('invalid-uuid');
    }

    #[Test]
    public function it_considers_two_invoice_ids_equal_when_value_matches(): void
    {
        $invoiceId1 = InvoiceId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $invoiceId2 = InvoiceId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $this->assertTrue($invoiceId1->equals($invoiceId2));
    }

    #[Test]
    public function it_considers_two_invoice_ids_different_when_value_does_not_match(): void
    {
        $invoiceId1 = InvoiceId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $invoiceId2 = InvoiceId::fromString('123e4567-e89b-12d3-a456-426614174001');
        $this->assertFalse($invoiceId1->equals($invoiceId2));
    }
}
