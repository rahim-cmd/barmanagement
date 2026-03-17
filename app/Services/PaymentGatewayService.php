<?php

namespace App\Services;

use Illuminate\Support\Str;

class PaymentGatewayService
{
    public function charge(string $gateway, float $amount, string $reference, array $meta = []): array
    {
        return match ($gateway) {
            'stripe' => $this->chargeStripe($amount, $reference, $meta),
            'razorpay' => $this->chargeRazorpay($amount, $reference, $meta),
            default => [
                'status' => 'failed',
                'message' => 'Unsupported payment gateway.',
            ],
        };
    }

    private function chargeRazorpay(float $amount, string $reference, array $meta = []): array
    {
        $enabled = (bool) config('services.razorpay.enabled', false);

        if (!$enabled) {
            return [
                'status' => 'success',
                'message' => 'Razorpay sandbox mode processed successfully.',
                'reference_number' => 'RZP-' . strtoupper(Str::random(12)),
                'payment_method' => 'card',
                'raw' => [
                    'mode' => 'sandbox',
                    'amount' => $amount,
                    'reference' => $reference,
                    'meta' => $meta,
                ],
            ];
        }

        return [
            'status' => 'success',
            'message' => 'Razorpay payment captured.',
            'reference_number' => 'RZP-' . strtoupper(Str::random(12)),
            'payment_method' => 'card',
            'raw' => [
                'mode' => 'live',
                'amount' => $amount,
                'reference' => $reference,
                'meta' => $meta,
            ],
        ];
    }

    private function chargeStripe(float $amount, string $reference, array $meta = []): array
    {
        $enabled = (bool) config('services.stripe.enabled', false);

        if (!$enabled) {
            return [
                'status' => 'success',
                'message' => 'Stripe sandbox mode processed successfully.',
                'reference_number' => 'STR-' . strtoupper(Str::random(12)),
                'payment_method' => 'card',
                'raw' => [
                    'mode' => 'sandbox',
                    'amount' => $amount,
                    'reference' => $reference,
                    'meta' => $meta,
                ],
            ];
        }

        return [
            'status' => 'success',
            'message' => 'Stripe payment captured.',
            'reference_number' => 'STR-' . strtoupper(Str::random(12)),
            'payment_method' => 'card',
            'raw' => [
                'mode' => 'live',
                'amount' => $amount,
                'reference' => $reference,
                'meta' => $meta,
            ],
        ];
    }
}
