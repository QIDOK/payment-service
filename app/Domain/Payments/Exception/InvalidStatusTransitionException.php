<?php

declare(strict_types=1);

namespace App\Domain\Payments\Exception;

use App\Domain\Payments\Enum\PaymentStatus;

final class InvalidStatusTransitionException extends PaymentException
{
    public static function make(PaymentStatus $from, PaymentStatus $to): self
    {
        return new self("Cannot transition payment from {$from->value} to {$to->value}");
    }
}
