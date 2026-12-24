<?php

namespace Tests\Feature\Subscription\UI\Http;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Subscription\Domain\Repository\SubscriptionRepository;
use Subscription\Domain\ValueObject\PlanId;
use Subscription\Domain\ValueObject\SubscriptionId;
use Subscription\Domain\ValueObject\SubscriptionStatus;
use Subscription\Domain\ValueObject\TenantId;
use Tests\TestCase;

class StartTrialEndpointTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_a_subscription_via_http_and_returns_201(): void
    {
        $this->authenticate();

        $payload = [
            'plan_id'    => (string) PlanId::generate(),
            'trial_days' => 14,
        ];

        $response = $this->postJson('/api/subscriptions', $payload);

        $response->assertStatus(201);
        $response->assertJsonStructure(['subscription_id']);

        $id = $response->json('subscription_id');
        $this->assertNotEmpty($id);

        // Verify it actually got persisted                                                          
        $repo = $this->app->make(SubscriptionRepository::class);
        $sub = $repo->findById(SubscriptionId::fromString($id));
        $this->assertNotNull($sub);
        $this->assertSame(SubscriptionStatus::Trialing, $sub->status());

        $this->assertDatabaseCount('subscriptions', 1);
    }

    #[Test]
    public function it_uses_the_users_tenant_and_ignores_one_in_the_request(): void
    {
        $user = $this->authenticate();
        $otherTenant = (string) TenantId::generate();

        $this->postJson('/api/subscriptions', [
            'tenant_id'  => $otherTenant,
            'plan_id'    => (string) PlanId::generate(),
            'trial_days' => 14,
        ])->assertStatus(201);

        $this->assertDatabaseHas('subscriptions', ['tenant_id' => $user->tenant_id]);
        $this->assertDatabaseMissing('subscriptions', ['tenant_id' => $otherTenant]);
    }

    #[Test]
    public function it_returns_403_when_the_user_has_no_tenant(): void
    {
        Sanctum::actingAs(User::factory()->create(['tenant_id' => null]), ['*']);

        $this->postJson('/api/subscriptions', [
            'plan_id'    => (string) PlanId::generate(),
            'trial_days' => 14,
        ])->assertStatus(403);

        $this->assertDatabaseCount('subscriptions', 0);
    }

    #[Test]
    public function it_returns_422_when_trial_days_is_zero(): void
    {
        $this->authenticate();

        $response = $this->postJson('/api/subscriptions', [
            'plan_id'    => (string) PlanId::generate(),
            'trial_days' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['trial_days']);
    }

    #[Test]
    public function it_returns_422_when_uuid_is_malformed(): void
    {
        $this->authenticate();

        $response = $this->postJson('/api/subscriptions', [
            'plan_id'    => 'not-a-uuid',
            'trial_days' => 14,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['plan_id']);
    }

    #[Test]
    public function it_returns_json_content_type(): void
    {
        $this->authenticate();

        $response = $this->postJson('/api/subscriptions', [
            'plan_id'    => (string) PlanId::generate(),
            'trial_days' => 14,
        ]);

        $response->assertHeader('content-type', 'application/json');
    }

    #[Test]
    public function it_returns_401_when_unauthenticated(): void
    {
        $response = $this->postJson('/api/subscriptions', [
            'plan_id'    => (string) PlanId::generate(),
            'trial_days' => 14,
        ]);

        $response->assertStatus(401);
    }

    private function authenticate(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);
        return $user;
    }
}
