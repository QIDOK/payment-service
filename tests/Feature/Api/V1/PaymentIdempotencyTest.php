<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_idempotency_key_returns_same_payment(): void
    {
        $payload = [
            'provider' => 'yookassa',
            'amount' => 15000,
        ];

        $first = $this->postJson('/api/v1/payments', $payload, ['Idempotency-Key' => 'order-1001'])->assertCreated();
        $second = $this->postJson('/api/v1/payments', $payload, ['Idempotency-Key' => 'order-1001'])->assertCreated();

        $this->assertSame(
            $first->json('data.id'),
            $second->json('data.id'),
        );
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_different_keys_create_different_payments(): void
    {
        $payload = [
            'provider' => 'yookassa',
            'amount' => 15000,
        ];

        $this->postJson('/api/v1/payments', $payload, ['Idempotency-Key' => 'order-1001'])->assertCreated();
        $this->postJson('/api/v1/payments', $payload, ['Idempotency-Key' => 'order-1002'])->assertCreated();

        $this->assertDatabaseCount('payments', 2);
    }

    public function test_payment_without_key_does_not_deduplicate(): void
    {
        $payload = [
            'provider' => 'yookassa',
            'amount' => 15000,
        ];

        $this->postJson('/api/v1/payments', $payload)->assertCreated();
        $this->postJson('/api/v1/payments', $payload)->assertCreated();

        $this->assertDatabaseCount('payments', 2);
    }
}
