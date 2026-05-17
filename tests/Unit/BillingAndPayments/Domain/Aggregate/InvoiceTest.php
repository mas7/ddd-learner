<?php

namespace Tests\Unit\BillingAndPayments\Domain\Aggregate;

use PHPUnit\Framework\TestCase;
use BillingAndPayments\Domain\Aggregate\Invoice;
use BillingAndPayments\Domain\Event\InvoiceIssued;
use BillingAndPayments\Domain\Event\InvoiceRefunded;
use BillingAndPayments\Domain\Event\PaymentFailed;
use BillingAndPayments\Domain\Event\PaymentSucceeded;
use BillingAndPayments\Domain\ValueObject\InvoiceId;
use BillingAndPayments\Domain\ValueObject\InvoiceLine;
use BillingAndPayments\Domain\ValueObject\InvoiceStatus;
use BillingAndPayments\Domain\ValueObject\Money;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use BillingAndPayments\Domain\ValueObject\TenantId;
use PHPUnit\Framework\Attributes\Test;

class InvoiceTest extends TestCase
{
    #[Test]
    public function it_can_be_issued_with_multiple_lines(): void
    {
        $issuedAt = new \DateTimeImmutable('2026-05-01');
        $dueAt = new \DateTimeImmutable('2026-05-31');

        $invoice = Invoice::issue(
            TenantId::generate(),
            SubscriptionId::generate(),
            $this->someLines(),
            $issuedAt,
            $dueAt,
        );

        $this->assertSame(InvoiceStatus::Pending, $invoice->status());
        $this->assertCount(2, $invoice->lines());
        $this->assertNull($invoice->paidAt());
        $this->assertNull($invoice->failedAt());
        $this->assertNull($invoice->refundedAt());
    }

    #[Test]
    public function it_computes_total_from_line_amounts(): void
    {
        $lines = [
            new InvoiceLine('Line A', new Money(10, 'USD')),
            new InvoiceLine('Line B', new Money(20, 'USD')),
            new InvoiceLine('Line C', new Money(30, 'USD')),
        ];

        $invoice = Invoice::issue(
            TenantId::generate(),
            SubscriptionId::generate(),
            $lines,
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
        );

        $total = $invoice->total();
        $this->assertSame(60, $total->amount);
        $this->assertSame('USD', $total->currency);
    }

