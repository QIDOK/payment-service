<?php

declare(strict_types=1);

namespace App\Domain\Payments\Service;

use App\Domain\Payments\Data\NewPaymentData;
use App\Domain\Payments\Enum\PaymentStatus;
use App\Domain\Payments\Exception\InvalidStatusTransitionException;
use App\Domain\Payments\Exception\PaymentException;
use App\Infrastructure\Payments\ProviderFactory;
use App\Models\Payment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

final class PaymentService
{
    public function __construct(
        private readonly ProviderFactory $providers,
    ) {}

    /**
     * Create a payment, or return the one already created for the same
     * idempotency key. Concurrent duplicates are resolved through the
     * unique index on payments.idempotency_key.
     */
    public function create(NewPaymentData $data, ?string $idempotencyKey = null): Payment
    {
        if ($idempotencyKey !== null) {
            $existing = Payment::where('idempotency_key', $idempotencyKey)->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $payment = new Payment([
            'provider' => $data->provider->value,
            'amount_minor' => $data->money->amount,
            'currency' => $data->money->currency,
            'status' => PaymentStatus::Created,
            'description' => $data->description,
            'metadata' => $data->metadata,
            'idempotency_key' => $idempotencyKey,
            'expires_at' => now()->addHour(),
        ]);

        try {
            return DB::transaction(function () use ($data, $payment) {
                $payment->save();

                $provider = $this->providers->make($data->provider);

                try {
                    $created = $provider->create($data, $payment->id);
                } catch (Throwable $e) {
                    $this->transition($payment, PaymentStatus::Failed);

                    throw new PaymentException('Provider rejected the payment: '.$e->getMessage(), previous: $e);
                }

                $payment->provider_payment_id = $created->externalId;
                $payment->confirmation_url = $created->confirmationUrl;
                $this->transition($payment, PaymentStatus::Pending);

                return $payment->refresh();
            });
        } catch (QueryException $e) {
            if ($idempotencyKey !== null && str_contains($e->getMessage(), 'idempotency_key')) {
                return Payment::where('idempotency_key', $idempotencyKey)->sole();
            }

            throw $e;
        }
    }

    public function transition(Payment $payment, PaymentStatus $next): void
    {
        if (! $payment->status->canTransitionTo($next)) {
            throw InvalidStatusTransitionException::make($payment->status, $next);
        }

        $payment->status = $next;

        if ($next === PaymentStatus::Paid && $payment->paid_at === null) {
            $payment->paid_at = now();
        }

        $payment->save();
    }
}
