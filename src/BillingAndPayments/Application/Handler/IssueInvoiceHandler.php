<?php

namespace BillingAndPayments\Application\Handler;

use BillingAndPayments\Application\Command\IssueInvoiceCommand;
use BillingAndPayments\Domain\Aggregate\Invoice;
use BillingAndPayments\Domain\Event\EventDispatcher;
use BillingAndPayments\Domain\Repository\InvoiceRepository;
use BillingAndPayments\Domain\ValueObject\InvoiceId;

final class IssueInvoiceHandler
{
    public function __construct(
        private InvoiceRepository $repository,
        private EventDispatcher $dispatcher,
    ) {}

    public function handle(IssueInvoiceCommand $command): InvoiceId
    {
        $invoice = Invoice::issue(
            $command->tenantId,
            $command->subscriptionId,
            $command->lines,
            $command->issuedAt,
            $command->dueAt,
        );

        $this->repository->save($invoice);

        foreach ($invoice->pullEvents() as $event) {
            $this->dispatcher->dispatch($event);
        }

        return $invoice->id;
    }
}
