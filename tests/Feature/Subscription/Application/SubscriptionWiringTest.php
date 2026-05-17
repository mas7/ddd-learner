<?php

namespace Tests\Feature\Subscription\Application;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Subscription\Application\Command\CancelSubscriptionCommand;
use Subscription\Application\Command\StartTrialCommand;
use Subscription\Application\Handler\CancelSubscriptionHandler;
use Subscription\Application\Handler\StartTrialHandler;
use Subscription\Domain\Event\EventDispatcher;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use Subscription\Domain\ValueObject\TenantId;
use Subscription\Infrastructure\Event\InMemoryEventDispatcher;
use Subscription\Infrastructure\Repository\EloquentSubscriptionRepository;
use Tests\TestCase;

class SubscriptionWiringTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_binds_the_eloquent_repository_to_the_interface(): void
    {
        $repo = $this->app->make(SubscriptionRepository::class);
        $this->assertInstanceOf(EloquentSubscriptionRepository::class, $repo);
    }

    #[Test]
    public function it_binds_the_event_dispatcher_to_the_interface(): void
    {
        $dispatcher = $this->app->make(EventDispatcher::class);
        $this->assertInstanceOf(InMemoryEventDispatcher::class, $dispatcher);
    }

    #[Test]
    public function start_trial_handler_persists_through_eloquent(): void
    {
        $handler = $this->app->make(StartTrialHandler::class);

        $id = $handler->handle(
            new StartTrialCommand(TenantId::generate(), PlanId::generate(), 14)
        );

        $repo = $this->app->make(SubscriptionRepository::class);
        $sub = $repo->findById($id);

        $this->assertNotNull($sub);
        $this->assertSame(SubscriptionStatus::Trialing, $sub->status());
        $this->assertDatabaseCount('subscriptions', 1);
    }

    #[Test]
    public function cancel_subscription_handler_updates_through_eloquent(): void
    {
        $startHandler = $this->app->make(StartTrialHandler::class);
        $cancelHandler = $this->app->make(CancelSubscriptionHandler::class);

        $id = $startHandler->handle(
            new StartTrialCommand(TenantId::generate(), PlanId::generate(), 14),
        );

        $cancelHandler->handle(
            new CancelSubscriptionCommand($id),
        );

        $sub = $this->app->make(SubscriptionRepository::class)->findById($id);
        $this->assertNotNull($sub);
        $this->assertSame(SubscriptionStatus::Canceled, $sub->status());
        $this->assertDatabaseCount('subscriptions', 1);
    }

    #[Test]
    public function event_dispatcher_singleton_collects_events_across_calls(): void
    {
        /** @var InMemoryEventDispatcher $dispatcher */
        $dispatcher = $this->app->make(EventDispatcher::class);
        $startHandler = $this->app->make(StartTrialHandler::class);

        $startHandler->handle(
            new StartTrialCommand(TenantId::generate(), PlanId::generate(), 14)
        );

        $this->assertCount(1, $dispatcher->dispatched());
    }

    #[Test]
    public function it_binds_system_clock_to_the_interface(): void
    {
        $clock = $this->app->make(\Subscription\Domain\Clock\Clock::class);
        $this->assertInstanceOf(\Subscription\Infrastructure\Clock\SystemClock::class, $clock);
    }
}
