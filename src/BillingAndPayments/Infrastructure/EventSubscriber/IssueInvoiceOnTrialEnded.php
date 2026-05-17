<?php

namespace BillingAndPayments\Infrastructure\EventSubscriber;

use BillingAndPayments\Application\Command\IssueInvoiceCommand;
use BillingAndPayments\Application\Handler\IssueInvoiceHandler;
use BillingAndPayments\Domain\ValueObject\InvoiceLine;
use BillingAndPayments\Domain\ValueObject\Money;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use BillingAndPayments\Domain\ValueObject\TenantId;
use Subscription\Domain\Event\TrialEnded;

final class IssueInvoiceOnTrialEnded
{
    public function __construct(
        private IssueInvoiceHandler $handler,
    ) {}

    public function handle(TrialEnded $event): void
    {
        $tenantId = TenantId::fromString((string) $event->tenantId);
        $subscriptionId = SubscriptionId::fromString((string) $event->subscriptionId);

        $command = new IssueInvoiceCommand(
            $tenantId,
            $subscriptionId,
            [new InvoiceLine('Subscription billing', new Money(2900, 'USD'))],
            $event->occurredAt,
            $event->occurredAt->modify('+30 days'),
        );

        $this->handler->handle($command);
    }
}
