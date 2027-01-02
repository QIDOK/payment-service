<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Payments\Enum\PaymentProvider;
use App\Domain\Payments\Enum\PaymentStatus;
use App\Domain\Payments\Service\PaymentService;
use App\Infrastructure\Payments\ProviderFactory;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Throwable;

final class SyncPaymentStatusJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(
        public readonly string $paymentId,
    ) {}

    public function handle(ProviderFactory $providers, PaymentService $payments): void
    {
        DB::transaction(function () use ($providers, $payments) {
            $payment = Payment::whereKey($this->paymentId)->lockForUpdate()->first();

            if ($payment === null || $payment->status->isTerminal()) {
                return;
            }

            if ($payment->provider_payment_id === null) {
                return;
            }

            try {
                $remote = $providers
                    ->make(PaymentProvider::from($payment->provider))
                    ->fetch($payment->provider_payment_id);
            } catch (Throwable) {
                return;
            }

            if ($remote->status !== $payment->status && $payment->status->canTransitionTo($remote->status)) {
                $payments->transition($payment, $remote->status);
            }
        });
    }
}
