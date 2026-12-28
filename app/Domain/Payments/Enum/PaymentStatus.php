<?php

declare(strict_types=1);

namespace App\Domain\Payments\Enum;

enum PaymentStatus: string
{
    case Created = 'created';
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /**
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Created => [self::Pending, self::Cancelled, self::Failed],
            self::Pending => [self::Paid, self::Failed, self::Cancelled, self::Expired],
            self::Paid, self::Failed, self::Cancelled, self::Expired => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->transitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->transitions() === [];
    }
}
