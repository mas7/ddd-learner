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
use Subscription\Domain\ValueObject\TenantId;
use Tests\TestCase;

class ShowSubscriptionEndpointTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_returns_200_with_the_subscription_view(): void
    {
        $user = $this->authenticate();

        $sub = $this->seedTrialing($user);

        $response = $this->getJson("/api/subscriptions/{$sub->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'id',
            'tenant_id',
            'plan_id',
            'status',
            'started_at',
            'trial_ends_at',
            'current_period_start',
            'current_period_end',
            'canceled_at',
        ]);
        $response->assertJson(['id' => (string) $sub->id]);
    }

    #[Test]
    public function it_returns_404_when_subscription_does_not_exist(): void
    {
        $this->authenticate();

        $randomId = SubscriptionId::generate();

        $response = $this->getJson("/api/subscriptions/{$randomId}");

        $response->assertStatus(404);
        $response->assertJsonStructure(['error']);
    }

    #[Test]
    public function it_returns_404_when_id_is_not_a_uuid(): void
    {
        $this->authenticate();

        $response = $this->getJson('/api/subscriptions/not-a-uuid');

        $response->assertStatus(404);
    }

    #[Test]
    public function it_returns_the_status_as_a_string(): void
    {
        $user = $this->authenticate();

        $sub = $this->seedTrialing($user);

        $response = $this->getJson("/api/subscriptions/{$sub->id}");

        $response->assertStatus(200);
        $response->assertJson(['status' => 'trialing']);
        $this->assertIsString($response->json('status'));
    }

    #[Test]
    public function it_returns_401_when_unauthenticated(): void
    {
        $response = $this->getJson('/api/subscriptions/' . SubscriptionId::generate());

        $response->assertStatus(401);
    }

    #[Test]
    public function it_returns_404_for_another_tenants_subscription(): void
    {
        $sub = $this->seedTrialing(User::factory()->create());

        $this->authenticate();
        $response = $this->getJson("/api/subscriptions/{$sub->id}");

        $response->assertStatus(404);
        $this->assertStringNotContainsString((string) $sub->tenantId, (string) $response->getContent());
    }

    #[Test]
    public function it_returns_403_when_the_user_has_no_tenant(): void
    {
        $sub = $this->seedTrialing(User::factory()->create());

        Sanctum::actingAs(User::factory()->create(['tenant_id' => null]), ['*']);

        $this->getJson("/api/subscriptions/{$sub->id}")->assertStatus(403);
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
