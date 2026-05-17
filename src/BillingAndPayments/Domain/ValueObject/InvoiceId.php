<?php

namespace BillingAndPayments\Domain\ValueObject;

class InvoiceId
{
    public readonly string $value;

    public function __construct(string $value)
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) !== 1) {
            throw new \InvalidArgumentException("Invalid invoice ID format, got: {$value}");
        }
        $this->value = $value;
    }

    public static function generate(): self
    {
        return new self(\Ramsey\Uuid\Uuid::uuid7()->toString());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function equals(InvoiceId $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
