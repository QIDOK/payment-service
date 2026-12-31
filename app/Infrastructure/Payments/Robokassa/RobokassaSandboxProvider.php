<?php

declare(strict_types=1);

namespace App\Infrastructure\Payments\Robokassa;

use App\Domain\Payments\Contract\PaymentProviderContract;
use App\Domain\Payments\Data\NewPaymentData;
use App\Domain\Payments\Data\ProviderPayment;
use App\Domain\Payments\Enum\PaymentStatus;
use App\Infrastructure\Payments\Support\SandboxGateway;
use RuntimeException;

final class RobokassaSandboxProvider implements PaymentProviderContract
{
    public function __construct(
        private readonly SandboxGateway $gateway,
    ) {}

    public function create(NewPaymentData $data, string $reference): ProviderPayment
    {
        $created = $this->gateway->createPayment($reference, $data->money->amount, $data->money->currency);

        return new ProviderPayment(
            externalId: $created['external_id'],
            status: PaymentStatus::Pending,
            confirmationUrl: $created['confirmation_url'],
        );
    }

    public function fetch(string $externalId): ProviderPayment
    {
        $payment = $this->gateway->fetchPayment($externalId);

        if ($payment === null) {
            throw new RuntimeException("Payment {$externalId} not found on provider side");
        }

        return new ProviderPayment(
            externalId: $externalId,
            status: PaymentStatus::from($payment['status']),
            confirmationUrl: null,
        );
    }
}
