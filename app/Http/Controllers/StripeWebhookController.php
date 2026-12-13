<?php

namespace App\Http\Controllers;

use App\Services\StripeBillingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeBillingService $billing): Response
    {
        if (! $billing->config()->getDecryptedWebhookSecret()) {
            throw new HttpException(503, 'Stripe webhooks are not configured.');
        }

        try {
            $billing->handleWebhookPayload(
                $request->getContent(),
                $request->header('Stripe-Signature'),
            );
        } catch (\Throwable $e) {
            report($e);

            return response($e->getMessage(), 400);
        }

        return response('ok', 200);
    }
}