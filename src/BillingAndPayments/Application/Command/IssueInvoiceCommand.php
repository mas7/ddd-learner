<?php

namespace BillingAndPayments\Application\Command;

use BillingAndPayments\Domain\ValueObject\InvoiceLine;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use BillingAndPayments\Domain\ValueObject\TenantId;

final class IssueInvoiceCommand
{
    /**
     * @param InvoiceLine[] $lines
     */
    public function __construct(
        public readonly TenantId $tenantId,
        public readonly SubscriptionId $subscriptionId,
        public readonly array $lines,
        public readonly \DateTimeImmutable $issuedAt,
        public readonly \DateTimeImmutable $dueAt,
    ) {}
}
