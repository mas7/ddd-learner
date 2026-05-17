<?php

namespace Subscription\Domain\Exception;

use Subscription\Domain\ValueObject\SubscriptionId;

final class SubscriptionNotFoundException extends \DomainException
{
    public static function withId(SubscriptionId $id): self
    {
        return new self("Subscription with id {$id} not found.");
    }
}
