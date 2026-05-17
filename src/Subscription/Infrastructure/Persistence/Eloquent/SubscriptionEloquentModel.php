<?php

namespace Subscription\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class SubscriptionEloquentModel extends Model
{
    protected $table = 'subscriptions';

    protected $primaryKey = 'id';

    public $incrementing = false;     // we use UUIDs, not auto-increment                            

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'tenant_id',
        'plan_id',
        'status',
        'started_at',
        'trial_ends_at',
        'current_period_start',
        'current_period_end',
        'canceled_at',
    ];

    protected $casts = [
        'started_at'           => 'immutable_datetime',
        'trial_ends_at'        => 'immutable_datetime',
        'current_period_start' => 'immutable_datetime',
        'current_period_end'   => 'immutable_datetime',
        'canceled_at'          => 'immutable_datetime',
    ];
}
