<?php

namespace Subscription\Application\Command;

use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\TenantId;

final class CancelSubscriptionCommand
{
    public function __construct(
        public readonly SubscriptionId $subscriptionId,
        public readonly TenantId $tenantId,
    ) {}
}
