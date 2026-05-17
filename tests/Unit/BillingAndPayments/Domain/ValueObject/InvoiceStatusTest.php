<?php

namespace Tests\Unit\BillingAndPayments\Domain\ValueObject;

use PHPUnit\Framework\TestCase;
use BillingAndPayments\Domain\ValueObject\InvoiceStatus;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;

class InvoiceStatusTest extends TestCase
{
    #[Test]
    public function it_allows_pending_to_paid(): void
    {
        $this->assertTrue(InvoiceStatus::Pending->canTransitionTo(InvoiceStatus::Paid));
    }

    #[Test]
    public function it_allows_pending_to_failed(): void
    {
        $this->assertTrue(InvoiceStatus::Pending->canTransitionTo(InvoiceStatus::Failed));
    }

    #[Test]
    public function it_allows_failed_to_paid(): void
    {
        $this->assertTrue(InvoiceStatus::Failed->canTransitionTo(InvoiceStatus::Paid));
    }

    #[Test]
    public function it_allows_paid_to_refunded(): void
    {
        $this->assertTrue(InvoiceStatus::Paid->canTransitionTo(InvoiceStatus::Refunded));
    }

    #[Test]
    public function it_forbids_transitions_from_refunded(): void
    {
        $status = InvoiceStatus::Refunded;
        $this->assertFalse($status->canTransitionTo(InvoiceStatus::Pending));
        $this->assertFalse($status->canTransitionTo(InvoiceStatus::Paid));
        $this->assertFalse($status->canTransitionTo(InvoiceStatus::Failed));
    }

    #[Test]
    public function it_throws_DomainException_when_assert_called_on_forbidden_transition(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Cannot transition invoice from refunded to pending.');
        InvoiceStatus::Refunded->assertCanTransitionTo(InvoiceStatus::Pending);
    }

    #[Test]
    #[DataProvider('transitionCases')]
    public function it_validates_transitions(
        InvoiceStatus $from,
        InvoiceStatus $to,
        bool $expected
    ): void {
        $this->assertSame($expected, $from->canTransitionTo($to));
    }

    public static function transitionCases(): array
    {
        return [
            [InvoiceStatus::Pending, InvoiceStatus::Paid, true],
            [InvoiceStatus::Pending, InvoiceStatus::Failed, true],
            [InvoiceStatus::Failed, InvoiceStatus::Paid, true],
            [InvoiceStatus::Paid, InvoiceStatus::Refunded, true],
            [InvoiceStatus::Pending, InvoiceStatus::Refunded, false],
            [InvoiceStatus::Pending, InvoiceStatus::Pending, false],
            [InvoiceStatus::Paid, InvoiceStatus::Pending, false],
            [InvoiceStatus::Paid, InvoiceStatus::Failed, false],
            [InvoiceStatus::Paid, InvoiceStatus::Paid, false],
            [InvoiceStatus::Failed, InvoiceStatus::Failed, false],
            [InvoiceStatus::Failed, InvoiceStatus::Refunded, false],
            [InvoiceStatus::Failed, InvoiceStatus::Pending, false],
            [InvoiceStatus::Refunded, InvoiceStatus::Pending, false],
            [InvoiceStatus::Refunded, InvoiceStatus::Paid, false],
            [InvoiceStatus::Refunded, InvoiceStatus::Failed, false],
            [InvoiceStatus::Refunded, InvoiceStatus::Refunded, false],
        ];
    }
}
