<?php

namespace Subscription\Application\Query;

use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\TenantId;

final class FindSubscriptionByIdQuery
{
    public function __construct(
        public readonly SubscriptionId $subscriptionId,
        public readonly TenantId $tenantId,
    ) {}
}
