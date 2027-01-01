<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Payments\Enum\PaymentStatus;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_payment_in_pending_status(): void
    {
        $response = $this->postJson('/api/v1/payments', [
            'provider' => 'yookassa',
            'amount' => 15000,
            'description' => 'Order #1001',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.amount_minor', 15000)
            ->assertJsonPath('data.currency', 'RUB');

        $this->assertDatabaseCount('payments', 1);

        $payment = Payment::sole();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertNotNull($payment->provider_payment_id);
        $this->assertNotNull($payment->confirmation_url);
    }

    public function test_rejects_unknown_provider(): void
    {
        $this->postJson('/api/v1/payments', [
            'provider' => 'beeline',
            'amount' => 1000,
        ])->assertUnprocessable();
    }

    public function test_rejects_non_positive_amount(): void
    {
        $this->postJson('/api/v1/payments', [
            'provider' => 'yookassa',
            'amount' => 0,
        ])->assertUnprocessable();
    }

    public function test_accepts_robokassa_provider(): void
    {
        $this->postJson('/api/v1/payments', [
            'provider' => 'robokassa',
            'amount' => 5000,
        ])->assertCreated()->assertJsonPath('data.provider', 'robokassa');
    }

    public function test_shows_payment(): void
    {
        $this->postJson('/api/v1/payments', [
            'provider' => 'yookassa',
            'amount' => 1000,
        ])->assertCreated();

        $payment = Payment::sole();

        $this->getJson('/api/v1/payments/'.$payment->id)
            ->assertOk()
            ->assertJsonPath('data.id', $payment->id);
    }

    public function test_returns_404_for_missing_payment(): void
    {
        $this->getJson('/api/v1/payments/'.fake()->uuid())->assertNotFound();
    }
}
