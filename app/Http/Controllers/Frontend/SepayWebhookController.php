<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\SepayWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Bank transfers pushed by SePay. The reply's `success` is the payment verdict
 * SePay shows as "Xác thực tự động": true only when the transfer paid a booking.
 */
class SepayWebhookController extends Controller
{
    public function __construct(private SepayWebhookService $webhooks) {}

    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->webhooks->isAuthorized($request->header('Authorization'))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $payload = $request->json()->all();

        if (! is_numeric($payload['id'] ?? null) || (int) $payload['id'] <= 0) {
            return response()->json(['success' => false, 'message' => 'Invalid payload'], 400);
        }

        return response()->json(['success' => $this->webhooks->handle($payload)]);
    }
}
