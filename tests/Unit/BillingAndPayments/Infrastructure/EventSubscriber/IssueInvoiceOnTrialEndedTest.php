<?php

namespace Tests\Unit\BillingAndPayments\Infrastructure\EventSubscriber;

use BillingAndPayments\Application\Handler\IssueInvoiceHandler;
use BillingAndPayments\Domain\Event\InvoiceIssued;
use BillingAndPayments\Infrastructure\Event\InMemoryEventDispatcher;
use BillingAndPayments\Infrastructure\EventSubscriber\IssueInvoiceOnTrialEnded;
use BillingAndPayments\Infrastructure\Repository\InMemoryInvoiceRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Subscription\Domain\Event\TrialEnded;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\TenantId;

class IssueInvoiceOnTrialEndedTest extends TestCase
{
    #[Test]
    public function it_creates_an_invoice_when_handling_trial_ended(): void
    {
        $repo = new InMemoryInvoiceRepository();
        $dispatcher = new InMemoryEventDispatcher();
        $handler = new IssueInvoiceHandler($repo, $dispatcher);
        $subscriber = new IssueInvoiceOnTrialEnded($handler);

        $now = new \DateTimeImmutable('2026-05-01');

        $event = new TrialEnded(
            SubscriptionId::generate(),
            TenantId::generate(),
            $now,
            $now->modify('+30 days'),
            $now,
        );

        $subscriber->handle($event);

        $dispatched = $dispatcher->dispatched();
        $this->assertCount(1, $dispatched);
        $this->assertInstanceOf(InvoiceIssued::class, $dispatched[0]);
    }

    #[Test]
    public function it_translates_subscription_ids_to_billing_ids(): void
    {
        $repo = new InMemoryInvoiceRepository();
        $dispatcher = new InMemoryEventDispatcher();
        $handler = new IssueInvoiceHandler($repo, $dispatcher);
        $subscriber = new IssueInvoiceOnTrialEnded($handler);

        $subscriptionTenantId = TenantId::generate();
        $subscriptionSubId = SubscriptionId::generate();
        $now = new \DateTimeImmutable('2026-05-01');

        $event = new TrialEnded($subscriptionSubId, $subscriptionTenantId, $now, $now->modify('+30 days'), $now);

        $subscriber->handle($event);

        /** @var InvoiceIssued $issued */
        $issued = $dispatcher->dispatched()[0];

        $this->assertSame((string) $subscriptionTenantId, (string) $issued->tenantId);
        $this->assertSame((string) $subscriptionSubId, (string) $issued->subscriptionId);
    }
}
