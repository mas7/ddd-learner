<?php

namespace BillingAndPayments\Domain\Repository;

use BillingAndPayments\Domain\Aggregate\Invoice;
use BillingAndPayments\Domain\ValueObject\InvoiceId;

interface InvoiceRepository
{
    public function save(Invoice $invoice): void;

    public function findById(InvoiceId $id): ?Invoice;
}
