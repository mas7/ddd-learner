<?php

namespace Tests\Unit\BillingAndPayments\Domain\ValueObject;

use PHPUnit\Framework\TestCase;
use BillingAndPayments\Domain\ValueObject\TenantId;
use PHPUnit\Framework\Attributes\Test;

class TenantIdTest extends TestCase
{
    #[Test]
    public function it_can_be_generated(): void
    {
        $tenantId = TenantId::generate();
        $this->assertInstanceOf(TenantId::class, $tenantId);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string) $tenantId);
    }

    #[Test]
    public function it_can_be_constructed_from_a_valid_uuid_string(): void
    {
        $tenantId = TenantId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $this->assertInstanceOf(TenantId::class, $tenantId);
        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', (string) $tenantId);
    }

    #[Test]
    public function it_throws_when_uuid_is_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid tenant ID format, got: invalid-uuid');
        TenantId::fromString('invalid-uuid');
    }

    #[Test]
    public function it_considers_two_tenant_ids_equal_when_value_matches(): void
    {
        $tenantId1 = TenantId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $tenantId2 = TenantId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $this->assertTrue($tenantId1->equals($tenantId2));
    }

    #[Test]
    public function it_considers_two_tenant_ids_different_when_value_does_not_match(): void
    {
        $tenantId1 = TenantId::fromString('123e4567-e89b-12d3-a456-426614174000');
        $tenantId2 = TenantId::fromString('123e4567-e89b-12d3-a456-426614174001');
        $this->assertFalse($tenantId1->equals($tenantId2));
    }
}
