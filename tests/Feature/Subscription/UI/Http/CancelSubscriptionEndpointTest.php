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
        $this->authenticate();

        $sub = $this->seedTrialing();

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
        $this->authenticate();

        $sub = $this->seedTrialing();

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
        $this->authenticate();

        $sub = $this->seedTrialing();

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

    private function authenticate(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    private function seedTrialing(): Subscription
    {
        $repo = $this->app->make(SubscriptionRepository::class);
        $sub = Subscription::startWithTrial(
            TenantId::generate(),
            PlanId::generate(),
            new \DateTimeImmutable('2025-01-01 10:00:00'),
            14,
        );
        $repo->save($sub);

        return $sub;
    }
}
