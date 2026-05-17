<?php

namespace BillingAndPayments\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class InvoiceEloquentModel extends Model
{
    protected $table = 'invoices';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'tenant_id',
        'subscription_id',
        'status',
        'lines',
        'issued_at',
        'due_at',
        'paid_at',
        'failed_at',
        'refunded_at',
    ];

    protected $casts = [
        'lines'       => 'array',
        'issued_at'   => 'immutable_datetime',
        'due_at'      => 'immutable_datetime',
        'paid_at'     => 'immutable_datetime',
        'failed_at'   => 'immutable_datetime',
        'refunded_at' => 'immutable_datetime',
    ];
}
