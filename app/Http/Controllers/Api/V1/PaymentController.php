<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payments\Data\NewPaymentData;
use App\Domain\Payments\Enum\PaymentProvider;
use App\Domain\Payments\Service\PaymentService;
use App\Domain\Payments\ValueObject\Money;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
    ) {}

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $data = new NewPaymentData(
            provider: PaymentProvider::from($validated['provider']),
            money: new Money((int) $validated['amount'], $validated['currency'] ?? 'RUB'),
            description: $validated['description'] ?? null,
            metadata: $validated['metadata'] ?? [],
        );

        $payment = $this->payments->create($data, $request->header('Idempotency-Key'));

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Payment $payment): PaymentResource
    {
        return new PaymentResource($payment);
    }
}
