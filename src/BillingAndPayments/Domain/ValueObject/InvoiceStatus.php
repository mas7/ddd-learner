<?php

namespace BillingAndPayments\Domain\ValueObject;

enum InvoiceStatus: string
{
    case Pending  = 'pending';
    case Paid     = 'paid';
    case Failed   = 'failed';
    case Refunded = 'refunded';

    public function canTransitionTo(self $next): bool
    {
        return match (true) {
            $this === self::Pending && $next === self::Paid     => true,
            $this === self::Pending && $next === self::Failed   => true,
            $this === self::Failed  && $next === self::Paid     => true,
            $this === self::Paid    && $next === self::Refunded => true,
            default => false,
        };
    }

    public function assertCanTransitionTo(self $next): void
    {
        if (!$this->canTransitionTo($next)) {
            throw new \DomainException(
                "Cannot transition invoice from {$this->value} to {$next->value}."
            );
        }
    }
}
