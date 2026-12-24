<?php

namespace Tests\Unit\Subscription\Application\Handler;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Subscription\Application\Handler\FindSubscriptionByIdHandler;
use Subscription\Application\Query\FindSubscriptionByIdQuery;
use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\TenantId;
use Subscription\Infrastructure\Repository\InMemorySubscriptionRepository;

class FindSubscriptionByIdHandlerTest extends TestCase
{
    #[Test]
    public function it_returns_null_when_subscription_is_not_found(): void
    {
        $handler = new FindSubscriptionByIdHandler(new InMemorySubscriptionRepository());

        $view = $handler->handle(
            new FindSubscriptionByIdQuery(SubscriptionId::generate(), TenantId::generate())
        );

        $this->assertNull($view);
    }

    #[Test]
    public function it_returns_a_view_when_subscription_exists(): void
    {
        $repo = new InMemorySubscriptionRepository();
        $handler = new FindSubscriptionByIdHandler($repo);

        $sub = Subscription::startWithTrial(
            TenantId::generate(),
            PlanId::generate(),
            new \DateTimeImmutable('2025-01-01 10:00:00'),
            14,
        );
        $repo->save($sub);

        $view = $handler->handle(new FindSubscriptionByIdQuery($sub->id, $sub->tenantId));

        $this->assertNotNull($view);
        $this->assertSame((string) $sub->id, $view->id);
        $this->assertNull($handler->handle(new FindSubscriptionByIdQuery($sub->id, TenantId::generate())));
    }
}
