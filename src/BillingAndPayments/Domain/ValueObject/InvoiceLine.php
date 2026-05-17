<?php

namespace BillingAndPayments\Domain\ValueObject;

final class InvoiceLine
{
    public readonly string $description;
    public readonly Money $amount;

    public function __construct(string $description, Money $amount)
    {
        $trimmed = trim($description);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Invoice line description cannot be empty.');
        }
        if (mb_strlen($trimmed) > 200) {
            throw new \InvalidArgumentException('Invoice line description cannot exceed 200 characters.');
        }
        if ($amount->amount <= 0) {
            throw new \InvalidArgumentException("Invoice line amount must be positive, got: {$amount->amount}");
        }

        $this->description = $trimmed;
        $this->amount = $amount;
    }

    public function equals(InvoiceLine $other): bool
    {
        return $this->description === $other->description
            && $this->amount->equals($other->amount);
    }
}
