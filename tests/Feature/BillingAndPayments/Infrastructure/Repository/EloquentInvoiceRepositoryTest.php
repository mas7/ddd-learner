<?php

namespace Tests\Feature\BillingAndPayments\Infrastructure\Repository;

use BillingAndPayments\Domain\Aggregate\Invoice;
use BillingAndPayments\Domain\ValueObject\InvoiceId;
use BillingAndPayments\Domain\ValueObject\InvoiceLine;
use BillingAndPayments\Domain\ValueObject\InvoiceStatus;
use BillingAndPayments\Domain\ValueObject\Money;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use BillingAndPayments\Domain\ValueObject\TenantId;
use BillingAndPayments\Infrastructure\Repository\EloquentInvoiceRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentInvoiceRepositoryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_returns_null_when_invoice_is_not_found(): void
    {
        $repo = new EloquentInvoiceRepository();

        $this->assertNull($repo->findById(InvoiceId::generate()));
    }

    #[Test]
    public function it_persists_and_retrieves_an_invoice_with_multiple_lines(): void
    {
        $repo = new EloquentInvoiceRepository();
        $issued = $this->issueInvoice();

        $repo->save($issued);

        $retrieved = $repo->findById($issued->id);
        $retrievedLines = $retrieved->lines();

        $this->assertNotNull($retrieved);
        $this->assertCount(2, $retrievedLines);
        $this->assertSame('Pro plan — May', $retrievedLines[0]->description);
        $this->assertSame(2900, $retrievedLines[0]->amount->amount);
        $this->assertSame('USD', $retrievedLines[0]->amount->currency);
        $this->assertSame('Add-on seats', $retrievedLines[1]->description);
        $this->assertSame(1500, $retrievedLines[1]->amount->amount);
        $this->assertSame('USD', $retrievedLines[1]->amount->currency);
    }

    #[Test]
    public function it_updates_an_existing_invoice_when_saved_twice(): void
    {
        $repo = new EloquentInvoiceRepository();
        $issued = $this->issueInvoice();
        $repo->save($issued);

        $paidAt = new \DateTimeImmutable('2026-05-15');
        $issued->pullEvents();
        $issued->pay($paidAt);
        $repo->save($issued);

        $retrieved = $repo->findById($issued->id);

        $this->assertNotNull($retrieved);
        $this->assertSame(InvoiceStatus::Paid, $retrieved->status());
        $this->assertEquals($paidAt, $retrieved->paidAt());
        $this->assertDatabaseCount('invoices', 1);
    }

    #[Test]
    public function it_persists_a_refunded_invoice_with_all_timestamps(): void
    {
        $repo = new EloquentInvoiceRepository();
        $invoiceId = InvoiceId::generate();
        $paidAt = new \DateTimeImmutable('2026-05-15');
        $refundedAt = new \DateTimeImmutable('2026-05-20');

        $original = Invoice::reconstitute(
            $invoiceId,
            TenantId::generate(),
            SubscriptionId::generate(),
            InvoiceStatus::Refunded,
            [new InvoiceLine('Pro plan — May', new Money(2900, 'USD'))],
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
            $paidAt,
            null,
            $refundedAt,
        );

        $repo->save($original);

        $retrieved = $repo->findById($invoiceId);

        $this->assertNotNull($retrieved);
        $this->assertSame(InvoiceStatus::Refunded, $retrieved->status());
        $this->assertEquals($paidAt, $retrieved->paidAt());
        $this->assertEquals($refundedAt, $retrieved->refundedAt());
    }

    #[Test]
    public function it_distinguishes_invoices_by_id(): void
    {
        $repo = new EloquentInvoiceRepository();

        $invoice1 = $this->issueInvoice();
        $invoice2 = Invoice::issue(
            TenantId::generate(),
            SubscriptionId::generate(),
            [new InvoiceLine('Other plan', new Money(999, 'USD'))],
            new \DateTimeImmutable('2026-06-01'),
            new \DateTimeImmutable('2026-06-30'),
        );

        $repo->save($invoice1);
        $repo->save($invoice2);

        $retrieved1 = $repo->findById($invoice1->id);
        $retrieved2 = $repo->findById($invoice2->id);

        $this->assertNotNull($retrieved1);
        $this->assertNotNull($retrieved2);
        $this->assertFalse($retrieved1->id->equals($retrieved2->id));
        $this->assertDatabaseCount('invoices', 2);
    }

    private function issueInvoice(): Invoice
    {
        return Invoice::issue(
            TenantId::generate(),
            SubscriptionId::generate(),
            [
                new InvoiceLine('Pro plan — May', new Money(2900, 'USD')),
                new InvoiceLine('Add-on seats', new Money(1500, 'USD')),
            ],
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
        );
    }
}
