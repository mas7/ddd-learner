<?php

namespace Subscription\Application\Query;

use Subscription\Domain\ValueObject\SubscriptionId;

final class FindSubscriptionByIdQuery
{
    public function __construct(
        public readonly SubscriptionId $subscriptionId,
    ) {}
}
