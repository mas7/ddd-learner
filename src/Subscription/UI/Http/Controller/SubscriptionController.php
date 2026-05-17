<?php

namespace Subscription\UI\Http\Controller;

use Illuminate\Http\JsonResponse;
use Subscription\Application\Command\StartTrialCommand;
use Subscription\Application\Handler\StartTrialHandler;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\TenantId;
use Subscription\UI\Http\Request\StartTrialRequest;
use Subscription\Application\Command\CancelSubscriptionCommand;
use Subscription\Application\Handler\CancelSubscriptionHandler;
use Subscription\Application\Handler\FindSubscriptionByIdHandler;
use Subscription\Application\Query\FindSubscriptionByIdQuery;
use Subscription\Domain\Exception\SubscriptionNotFoundException;
use Subscription\Domain\ValueObject\SubscriptionId;

class SubscriptionController
{
    public function start(
        StartTrialRequest $request,
        StartTrialHandler $handler,
    ): JsonResponse {
        try {
            $id = $handler->handle(
                new StartTrialCommand(
                    TenantId::fromString($request->validated('tenant_id')),
                    PlanId::fromString($request->validated('plan_id')),
                    (int) $request->validated('trial_days'),
                )
            );

            return response()->json([
                'subscription_id' => (string) $id,
            ], 201);
        } catch (\InvalidArgumentException | \DomainException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    public function cancel(
        string $id,
        CancelSubscriptionHandler $handler,
    ): JsonResponse {
        try {
            $handler->handle(
                new CancelSubscriptionCommand(SubscriptionId::fromString($id)),
            );

            return response()->json(null, 204);
        } catch (SubscriptionNotFoundException $e) {
            return response()->json(['error' => $e->getMessage()], 404);
        } catch (\InvalidArgumentException | \DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function show(
        string $id,
        FindSubscriptionByIdHandler $handler,
    ): JsonResponse {
        try {
            $view = $handler->handle(
                new FindSubscriptionByIdQuery(SubscriptionId::fromString($id)),
            );

            if ($view === null) {
                return response()->json(['error' => "Subscription {$id} not found."], 404);
            }

            return response()->json($view->toArray(), 200);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}
