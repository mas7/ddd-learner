<?php

namespace BillingAndPayments\Domain\Aggregate;

use BillingAndPayments\Domain\Event\DomainEvent;
use BillingAndPayments\Domain\Event\InvoiceIssued;
use BillingAndPayments\Domain\Event\InvoiceRefunded;
use BillingAndPayments\Domain\Event\PaymentFailed;
use BillingAndPayments\Domain\Event\PaymentSucceeded;
use BillingAndPayments\Domain\ValueObject\InvoiceId;
use BillingAndPayments\Domain\ValueObject\InvoiceStatus;
use BillingAndPayments\Domain\ValueObject\InvoiceLine;
use BillingAndPayments\Domain\ValueObject\Money;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use BillingAndPayments\Domain\ValueObject\TenantId;

class Invoice
{
    public readonly InvoiceId $id;
    public readonly TenantId $tenantId;
    public readonly SubscriptionId $subscriptionId;
    private InvoiceStatus $status;
    /** @var InvoiceLine[] */
    private array $lines;
    private \DateTimeImmutable $issuedAt;
    private \DateTimeImmutable $dueAt;
    private ?\DateTimeImmutable $paidAt;
    private ?\DateTimeImmutable $failedAt;
    private ?\DateTimeImmutable $refundedAt;
    /** @var DomainEvent[] */
    private array $recordedEvents = [];

    private function __construct(
        InvoiceId $id,
        TenantId $tenantId,
        SubscriptionId $subscriptionId,
        InvoiceStatus $status,
        array $lines,
        \DateTimeImmutable $issuedAt,
        \DateTimeImmutable $dueAt,
        ?\DateTimeImmutable $paidAt,
        ?\DateTimeImmutable $failedAt,
        ?\DateTimeImmutable $refundedAt,
    ) {
        $this->id = $id;
        $this->tenantId = $tenantId;
        $this->subscriptionId = $subscriptionId;
        $this->status = $status;
        $this->lines = $lines;
        $this->issuedAt = $issuedAt;
        $this->dueAt = $dueAt;
        $this->paidAt = $paidAt;
        $this->failedAt = $failedAt;
        $this->refundedAt = $refundedAt;
    }

    public static function issue(
        TenantId $tenantId,
        SubscriptionId $subscriptionId,
        array $lines,
        \DateTimeImmutable $issuedAt,
        \DateTimeImmutable $dueAt,
    ): self {
        if ($lines === []) {
            throw new \InvalidArgumentException('Invoice must have at least one line.');
        }

        foreach ($lines as $line) {
            if (!$line instanceof InvoiceLine) {
                throw new \InvalidArgumentException('Every invoice line must be an instance of InvoiceLine.');
            }
        }

        $currency = $lines[0]->amount->currency;
        foreach ($lines as $line) {
            if ($line->amount->currency !== $currency) {
                throw new \InvalidArgumentException(
                    "All invoice lines must share the same currency, expected {$currency}, got {$line->amount->currency}."
                );
            }
        }

        if ($dueAt < $issuedAt) {
            throw new \InvalidArgumentException('Invoice due date must not be before the issued date.');
        }

        $invoice = new self(
            InvoiceId::generate(),
            $tenantId,
            $subscriptionId,
            InvoiceStatus::Pending,
            $lines,
            $issuedAt,
            $dueAt,
            null,
            null,
            null
        );

        $invoice->recordEvent(new InvoiceIssued(
            $invoice->id,
            $tenantId,
            $subscriptionId,
            $invoice->total(),
            $issuedAt,
            $dueAt,
            $issuedAt,
        ));

        return $invoice;
    }

    public static function reconstitute(
        InvoiceId $id,
        TenantId $tenantId,
        SubscriptionId $subscriptionId,
        InvoiceStatus $status,
        array $lines,
        \DateTimeImmutable $issuedAt,
        \DateTimeImmutable $dueAt,
        ?\DateTimeImmutable $paidAt,
        ?\DateTimeImmutable $failedAt,
        ?\DateTimeImmutable $refundedAt,
    ): self {
        return new self($id, $tenantId, $subscriptionId, $status, $lines, $issuedAt, $dueAt, $paidAt, $failedAt, $refundedAt);
    }

    public function status(): InvoiceStatus
    {
        return $this->status;
    }

    /** @return InvoiceLine[] */
    public function lines(): array
    {
        return $this->lines;
    }

    public function issuedAt(): \DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function dueAt(): \DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function paidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function failedAt(): ?\DateTimeImmutable
    {
        return $this->failedAt;
    }

    public function refundedAt(): ?\DateTimeImmutable
    {
        return $this->refundedAt;
    }

    public function currency(): string
    {
        return $this->lines[0]->amount->currency;
    }

    public function total(): Money
    {
        $first = $this->lines[0]->amount;
        $sum = new Money(0, $first->currency);
        foreach ($this->lines as $line) {
            $sum = $sum->add($line->amount);
        }

        return $sum;
    }

    public function equals(Invoice $other): bool
    {
        return $this->id->equals($other->id);
    }

    public function pay(\DateTimeImmutable $now): void
    {
        $this->status->assertCanTransitionTo(InvoiceStatus::Paid);
        $this->status = InvoiceStatus::Paid;
        $this->paidAt = $now;
        $this->recordEvent(new PaymentSucceeded(
            $this->id,
            $this->total(),
            $now,
            $now,
        ));
    }

    public function fail(\DateTimeImmutable $now): void
    {
        $this->status->assertCanTransitionTo(InvoiceStatus::Failed);
        $this->status = InvoiceStatus::Failed;
        $this->failedAt = $now;
        $this->recordEvent(new PaymentFailed(
            $this->id,
            $this->total(),
            $now,
            $now,
        ));
    }

    public function refund(\DateTimeImmutable $now): void
    {
        $this->status->assertCanTransitionTo(InvoiceStatus::Refunded);
        $this->status = InvoiceStatus::Refunded;
        $this->refundedAt = $now;
        $this->recordEvent(new InvoiceRefunded(
            $this->id,
            $this->total(),
            $now,
            $now,
        ));
    }

    public function pullEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }

    private function recordEvent(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }
}
