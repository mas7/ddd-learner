<?php

namespace BillingAndPayments\Infrastructure\Repository;

use BillingAndPayments\Domain\Aggregate\Invoice;
use BillingAndPayments\Domain\Repository\InvoiceRepository;
use BillingAndPayments\Domain\ValueObject\InvoiceId;
use BillingAndPayments\Domain\ValueObject\InvoiceLine;
use BillingAndPayments\Domain\ValueObject\InvoiceStatus;
use BillingAndPayments\Domain\ValueObject\Money;
use BillingAndPayments\Domain\ValueObject\SubscriptionId;
use BillingAndPayments\Domain\ValueObject\TenantId;
use BillingAndPayments\Infrastructure\Persistence\Eloquent\InvoiceEloquentModel;

final class EloquentInvoiceRepository implements InvoiceRepository
{
    public function save(Invoice $invoice): void
    {
        InvoiceEloquentModel::updateOrCreate(
            ['id' => (string) $invoice->id],
            [
                'tenant_id'       => (string) $invoice->tenantId,
                'subscription_id' => (string) $invoice->subscriptionId,
                'status'          => $invoice->status()->value,
                'lines'           => array_map(
                    fn (InvoiceLine $line) => [
                        'description' => $line->description,
                        'amount'      => $line->amount->amount,
                        'currency'    => $line->amount->currency,
                    ],
                    $invoice->lines(),
                ),
                'issued_at'   => $invoice->issuedAt(),
                'due_at'      => $invoice->dueAt(),
                'paid_at'     => $invoice->paidAt(),
                'failed_at'   => $invoice->failedAt(),
                'refunded_at' => $invoice->refundedAt(),
            ],
        );
    }

    public function findById(InvoiceId $id): ?Invoice
    {
        $model = InvoiceEloquentModel::find((string) $id);

        if ($model === null) {
            return null;
        }

        return $this->hydrateAggregate($model);
    }

    private function hydrateAggregate(InvoiceEloquentModel $model): Invoice
    {
        $lines = array_map(
            fn (array $data) => new InvoiceLine(
                $data['description'],
                new Money($data['amount'], $data['currency']),
            ),
            $model->lines,
        );

        return Invoice::reconstitute(
            InvoiceId::fromString($model->id),
            TenantId::fromString($model->tenant_id),
            SubscriptionId::fromString($model->subscription_id),
            InvoiceStatus::from($model->status),
            $lines,
            $model->issued_at,
            $model->due_at,
            $model->paid_at,
            $model->failed_at,
            $model->refunded_at,
        );
    }
}
