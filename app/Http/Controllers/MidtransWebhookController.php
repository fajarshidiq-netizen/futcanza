<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function handle(
        Request $request,
        MidtransService $midtransService,
        PembayaranService $pembayaranService
    ): JsonResponse {
        $payload = $request->all();

        if (! $midtransService->verifikasiSignature($payload)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $pembayaran = Pembayaran::where('midtrans_order_id', $orderId)->first();

        if (! $pembayaran) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        $grossAmount = $payload['gross_amount'] ?? null;

        if (! is_numeric($grossAmount) || abs((float) $grossAmount - (float) $pembayaran->jumlah) > 0.01) {
            Log::warning('Webhook Midtrans ditolak: nominal tidak sesuai.', [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
                'jumlah_pembayaran' => $pembayaran->jumlah,
            ]);

            return response()->json(['message' => 'Nominal pembayaran tidak sesuai.'], 422);
        }

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');

        try {
            if ($transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && in_array($fraudStatus, ['', 'accept'], true))) {
                $pembayaranService->tandaiLunasQris($pembayaran, 'Midtrans ' . $transactionStatus);
            } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny', 'failure'], true)) {
                $pembayaranService->tandaiGagalQris(
                    $pembayaran,
                    'Transaksi QRIS ' . $transactionStatus
                );
            }
        } catch (DomainException $e) {
            Log::warning('Webhook Midtrans tidak dapat memproses pembayaran.', [
                'order_id' => $orderId,
                'pesan' => $e->getMessage(),
            ]);

            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'OK']);
    }
}
