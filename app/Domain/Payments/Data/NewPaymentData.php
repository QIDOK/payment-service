<?php

declare(strict_types=1);

namespace App\Domain\Payments\Data;

use App\Domain\Payments\Enum\PaymentProvider;
use App\Domain\Payments\ValueObject\Money;

final readonly class NewPaymentData
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public PaymentProvider $provider,
        public Money $money,
        public ?string $description,
        public array $metadata = [],
    ) {}
}
