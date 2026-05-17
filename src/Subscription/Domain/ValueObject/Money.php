<?php

namespace Subscription\Domain\ValueObject;

class Money
{
    public readonly int $amount;
    public readonly string $currency;

    public function __construct(int $amount, string $currency) {
        if ($amount < 0) {
            throw new \InvalidArgumentException("Amount must not be negative, got: {$amount}");                                                                    
        }
                                                                                  
        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {                      
            throw new \InvalidArgumentException("Currency must be 3 uppercase letters (e.g. USD, EUR), got: '{$currency}'");                                                                  
        }  
        
        $this->amount = $amount;
        $this->currency = $currency;
    }

    public function equals(Money $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public function add(Money $other): Money
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException(
                "Currencies must be the same to add, got: {$this->currency} and {$other->currency}"
            );
        }

        return new Money($this->amount + $other->amount, $this->currency);
    }

    public function subtract(Money $other): Money
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException(
                "Currencies must be the same to subtract, got: {$this->currency} and {$other->currency}"
            );
        }

        if ($this->amount < $other->amount) {
            throw new \InvalidArgumentException(
                "Amount must be greater than the other amount to subtract, got: {$this->amount} and {$other->amount}"
            );
        }

        return new Money($this->amount - $other->amount, $this->currency);
    }
}