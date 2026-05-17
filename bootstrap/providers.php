<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    Subscription\Infrastructure\Laravel\SubscriptionServiceProvider::class,
    BillingAndPayments\Infrastructure\Laravel\BillingAndPaymentsServiceProvider::class,
];
