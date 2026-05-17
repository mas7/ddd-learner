<?php

namespace Tests\Unit\BillingAndPayments\Infrastructure\Repository;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use BillingAndPayments\Domain\Aggregate\Invoice;
use BillingAndPayments\Domain\ValueObject\InvoiceId;
use BillingAndPayments\Domain\ValueObject\InvoiceLine;
use BillingAndPayments\Domain\ValueObject\InvoiceStatus;
use BillingAndPayments\Domain\ValueObject\Money;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use BillingAndPayments\Domain\ValueObject\TenantId;
use BillingAndPayments\Infrastructure\Repository\InMemoryInvoiceRepository;

class InMemoryInvoiceRepositoryTest extends TestCase
{
    #[Test]
    public function it_returns_null_when_invoice_is_not_found(): void
    {
        $repo = new InMemoryInvoiceRepository();
        $result = $repo->findById(InvoiceId::generate());
        $this->assertNull($result);
    }

    #[Test]
    public function it_saves_and_retrieves_an_invoice(): void
    {
        $repo = new InMemoryInvoiceRepository();
        $invoiceId = InvoiceId::generate();
        $invoice = $this->reconstituteInvoice($invoiceId, InvoiceStatus::Pending);

        $repo->save($invoice);

        $this->assertSame($invoice, $repo->findById($invoiceId));
    }

    #[Test]
    public function it_overwrites_an_existing_invoice_with_the_same_id(): void
    {
        $repo = new InMemoryInvoiceRepository();
        $invoiceId = InvoiceId::generate();
        $paidAt = new \DateTimeImmutable('2026-05-15');

        $invoice = $this->reconstituteInvoice($invoiceId, InvoiceStatus::Pending);
        $repo->save($invoice);

        $paid = Invoice::reconstitute(
            $invoiceId,
            $invoice->tenantId,
            $invoice->subscriptionId,
            InvoiceStatus::Paid,
            $invoice->lines(),
            $invoice->issuedAt(),
            $invoice->dueAt(),
            $paidAt,
            null,
            null,
        );

        $repo->save($paid);

        $retrieved = $repo->findById($invoiceId);

        $this->assertSame($paid, $retrieved);
        $this->assertSame(InvoiceStatus::Paid, $retrieved->status());
    }

    #[Test]
    public function it_distinguishes_invoices_by_id(): void
    {
        $repo = new InMemoryInvoiceRepository();
        $invoiceId1 = InvoiceId::generate();
        $invoiceId2 = InvoiceId::generate();

        $invoice1 = $this->reconstituteInvoice($invoiceId1, InvoiceStatus::Pending);
        $invoice2 = $this->reconstituteInvoice($invoiceId2, InvoiceStatus::Paid, paidAt: new \DateTimeImmutable('2026-05-15'));

        $repo->save($invoice1);
        $repo->save($invoice2);

        $retrieved1 = $repo->findById($invoiceId1);
        $retrieved2 = $repo->findById($invoiceId2);

        $this->assertSame($invoice1, $retrieved1);
        $this->assertSame($invoice2, $retrieved2);
        $this->assertNotSame($retrieved1, $retrieved2);
    }

    private function reconstituteInvoice(
        InvoiceId $id,
        InvoiceStatus $status,
        ?\DateTimeImmutable $paidAt = null,
    ): Invoice {
        return Invoice::reconstitute(
            $id,
            TenantId::generate(),
            SubscriptionId::generate(),
            $status,
            [new InvoiceLine('Pro plan', new Money(2900, 'USD'))],
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
            $paidAt,
            null,
            null,
        );
    }
}
