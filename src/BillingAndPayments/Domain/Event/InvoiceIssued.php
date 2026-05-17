<?php

namespace BillingAndPayments\Domain\Event;

use BillingAndPayments\Domain\ValueObject\InvoiceId;
use BillingAndPayments\Domain\ValueObject\Money;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use BillingAndPayments\Domain\ValueObject\TenantId;

final class InvoiceIssued implements DomainEvent
{
    public function __construct(
        public readonly InvoiceId $invoiceId,
        public readonly TenantId $tenantId,
        public readonly SubscriptionId $subscriptionId,
        public readonly Money $total,
        public readonly \DateTimeImmutable $issuedAt,
        public readonly \DateTimeImmutable $dueAt,
        public readonly \DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
