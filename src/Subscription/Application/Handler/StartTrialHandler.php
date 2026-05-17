<?php

namespace Subscription\Application\Handler;

use Subscription\Application\Command\StartTrialCommand;
use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\Event\EventDispatcher;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\Clock\Clock;

final class StartTrialHandler
{
    public function __construct(
        private SubscriptionRepository $repository,
        private EventDispatcher $dispatcher,
        private Clock $clock,
    ) {}

    public function handle(StartTrialCommand $command): SubscriptionId
    {
        $subscription = Subscription::startWithTrial(
            $command->tenantId,
            $command->planId,
            $this->clock->now(),
            $command->trialDays,
        );

        $this->repository->save($subscription);

        foreach ($subscription->pullEvents() as $event) {
            $this->dispatcher->dispatch($event);
        }

        return $subscription->id;
    }
}
