<?php

namespace Subscription\Infrastructure\Repository;

use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use Subscription\Domain\ValueObject\TenantId;
use Subscription\Infrastructure\Persistence\Eloquent\SubscriptionEloquentModel;

final class EloquentSubscriptionRepository implements SubscriptionRepository
{
    public function save(Subscription $subscription): void
    {
        SubscriptionEloquentModel::updateOrCreate(
            ['id' => (string) $subscription->id],
            [
                'tenant_id'            => (string) $subscription->tenantId,
                'plan_id'              => (string) $subscription->planId(),
                'status'               => $subscription->status()->value,
                'started_at'           => $subscription->startedAt(),
                'trial_ends_at'        => $subscription->trialEndsAt(),
                'current_period_start' => $subscription->currentPeriodStart(),
                'current_period_end'   => $subscription->currentPeriodEnd(),
                'canceled_at'          => $subscription->canceledAt(),
            ],
        );
    }

    public function findById(SubscriptionId $id): ?Subscription
    {
        $model = SubscriptionEloquentModel::find((string) $id);

        if ($model === null) {
            return null;
        }

        return $this->hydrateAggregate($model);
    }

    private function hydrateAggregate(SubscriptionEloquentModel $model): Subscription
    {
        return Subscription::reconstitute(
            SubscriptionId::fromString($model->id),
            TenantId::fromString($model->tenant_id),
            PlanId::fromString($model->plan_id),
            SubscriptionStatus::from($model->status),
            $model->started_at,
            $model->trial_ends_at,
            $model->current_period_start,
            $model->current_period_end,
            $model->canceled_at,
        );
    }
}
