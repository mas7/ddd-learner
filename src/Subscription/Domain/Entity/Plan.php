<?php

namespace Subscription\Domain\Entity;

use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\Money;

class Plan {
    public readonly PlanId $id;
    private string $name;
    private Money $price;

    private function __construct(PlanId $id, string $name, Money $price)
    {
        $this->id = $id;
        $this->setName($name);
        $this->setPrice($price);
    }

    public static function create(string $name, Money $price): self
    {
        return new self(PlanId::generate(), $name, $price);
    }

    public static function reconstitute(PlanId $id, string $name, Money $price): self
    {
        return new self($id, $name, $price);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function price(): Money
    {
        return $this->price;
    }

    public function rename(string $name): void
    {
        $this->setName($name);
    }

    private function setName(string $name): void {
        $name = trim($name);

        if($name === '') {
            throw new \InvalidArgumentException("Name cannot be empty");
        }

        if(mb_strlen($name) > 100) {
            throw new \InvalidArgumentException("Name cannot be longer than 100 characters");
        }

        $this->name = $name;
    }

    public function changePrice(Money $newPrice): void
    {
        if($newPrice->currency !== $this->price->currency) {
            throw new \InvalidArgumentException("Currency must be the same as the current price");
        }

        $this->setPrice($newPrice);
    }

    private function setPrice(Money $price): void {
        if($price->amount < 0) {
            throw new \InvalidArgumentException("Price must not be negative, got: {$price->amount}");
        }

        $this->price = $price;
    }

    public function equals(Plan $other): bool
    {
        return $this->id->equals($other->id);
    }
}