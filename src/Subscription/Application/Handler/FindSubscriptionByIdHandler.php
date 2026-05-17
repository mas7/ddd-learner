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

        if ($subscription === null) {
            return null;
        }

        return SubscriptionView::fromAggregate($subscription);
    }
}
