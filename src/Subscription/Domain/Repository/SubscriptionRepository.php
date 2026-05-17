<?php

namespace Subscription\Domain\Repository;

use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\ValueObject\SubscriptionId;

interface SubscriptionRepository
{
    public function save(Subscription $subscription): void;

    public function findById(SubscriptionId $id): ?Subscription;
}
