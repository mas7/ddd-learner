<?php

use Illuminate\Support\Facades\Route;
use Subscription\UI\Http\Controller\SubscriptionController;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/subscriptions', [SubscriptionController::class, 'start']);
    Route::delete('/subscriptions/{id}', [SubscriptionController::class, 'cancel'])->whereUuid('id');
    Route::get('/subscriptions/{id}', [SubscriptionController::class, 'show'])->whereUuid('id');
});
