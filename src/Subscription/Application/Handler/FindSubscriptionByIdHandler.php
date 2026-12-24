<?php

namespace Subscription\Application\Handler;

use Subscription\Application\Query\FindSubscriptionByIdQuery;
use Subscription\Application\Query\SubscriptionView;
use Subscription\Domain\Repository\SubscriptionRepository;

final class FindSubscriptionByIdHandler
{
    public function __construct(
        private SubscriptionRepository $repository,
    ) {}

    public function handle(FindSubscriptionByIdQuery $query): ?SubscriptionView
    {
        $subscription = $this->repository->findById($query->subscriptionId);

        // Another tenant's subscription looks the same as a missing one, so its existence isn't revealed.
        if ($subscription === null || ! $subscription->tenantId->equals($query->tenantId)) {
            return null;
        }

        return SubscriptionView::fromAggregate($subscription);
    }
}
