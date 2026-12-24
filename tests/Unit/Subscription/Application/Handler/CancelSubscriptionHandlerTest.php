<?php

namespace Tests\Unit\Subscription\Application\Handler;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Subscription\Application\Command\CancelSubscriptionCommand;
use Subscription\Application\Handler\CancelSubscriptionHandler;
use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\Event\SubscriptionCanceled;
use Subscription\Domain\Exception\SubscriptionNotFoundException;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use Subscription\Domain\ValueObject\TenantId;
use Subscription\Infrastructure\Clock\FrozenClock;
use Subscription\Infrastructure\Repository\InMemorySubscriptionRepository;
use Subscription\Infrastructure\Event\InMemoryEventDispatcher;

class CancelSubscriptionHandlerTest extends TestCase
{
    #[Test]
    public function it_cancels_an_existing_subscription(): void
    {
        [$handler, $repo] = $this->makeHandler();

        $now = new \DateTimeImmutable('2025-01-01');
        $sub = $this->seedTrialing($repo, $now);

        $handler->handle(new CancelSubscriptionCommand($sub->id, $sub->tenantId));

        $retrieved = $repo->findById($sub->id);

        $this->assertNotNull($retrieved);
        $this->assertSame(SubscriptionStatus::Canceled, $retrieved->status());
    }

    #[Test]
    public function it_throws_SubscriptionNotFoundException_when_subscription_does_not_exist(): void
    {
        [$handler] = $this->makeHandler();

        $this->expectException(SubscriptionNotFoundException::class);

        $handler->handle(
            new CancelSubscriptionCommand(SubscriptionId::generate(), TenantId::generate()),
        );
    }

    #[Test]
    public function it_throws_DomainException_when_canceling_an_already_canceled_subscription(): void
    {
        [$handler, $repo] = $this->makeHandler();

        $now = new \DateTimeImmutable('2025-01-01');
        $subscriptionId = SubscriptionId::generate();

        $canceled = Subscription::reconstitute(
            $subscriptionId,
            TenantId::generate(),
            PlanId::generate(),
            SubscriptionStatus::Canceled,
            $now,
            $now->modify('+14 days'),
            $now,
            $now->modify('+14 days'),
            $now
        );

        $repo->save($canceled);

        $this->expectException(\DomainException::class);

        $handler->handle(new CancelSubscriptionCommand($subscriptionId, $canceled->tenantId));
    }

    #[Test]
    public function it_persists_the_cancellation_at_the_clocks_current_time(): void
    {
        $cancelTime = new \DateTimeImmutable('2025-06-15 12:00:00');
        [$handler, $repo] = $this->makeHandler($cancelTime);

        $seedTime = new \DateTimeImmutable('2025-01-01');
        $sub = $this->seedTrialing($repo, $seedTime);

        $handler->handle(new CancelSubscriptionCommand($sub->id, $sub->tenantId));

        $retrieved = $repo->findById($sub->id);
        $this->assertNotNull($retrieved);
        $this->assertEquals($cancelTime, $retrieved->canceledAt());
    }

    #[Test]
    public function it_dispatches_a_subscription_canceled_event_after_save(): void
    {
        [$handler, $repo, $dispatcher] = $this->makeHandler();

        $now = new \DateTimeImmutable('2025-01-01');
        $sub = $this->seedTrialing($repo, $now);

        $handler->handle(new CancelSubscriptionCommand($sub->id, $sub->tenantId));

        $dispatched = $dispatcher->dispatched();
        $this->assertCount(1, $dispatched);
        $this->assertInstanceOf(SubscriptionCanceled::class, $dispatched[0]);
    }

    #[Test]
    public function it_does_not_dispatch_events_when_subscription_is_not_found(): void
    {
        [$handler, $repo, $dispatcher] = $this->makeHandler();

        try {
            $handler->handle(
                new CancelSubscriptionCommand(SubscriptionId::generate(), TenantId::generate()),
            );
            $this->fail('expected SubscriptionNotFoundException');
        } catch (SubscriptionNotFoundException) {
            // expected
        }

        $this->assertCount(0, $dispatcher->dispatched());
    }

    #[Test]
    public function it_treats_another_tenants_subscription_as_not_found(): void
    {
        [$handler, $repo, $dispatcher] = $this->makeHandler();
        $sub = $this->seedTrialing($repo, new \DateTimeImmutable('2025-01-01'));

        try {
            $handler->handle(new CancelSubscriptionCommand($sub->id, TenantId::generate()));
            $this->fail('expected SubscriptionNotFoundException');
        } catch (SubscriptionNotFoundException) {
            // expected
        }

        $this->assertSame(SubscriptionStatus::Trialing, $repo->findById($sub->id)?->status());
        $this->assertCount(0, $dispatcher->dispatched());
    }

    /** @return array{CancelSubscriptionHandler, InMemorySubscriptionRepository, InMemoryEventDispatcher, FrozenClock} */
    private function makeHandler(?\DateTimeImmutable $now = null): array
    {
        $repo = new InMemorySubscriptionRepository();
        $dispatcher = new InMemoryEventDispatcher();
        $clock = new FrozenClock($now ?? new \DateTimeImmutable('2025-01-01 10:00:00'));
        return [new CancelSubscriptionHandler($repo, $dispatcher, $clock), $repo, $dispatcher, $clock];
    }

    private function seedTrialing(InMemorySubscriptionRepository $repo, \DateTimeImmutable $now): Subscription
    {
        $sub = Subscription::startWithTrial(
            TenantId::generate(),
            PlanId::generate(),
            $now,
            14,
        );
        $repo->save($sub);

        $sub->pullEvents();

        return $sub;
    }
}