    #[Test]
    public function it_throws_when_lines_are_empty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invoice must have at least one line.');
        Invoice::issue(
            TenantId::generate(),
            SubscriptionId::generate(),
            [],
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
        );
    }

    #[Test]
    public function it_throws_when_lines_have_different_currencies(): void
    {
        $lines = [
            new InvoiceLine('USD item', new Money(100, 'USD')),
            new InvoiceLine('EUR item', new Money(100, 'EUR')),
        ];

        $this->expectException(\InvalidArgumentException::class);
        Invoice::issue(
            TenantId::generate(),
            SubscriptionId::generate(),
            $lines,
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
        );
    }

    #[Test]
    public function it_throws_when_due_date_is_before_issued_date(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invoice due date must not be before the issued date.');
        Invoice::issue(
            TenantId::generate(),
            SubscriptionId::generate(),
            $this->someLines(),
            new \DateTimeImmutable('2026-05-31'),
            new \DateTimeImmutable('2026-05-01'),
        );
    }

    #[Test]
    public function it_records_an_invoice_issued_event_when_issued(): void
    {
        $tenantId = TenantId::generate();
        $subscriptionId = SubscriptionId::generate();
        $issuedAt = new \DateTimeImmutable('2026-05-01');
        $dueAt = new \DateTimeImmutable('2026-05-31');
        $lines = $this->someLines();

        $invoice = Invoice::issue($tenantId, $subscriptionId, $lines, $issuedAt, $dueAt);
        $events = $invoice->pullEvents();

        $this->assertCount(1, $events);
        $this->assertInstanceOf(InvoiceIssued::class, $events[0]);
        $event = $events[0];
        $this->assertTrue($invoice->id->equals($event->invoiceId));
        $this->assertTrue($tenantId->equals($event->tenantId));
        $this->assertTrue($subscriptionId->equals($event->subscriptionId));
        $this->assertTrue($invoice->total()->equals($event->total));
        $this->assertEquals($issuedAt, $event->issuedAt);
        $this->assertEquals($dueAt, $event->dueAt);
        $this->assertEquals($issuedAt, $event->occurredAt);
    }

    #[Test]
    public function it_considers_two_invoices_equal_when_id_matches(): void
    {
        $id = InvoiceId::generate();
        $tenantId = TenantId::generate();
        $subscriptionId = SubscriptionId::generate();
        $issuedAt = new \DateTimeImmutable('2026-05-01');
        $dueAt = new \DateTimeImmutable('2026-05-31');

        $invoice1 = Invoice::reconstitute(
            $id,
            $tenantId,
            $subscriptionId,
            InvoiceStatus::Pending,
            $this->someLines(),
            $issuedAt,
            $dueAt,
            null,
            null,
            null,
        );

        $invoice2 = Invoice::reconstitute(
            $id,
            TenantId::generate(),
            SubscriptionId::generate(),
            InvoiceStatus::Paid,
            [new InvoiceLine('Different', new Money(999, 'EUR'))],
            new \DateTimeImmutable('2020-01-01'),
            new \DateTimeImmutable('2020-02-01'),
            new \DateTimeImmutable('2020-01-15'),
            null,
            null,
        );

        $this->assertTrue($invoice1->equals($invoice2));
    }

    #[Test]
    public function it_does_not_record_events_when_reconstituted(): void
    {
        $invoice = Invoice::reconstitute(
            InvoiceId::generate(),
            TenantId::generate(),
            SubscriptionId::generate(),
            InvoiceStatus::Pending,
            $this->someLines(),
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
            null,
            null,
            null,
        );

        $this->assertSame([], $invoice->pullEvents());
    }

    #[Test]
    public function it_exposes_the_shared_currency_via_currency_method(): void
    {
        $invoice = Invoice::issue(
            TenantId::generate(),
            SubscriptionId::generate(),
            $this->someLines('EUR'),
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
        );

        $this->assertSame('EUR', $invoice->currency());
    }

    #[Test]
    public function it_can_be_paid_when_pending(): void
    {
        $now = new \DateTimeImmutable('2026-05-15');
        $invoice = $this->issueInvoice();
        $invoice->pullEvents();

        $invoice->pay($now);

        $this->assertSame(InvoiceStatus::Paid, $invoice->status());
        $this->assertEquals($now, $invoice->paidAt());
    }

    #[Test]
    public function it_can_be_paid_after_failure(): void
    {
        $now = new \DateTimeImmutable('2026-05-15');
        $invoice = $this->issueInvoice();
        $invoice->pullEvents();
        $invoice->fail($now);

        $invoice->pay($now);

        $this->assertSame(InvoiceStatus::Paid, $invoice->status());
        $this->assertEquals($now, $invoice->paidAt());
    }

    #[Test]
    public function it_can_be_failed_when_pending(): void
    {
        $now = new \DateTimeImmutable('2026-05-15');
        $invoice = $this->issueInvoice();
        $invoice->pullEvents();

        $invoice->fail($now);

        $this->assertSame(InvoiceStatus::Failed, $invoice->status());
        $this->assertEquals($now, $invoice->failedAt());
    }

    #[Test]
    public function it_can_be_refunded_when_paid(): void
    {
        $now = new \DateTimeImmutable('2026-05-15');
        $invoice = $this->issueInvoice();
        $invoice->pullEvents();
        $invoice->pay($now);

        $invoice->refund($now);

        $this->assertSame(InvoiceStatus::Refunded, $invoice->status());
        $this->assertEquals($now, $invoice->refundedAt());
    }

    #[Test]
    public function it_throws_DomainException_when_paying_a_refunded_invoice(): void
    {
        $now = new \DateTimeImmutable('2026-05-15');
        $invoice = $this->issueInvoice();
        $invoice->pullEvents();
        $invoice->pay($now);
        $invoice->refund($now);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Cannot transition invoice from refunded to paid.');
        $invoice->pay($now);
    }

    #[Test]
    public function it_throws_DomainException_when_refunding_a_pending_invoice(): void
    {
        $invoice = $this->issueInvoice();
        $invoice->pullEvents();

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Cannot transition invoice from pending to refunded.');
        $invoice->refund(new \DateTimeImmutable('2026-05-15'));
    }

    #[Test]
    public function it_records_a_payment_succeeded_event_when_paid(): void
    {
        $now = new \DateTimeImmutable('2026-05-15');
        $invoice = $this->issueInvoice();

        $invoice->pay($now);
        $events = $invoice->pullEvents();

        $this->assertCount(2, $events);
        $this->assertInstanceOf(InvoiceIssued::class, $events[0]);
        $this->assertInstanceOf(PaymentSucceeded::class, $events[1]);

        $event = $events[1];
        $this->assertTrue($invoice->id->equals($event->invoiceId));
        $this->assertTrue($invoice->total()->equals($event->total));
        $this->assertEquals($now, $event->paidAt);
        $this->assertEquals($now, $event->occurredAt);
    }

    #[Test]
    public function it_records_a_payment_failed_event_when_failed(): void
    {
        $now = new \DateTimeImmutable('2026-05-15');
        $invoice = $this->issueInvoice();

        $invoice->fail($now);
        $events = $invoice->pullEvents();

        $this->assertCount(2, $events);
        $this->assertInstanceOf(InvoiceIssued::class, $events[0]);
        $this->assertInstanceOf(PaymentFailed::class, $events[1]);

        $event = $events[1];
        $this->assertTrue($invoice->id->equals($event->invoiceId));
        $this->assertTrue($invoice->total()->equals($event->total));
        $this->assertEquals($now, $event->failedAt);
        $this->assertEquals($now, $event->occurredAt);
    }

    #[Test]
    public function it_records_an_invoice_refunded_event_when_refunded(): void
    {
        $now = new \DateTimeImmutable('2026-05-15');
        $invoice = $this->issueInvoice();
        $invoice->pay($now);

        $invoice->refund($now);
        $events = $invoice->pullEvents();

        $this->assertCount(3, $events);
        $this->assertInstanceOf(InvoiceIssued::class, $events[0]);
        $this->assertInstanceOf(PaymentSucceeded::class, $events[1]);
        $this->assertInstanceOf(InvoiceRefunded::class, $events[2]);

        $event = $events[2];
        $this->assertTrue($invoice->id->equals($event->invoiceId));
        $this->assertTrue($invoice->total()->equals($event->total));
        $this->assertEquals($now, $event->refundedAt);
        $this->assertEquals($now, $event->occurredAt);
    }

    private function issueInvoice(): Invoice
    {
        return Invoice::issue(
            TenantId::generate(),
            SubscriptionId::generate(),
            $this->someLines(),
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
        );
    }

    /** @return InvoiceLine[] */
    private function someLines(string $currency = 'USD'): array
    {
        return [
            new InvoiceLine('Pro plan — May', new Money(2900, $currency)),
            new InvoiceLine('Add-on seats', new Money(1500, $currency)),
        ];
    }
}
