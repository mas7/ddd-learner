<?php

namespace Subscription\Infrastructure\Repository;

use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Domain\ValueObject\SubscriptionId;

final class InMemorySubscriptionRepository implements SubscriptionRepository
{
    /** @var array<string, Subscription> */
    private array $subscriptions = [];

    public function save(Subscription $subscription): void
    {
        $this->subscriptions[(string) $subscription->id] = $subscription;
    }

    public function findById(SubscriptionId $id): ?Subscription
    {
        return $this->subscriptions[(string) $id] ?? null;
    }
}
