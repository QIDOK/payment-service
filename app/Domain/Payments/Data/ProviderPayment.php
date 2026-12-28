<?php

declare(strict_types=1);

namespace App\Domain\Payments\Data;

use App\Domain\Payments\Enum\PaymentStatus;

final readonly class ProviderPayment
{
    public function __construct(
        public string $externalId,
        public PaymentStatus $status,
        public ?string $confirmationUrl,
    ) {}
}
