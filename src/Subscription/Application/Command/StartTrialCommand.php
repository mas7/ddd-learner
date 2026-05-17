<?php

namespace Subscription\Application\Command;

use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\TenantId;

final class StartTrialCommand
{
    public function __construct(
        public readonly TenantId $tenantId,
        public readonly PlanId $planId,
        public readonly int $trialDays,
    ) {}
}
