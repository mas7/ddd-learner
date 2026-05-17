<?php

namespace Tests\Unit\BillingAndPayments\Application\Handler;

use BillingAndPayments\Application\Command\IssueInvoiceCommand;
use BillingAndPayments\Application\Handler\IssueInvoiceHandler;
use BillingAndPayments\Domain\Event\InvoiceIssued;
use BillingAndPayments\Domain\ValueObject\InvoiceLine;
use BillingAndPayments\Domain\ValueObject\Money;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use BillingAndPayments\Domain\ValueObject\TenantId;
use BillingAndPayments\Infrastructure\Event\InMemoryEventDispatcher;
use BillingAndPayments\Infrastructure\Repository\InMemoryInvoiceRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class IssueInvoiceHandlerTest extends TestCase
{
    #[Test]
    public function it_creates_an_invoice_and_saves_it_to_the_repository(): void
    {
        [$handler, $repo] = $this->makeHandler();

        $id = $handler->handle($this->makeCommand());

        $this->assertNotNull($repo->findById($id));
    }

    #[Test]
    public function it_returns_the_id_of_the_created_invoice(): void
    {
        [$handler, $repo] = $this->makeHandler();

        $id = $handler->handle($this->makeCommand());

        $invoice = $repo->findById($id);
        $this->assertNotNull($invoice);
        $this->assertTrue($id->equals($invoice->id));
    }

    #[Test]
    public function it_uses_the_command_data_when_creating_the_invoice(): void
    {
        [$handler, $repo] = $this->makeHandler();

        $tenantId = TenantId::generate();
        $subscriptionId = SubscriptionId::generate();
        $lines = $this->someLines();
        $issuedAt = new \DateTimeImmutable('2026-05-01');
        $dueAt = new \DateTimeImmutable('2026-05-31');

        $command = new IssueInvoiceCommand(
            $tenantId,
            $subscriptionId,
            $lines,
            $issuedAt,
            $dueAt,
        );

        $id = $handler->handle($command);

        $invoice = $repo->findById($id);
        $this->assertNotNull($invoice);
        $this->assertTrue($tenantId->equals($invoice->tenantId));
        $this->assertTrue($subscriptionId->equals($invoice->subscriptionId));
        $this->assertCount(1, $invoice->lines());
        $this->assertSame('Pro plan', $invoice->lines()[0]->description);
        $this->assertSame(2900, $invoice->lines()[0]->amount->amount);
        $this->assertEquals($issuedAt, $invoice->issuedAt());
        $this->assertEquals($dueAt, $invoice->dueAt());
    }

    #[Test]
    public function it_dispatches_an_invoice_issued_event_after_save(): void
    {
        [$handler, , $dispatcher] = $this->makeHandler();

        $handler->handle($this->makeCommand());

        $dispatched = $dispatcher->dispatched();
        $this->assertCount(1, $dispatched);
        $this->assertInstanceOf(InvoiceIssued::class, $dispatched[0]);
    }

    #[Test]
    public function it_propagates_validation_errors_from_the_aggregate(): void
    {
        [$handler] = $this->makeHandler();

        $command = new IssueInvoiceCommand(
            TenantId::generate(),
            SubscriptionId::generate(),
            [],
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
        );

        $this->expectException(\InvalidArgumentException::class);
        $handler->handle($command);
    }

    /** @return array{IssueInvoiceHandler, InMemoryInvoiceRepository, InMemoryEventDispatcher} */
    private function makeHandler(): array
    {
        $repo = new InMemoryInvoiceRepository();
        $dispatcher = new InMemoryEventDispatcher();

        return [new IssueInvoiceHandler($repo, $dispatcher), $repo, $dispatcher];
    }

    private function makeCommand(): IssueInvoiceCommand
    {
        return new IssueInvoiceCommand(
            TenantId::generate(),
            SubscriptionId::generate(),
            $this->someLines(),
            new \DateTimeImmutable('2026-05-01'),
            new \DateTimeImmutable('2026-05-31'),
        );
    }

    /** @return InvoiceLine[] */
    private function someLines(): array
    {
        return [new InvoiceLine('Pro plan', new Money(2900, 'USD'))];
    }
}
