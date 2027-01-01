<?php

declare(strict_types=1);

namespace App\Domain\Payments\Service;

use App\Domain\Payments\Data\NewPaymentData;
use App\Domain\Payments\Enum\PaymentStatus;
use App\Domain\Payments\Exception\InvalidStatusTransitionException;
use App\Domain\Payments\Exception\PaymentException;
use App\Infrastructure\Payments\ProviderFactory;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Throwable;

final class PaymentService
{
    public function __construct(
        private readonly ProviderFactory $providers,
    ) {}

    public function create(NewPaymentData $data): Payment
    {
        $payment = new Payment([
            'provider' => $data->provider->value,
            'amount_minor' => $data->money->amount,
            'currency' => $data->money->currency,
            'status' => PaymentStatus::Created,
            'description' => $data->description,
            'metadata' => $data->metadata,
            'expires_at' => now()->addHour(),
        ]);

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
