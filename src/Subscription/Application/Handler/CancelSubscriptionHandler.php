<?php

namespace Subscription\Application\Handler;

use Subscription\Application\Command\CancelSubscriptionCommand;
use Subscription\Domain\Exception\SubscriptionNotFoundException;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Domain\Event\EventDispatcher;
use Subscription\Domain\Clock\Clock;

final class CancelSubscriptionHandler
{
    public function __construct(
        private SubscriptionRepository $repository,
        private EventDispatcher $dispatcher,
        private Clock $clock,
    ) {}

    public function handle(CancelSubscriptionCommand $command): void
    {
        $subscription = $this->repository->findById($command->subscriptionId);

        // Another tenant's subscription looks the same as a missing one, so its existence isn't revealed.
        if ($subscription === null || ! $subscription->tenantId->equals($command->tenantId)) {
            throw SubscriptionNotFoundException::withId($command->subscriptionId);
        }

        $subscription->cancel($this->clock->now());

        $this->repository->save($subscription);

        foreach ($subscription->pullEvents() as $event) {
            $this->dispatcher->dispatch($event);
        }
    }
}
