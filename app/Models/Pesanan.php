<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;

class Pesanan extends Model
{
    //
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_DIBAYAR = 'dibayar';

    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_DIKIRIM = 'dikirim';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_BATAL = 'batal';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_DIBAYAR,
        self::STATUS_DIPROSES,
        self::STATUS_DIKIRIM,
        self::STATUS_SELESAI,
        self::STATUS_BATAL,
    ];

    /**
     * Status yang diizinkan untuk berpindah dari status saat ini.
     * Kunci = status saat ini, nilai = daftar status tujuan yang diizinkan.
     */
    public static function allowedTransitions(): array
    {
        return [
            self::STATUS_PENDING => [self::STATUS_DIBAYAR, self::STATUS_BATAL],
            self::STATUS_DIBAYAR => [self::STATUS_DIPROSES, self::STATUS_BATAL],
            self::STATUS_DIPROSES => [self::STATUS_DIKIRIM, self::STATUS_BATAL],
            self::STATUS_DIKIRIM => [self::STATUS_SELESAI, self::STATUS_BATAL],
            self::STATUS_SELESAI => [],
            self::STATUS_BATAL => [],
        ];
    }

    public function canTransitionTo(string $status): bool
    {
        if ($status === $this->status) {
            return true;
        }

        return in_array($status, self::allowedTransitions()[$this->status] ?? [], true);
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu Pembayaran',
            self::STATUS_DIBAYAR => 'Dibayar',
            self::STATUS_DIPROSES => 'Sedang Diproses',
            self::STATUS_DIKIRIM => 'Sedang Dikirim',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_BATAL => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? (string) $this->status;
    }

    protected $guarded = ['id'];

    public function keripik()
    {
        return $this->belongsTo(Keripik::class);
    }

    /**
     * Sinkronkan status lokal dengan Midtrans (berguna saat webhook terlewat
     * karena Midtrans tidak bisa mengakses localhost). Mengembalikan true jika
     * status berubah.
     */
    public function syncStatusFromMidtrans(): bool
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        $serverKey = (string) config('midtrans.server_key');
        $orderId = (string) $this->midtrans_order_id;

        if ($serverKey === '' || $orderId === '') {
            return false;
        }

        $isProduction = (bool) config('midtrans.is_production');
        $baseUrl = $isProduction ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->timeout(8)
                ->get($baseUrl.'/v2/'.$orderId.'/status');
        } catch (\Throwable $e) {
            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        $data = $response->json();
        $txStatus = (string) ($data['transaction_status'] ?? '');

        if (! in_array($txStatus, ['capture', 'settlement'], true)) {
            return false;
        }

        $wasPaid = $this->status === self::STATUS_DIBAYAR;
        $terminal = in_array($this->status, [self::STATUS_DIKIRIM, self::STATUS_SELESAI], true);

        if ($terminal) {
            return false;
        }

        $this->status = self::STATUS_DIBAYAR;
        $this->transaction_status = $txStatus;
        $this->payment_type = (string) ($data['payment_type'] ?? $this->metode_pembayaran);
        $this->save();

        if (! $wasPaid && $this->keripik) {
            $this->keripik->decrement('stok', $this->jumlah);
        }

        return true;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'tanggal_dikirim' => 'date',
            'tanggal_diterima' => 'date',
            'estimasi_tiba' => 'date',
        ];
    }
}
