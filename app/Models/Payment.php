<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Payments\Enum\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasUuids;

    protected $fillable = [
        'provider',
        'provider_payment_id',
        'confirmation_url',
        'amount_minor',
        'currency',
        'status',
        'description',
        'idempotency_key',
        'metadata',
        'paid_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'status' => PaymentStatus::class,
            'metadata' => 'array',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid;
    }
}
