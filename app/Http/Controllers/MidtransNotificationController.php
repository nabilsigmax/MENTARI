<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MidtransNotificationController extends Controller
{
    /**
     * Forward Midtrans webhook to the Rust service for signature verification
     * and order status processing.
     */
    public function handle(Request $request)
    {
        $response = Http::baseUrl((string) config('rust.base_url'))
            ->timeout((int) config('rust.timeout'))
            ->postJson('/internal/midtrans/notifications', $request->all());

        if ($response->status() === 403) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        if ($response->status() === 404) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if (! $response->successful()) {
            return response()->json(['message' => 'Server error'], 500);
        }

        return response()->json(['message' => 'OK']);
    }
}
