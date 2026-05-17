<?php

namespace Tests\Unit\Subscription\Application\Handler;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Subscription\Application\Command\StartTrialCommand;
use Subscription\Application\Handler\StartTrialHandler;
use Subscription\Domain\Event\TrialStarted;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\TenantId;
use Subscription\Infrastructure\Repository\InMemorySubscriptionRepository;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Infrastructure\Clock\FrozenClock;
use Subscription\Infrastructure\Event\InMemoryEventDispatcher;

class StartTrialHandlerTest extends TestCase
{
    #[Test]
    public function it_creates_a_subscription_and_saves_it_to_the_repository(): void
    {
        [$handler, $repo, $dispatcher] = $this->makeHandler();

        $command = new StartTrialCommand(
            TenantId::generate(),
            PlanId::generate(),
            14
        );

        $id = $handler->handle($command);

        $events = $dispatcher->dispatched();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(TrialStarted::class, $events[0]);

        $this->assertNotNull($repo->findById($id));
    }

    #[Test]
    public function it_returns_the_id_of_the_created_subscription(): void
    {
        [$handler, $repo, $dispatcher] = $this->makeHandler();

        $command = new StartTrialCommand(
            TenantId::generate(),
            PlanId::generate(),
            14
        );

        $id = $handler->handle($command);

        $sub = $repo->findById($id);

        $this->assertNotNull($sub);
        $this->assertTrue($id->equals($sub->id));
    }

    #[Test]
    public function it_uses_the_command_data_when_creating_the_subscription(): void
    {
        [$handler, $repo, $dispatcher] = $this->makeHandler();

        $tenantId = TenantId::generate();
        $planId = PlanId::generate();
        $command = new StartTrialCommand($tenantId, $planId, 14);

        $id = $handler->handle($command);

        $sub = $repo->findById($id);

        $this->assertNotNull($sub);
        $this->assertTrue($tenantId->equals($sub->tenantId));
        $this->assertTrue($planId->equals($sub->planId()));
    }

    #[Test]
    public function it_uses_the_clocks_current_time(): void
    {
        $now = new \DateTimeImmutable('2025-06-15 10:00:00');
        [$handler, $repo] = $this->makeHandler($now);

        $id = $handler->handle(new StartTrialCommand(
            TenantId::generate(),
            PlanId::generate(),
            14,
        ));

        $sub = $repo->findById($id);
        $this->assertNotNull($sub);
        $this->assertEquals($now, $sub->startedAt());
    }

    #[Test]
    public function it_propagates_validation_errors_from_the_aggregate(): void
    {
        [$handler, $repo, $dispatcher] = $this->makeHandler();

        $command = new StartTrialCommand(
            TenantId::generate(),
            PlanId::generate(),
            0
        );

        $this->expectException(\InvalidArgumentException::class);

        $handler->handle($command);
    }

    #[Test]
    public function it_dispatches_a_trial_started_event_after_save(): void
    {
        [$handler, $repo, $dispatcher] = $this->makeHandler();

        $command = new StartTrialCommand(
            TenantId::generate(),
            PlanId::generate(),
            14,
        );

        $handler->handle($command);

        $dispatched = $dispatcher->dispatched();
        $this->assertCount(1, $dispatched);
        $this->assertInstanceOf(TrialStarted::class, $dispatched[0]);
    }

    #[Test]
    public function it_drains_events_from_the_aggregate_after_dispatch(): void
    {
        [$handler, $repo] = $this->makeHandler();

        $id = $handler->handle(new StartTrialCommand(
            TenantId::generate(),
            PlanId::generate(),
            14,
        ));

        $sub = $repo->findById($id);
        $this->assertCount(0, $sub->pullEvents());
    }

    /** @return array{StartTrialHandler, InMemorySubscriptionRepository, InMemoryEventDispatcher, FrozenClock} */
    private function makeHandler(?\DateTimeImmutable $now = null): array
    {
        $repo = new InMemorySubscriptionRepository();
        $dispatcher = new InMemoryEventDispatcher();
        $clock = new FrozenClock($now ?? new \DateTimeImmutable('2025-01-01 10:00:00'));
        return [new StartTrialHandler($repo, $dispatcher, $clock), $repo, $dispatcher, $clock];
    }
}
