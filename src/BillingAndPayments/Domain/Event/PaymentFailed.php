<?php

namespace BillingAndPayments\Domain\Event;

use BillingAndPayments\Domain\ValueObject\InvoiceId;
use BillingAndPayments\Domain\ValueObject\Money;

final class PaymentFailed implements DomainEvent
{
    public function __construct(
        public readonly InvoiceId $invoiceId,
        public readonly Money $total,
        public readonly \DateTimeImmutable $failedAt,
        public readonly \DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
