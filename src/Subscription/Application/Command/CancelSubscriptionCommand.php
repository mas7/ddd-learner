<?php

namespace Subscription\Application\Command;

use Subscription\Domain\ValueObject\SubscriptionId;

final class CancelSubscriptionCommand
{
    public function __construct(
        public readonly SubscriptionId $subscriptionId,
    ) {}
}
