<?php

namespace BillingAndPayments\Infrastructure\Repository;

use BillingAndPayments\Domain\Aggregate\Invoice;
use BillingAndPayments\Domain\Repository\InvoiceRepository;
use BillingAndPayments\Domain\ValueObject\InvoiceId;

final class InMemoryInvoiceRepository implements InvoiceRepository
{
    /** @var array<string, Invoice> */
    private array $invoices = [];

    public function save(Invoice $invoice): void
    {
        $this->invoices[(string) $invoice->id] = $invoice;
    }

    public function findById(InvoiceId $id): ?Invoice
    {
        return $this->invoices[(string) $id] ?? null;
    }
}
