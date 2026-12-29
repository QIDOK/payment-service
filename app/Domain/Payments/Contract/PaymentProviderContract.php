<?php

declare(strict_types=1);

namespace App\Domain\Payments\Contract;

use App\Domain\Payments\Data\NewPaymentData;
use App\Domain\Payments\Data\ProviderPayment;

interface PaymentProviderContract
{
    /**
     * Register a new payment on the acquiring side.
     *
     * The internal payment uuid is passed as a reference so the provider
     * can deduplicate repeated calls.
     */
    public function create(NewPaymentData $data, string $reference): ProviderPayment;

    /**
     * Fetch the current state of a previously created payment.
     */
    public function fetch(string $externalId): ProviderPayment;
}
