<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransNotificationController extends Controller
{
    public function handle(Request $request)
    {
        try {
            $serverKey = config('midtrans.server_key');
            $orderId = $request->input('order_id');
            $statusCode = $request->input('status_code');
            $grossAmount = $request->input('gross_amount');
            $signatureKey = $request->input('signature_key');

            if (! $serverKey || ! $orderId) {
                return response()->json(['message' => 'Invalid request'], 400);
            }

            $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
            if (! hash_equals($expected, (string) $signatureKey)) {
                Log::warning('Midtrans notification: invalid signature', $request->all());

                return response()->json(['message' => 'Invalid signature'], 403);
            }

            $pesananList = Pesanan::whereNotNull('midtrans_order_id')
                ->where('midtrans_order_id', $orderId)
                ->get();
            if ($pesananList->isEmpty()) {
                Log::warning('Midtrans notification: order not found', ['order_id' => $orderId]);

                return response()->json(['message' => 'Order not found'], 404);
            }

            $transactionStatus = $request->input('transaction_status');
            $paymentType = $request->input('payment_type');

            Log::info('Midtrans notification received', [
                'order_id' => $orderId,
                'transaction_status' => $transactionStatus,
                'payment_type' => $paymentType,
            ]);

            foreach ($pesananList as $pesanan) {
                $pesanan->payment_type = $paymentType;
                $pesanan->transaction_status = $transactionStatus;

                $wasPaid = $pesanan->status === 'dibayar';
                $terminal = in_array($pesanan->status, ['dikirim', 'selesai'], true);

                if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
                    // Jangan turunkan status yang sudah diproses/dikirim/selesai
                    if (! $terminal) {
                        $pesanan->status = 'dibayar';
                    }
                    if (! $wasPaid && ! $terminal && $pesanan->keripik) {
                        $pesanan->keripik->decrement('stok', $pesanan->jumlah);
                    }
                } elseif ($transactionStatus === 'pending') {
                    if (! in_array($pesanan->status, ['dibayar', 'diproses', 'dikirim', 'selesai'], true)) {
                        $pesanan->status = 'pending';
                    }
                } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
                    // Batalkan hanya jika belum dikirim/selesai
                    if (! $terminal) {
                        $pesanan->status = 'batal';
                    }
                }

                $pesanan->save();
            }

            return response()->json(['message' => 'OK']);
        } catch (\Throwable $e) {
            Log::error('Midtrans notification error: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json(['message' => 'Server error'], 500);
        }
    }
}
