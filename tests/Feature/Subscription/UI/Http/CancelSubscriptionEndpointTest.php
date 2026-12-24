<?php

namespace Tests\Feature\Subscription\UI\Http;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Subscription\Domain\Aggregate\Subscription;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use Subscription\Domain\ValueObject\TenantId;
use Tests\TestCase;

class CancelSubscriptionEndpointTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_cancels_an_existing_subscription_and_returns_204(): void
    {
        $user = $this->authenticate();

        $sub = $this->seedTrialing($user);

        $response = $this->deleteJson("/api/subscriptions/{$sub->id}");

        $response->assertStatus(204);

        $reloaded = $this->app->make(SubscriptionRepository::class)->findById($sub->id);
        $this->assertNotNull($reloaded);
        $this->assertSame(SubscriptionStatus::Canceled, $reloaded->status());
    }

    #[Test]
    public function it_returns_404_when_subscription_does_not_exist(): void
    {
        $this->authenticate();

        $randomId = SubscriptionId::generate();

        $response = $this->deleteJson("/api/subscriptions/{$randomId}");

        $response->assertStatus(404);
        $response->assertJsonStructure(['error']);
    }

    #[Test]
    public function it_returns_404_when_id_is_not_a_uuid(): void
    {
        $this->authenticate();

        // Route-level whereUuid constraint catches this BEFORE the controller runs.
        $response = $this->deleteJson('/api/subscriptions/not-a-uuid');

        $response->assertStatus(404);
    }

    #[Test]
    public function it_returns_422_when_subscription_is_already_canceled(): void
    {
        $user = $this->authenticate();

        $sub = $this->seedTrialing($user);

        // First cancel succeeds
        $this->deleteJson("/api/subscriptions/{$sub->id}")->assertStatus(204);

        // Second cancel hits the state-machine rule → 422
        $response = $this->deleteJson("/api/subscriptions/{$sub->id}");

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    #[Test]
    public function it_persists_the_cancellation_to_the_database(): void
    {
        $user = $this->authenticate();

        $sub = $this->seedTrialing($user);

        $this->deleteJson("/api/subscriptions/{$sub->id}")->assertStatus(204);

        $this->assertDatabaseHas('subscriptions', [
            'id'     => (string) $sub->id,
            'status' => 'canceled',
        ]);
    }

    #[Test]
    public function it_returns_401_when_unauthenticated(): void
    {
        $response = $this->deleteJson('/api/subscriptions/' . SubscriptionId::generate());

        $response->assertStatus(401);
    }

    #[Test]
    public function it_returns_404_for_another_tenants_subscription(): void
    {
        $sub = $this->seedTrialing(User::factory()->create());

        $this->authenticate();
        $response = $this->deleteJson("/api/subscriptions/{$sub->id}");

        $response->assertStatus(404);
        $this->assertDatabaseHas('subscriptions', ['id' => (string) $sub->id, 'status' => 'trialing']);
    }

    #[Test]
    public function it_returns_403_when_the_user_has_no_tenant(): void
    {
        $sub = $this->seedTrialing(User::factory()->create());

        Sanctum::actingAs(User::factory()->create(['tenant_id' => null]), ['*']);

        $this->deleteJson("/api/subscriptions/{$sub->id}")->assertStatus(403);
    }

    private function authenticate(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    private function seedTrialing(User $owner): Subscription
    {
        $repo = $this->app->make(SubscriptionRepository::class);
        $sub = Subscription::startWithTrial(
            TenantId::fromString($owner->tenant_id),
            PlanId::generate(),
            new \DateTimeImmutable('2025-01-01 10:00:00'),
            14,
        );
        $repo->save($sub);

        return $sub;
    }
}
