<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Payments;

use App\Infrastructure\Payments\Support\SandboxGateway;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SandboxGatewayTest extends TestCase
{
    public function test_payment_is_pending_right_after_creation(): void
    {
        $gateway = new SandboxGateway('yookassa', approveAfterSeconds: 30);
        $created = $gateway->createPayment('ref-1', 10000, 'RUB');

        $this->assertSame('pending', $gateway->fetchPayment($created['external_id'])['status']);
    }

    public function test_payment_is_paid_after_approval_delay(): void
    {
        $gateway = new SandboxGateway('yookassa', approveAfterSeconds: 0);
        $created = $gateway->createPayment('ref-2', 10000, 'RUB');

        $this->assertSame('paid', $gateway->fetchPayment($created['external_id'])['status']);
    }

    public function test_amount_ending_in_77_is_declined(): void
    {
        $gateway = new SandboxGateway('yookassa', approveAfterSeconds: 0);
        $created = $gateway->createPayment('ref-3', 10077, 'RUB');

        $this->assertSame('failed', $gateway->fetchPayment($created['external_id'])['status']);
    }

    public function test_amount_ending_in_66_never_leaves_pending(): void
    {
        $gateway = new SandboxGateway('yookassa', approveAfterSeconds: 0);
        $created = $gateway->createPayment('ref-4', 10066, 'RUB');

        $this->assertSame('pending', $gateway->fetchPayment($created['external_id'])['status']);
    }

    public function test_unknown_payment_returns_null(): void
    {
        $gateway = new SandboxGateway('yookassa');

        $this->assertNull($gateway->fetchPayment('sb-yookassa-missing'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }
}
