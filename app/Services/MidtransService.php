<?php

namespace App\Services;

use App\Models\Pembayaran;
use DomainException;
use Illuminate\Support\Facades\Http;

class MidtransService
{
    /**
     * Mode simulasi aktif bila kredensial belum diisi atau flag simulasi dinyalakan.
     */
    public function modeSimulasi(): bool
    {
        return (bool) config('services.midtrans.simulasi', true)
            || blank(config('services.midtrans.server_key'));
    }

    public function aktif(): bool
    {
        return ! $this->modeSimulasi();
    }

    /**
     * Buat transaksi Snap lalu simpan token & URL redirect pada baris pembayaran.
     */
    public function buatTransaksi(Pembayaran $pembayaran): ?string
    {
        if (! $this->aktif()) {
            return null;
        }

        if (filled($pembayaran->midtrans_redirect_url)) {
            return $pembayaran->midtrans_redirect_url;
        }

        $pembayaran->loadMissing(['reservasi.pelanggan.pengguna', 'reservasi.lapangan']);

        $reservasi = $pembayaran->reservasi;
        $pelanggan = $reservasi?->pelanggan;
        $jumlah = (int) round((float) $pembayaran->jumlah);

        $payload = [
            'transaction_details' => [
                'order_id' => $pembayaran->midtrans_order_id,
                'gross_amount' => $jumlah,
            ],
            'item_details' => [[
                'id' => $pembayaran->jenis,
                'price' => $jumlah,
                'quantity' => 1,
                'name' => sprintf(
                    'Reservasi %s (%s)',
                    $reservasi?->kode_reservasi ?? '-',
                    $pembayaran->jenis === 'lunas' ? 'Lunas' : 'DP'
                ),
            ]],
            'customer_details' => array_filter([
                'first_name' => $pelanggan?->nama_pelanggan,
                'phone' => $pelanggan?->nomor_telepon,
                'email' => $pelanggan?->pengguna?->email,
            ]),
            'callbacks' => [
                'finish' => $reservasi
                    ? route('pelanggan.reservasi.show', $reservasi)
                    : config('app.url'),
            ],
        ];

        $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(25)
            ->post($this->endpoint(), $payload);

        if ($response->failed()) {
            throw new DomainException(sprintf(
                'Gagal membuat transaksi QRIS: %s',
                $response->json('status_message') ?? $response->body()
            ));
        }

        $token = $response->json('token');
        $redirectUrl = $response->json('redirect_url');

        if (! $token || ! $redirectUrl) {
            throw new DomainException('Respons Midtrans tidak memuat token atau URL pembayaran.');
        }

        $pembayaran->update([
            'midtrans_token' => $token,
            'midtrans_redirect_url' => $redirectUrl,
        ]);

        return $redirectUrl;
    }

    /**
     * Verifikasi signature notifikasi Midtrans (SHA-512).
     */
    public function verifikasiSignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            return false;
        }

        $dihitung = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($dihitung, $signature);
    }

    private function endpoint(): string
    {
        return config('services.midtrans.production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }
}
