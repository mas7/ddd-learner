<?php

namespace Tests\Feature\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Subscription\Application\Command\StartTrialCommand;
use Subscription\Application\Handler\StartTrialHandler;
use Subscription\Domain\Event\TrialEnded;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId as SubSubscriptionId;
use Subscription\Domain\ValueObject\TenantId as SubTenantId;
use Tests\TestCase;

class SubscriptionToBillingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function billing_creates_an_invoice_when_subscription_trial_ends(): void
    {
        $startHandler = $this->app->make(StartTrialHandler::class);
        $tenantId = SubTenantId::generate();
        $subscriptionId = $startHandler->handle(
            new StartTrialCommand($tenantId, PlanId::generate(), 14),
        );

        $this->assertDatabaseCount('invoices', 0);

        $now = new \DateTimeImmutable('2026-05-15');
        event(new TrialEnded(
            SubSubscriptionId::fromString((string) $subscriptionId),
            $tenantId,
            $now,
            $now->modify('+30 days'),
            $now,
        ));

        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseHas('invoices', [
            'tenant_id'       => (string) $tenantId,
            'subscription_id' => (string) $subscriptionId,
            'status'          => 'pending',
        ]);
    }

    #[Test]
    public function billing_creates_no_invoice_when_no_trial_ended_event(): void
    {
        $startHandler = $this->app->make(StartTrialHandler::class);
        $startHandler->handle(
            new StartTrialCommand(SubTenantId::generate(), PlanId::generate(), 14),
        );

        $this->assertDatabaseCount('invoices', 0);
    }
}
