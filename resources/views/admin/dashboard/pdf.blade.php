<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Dashboard YeneRo</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 13px; margin: 14px 0 6px; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
        .muted { color: #6b7280; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #e5e7eb; padding: 6px 8px; }
        th { background: #f3f4f6; text-align: left; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
        .grid { display: table; width: 100%; }
        .row { display: table-row; }
        .cell { display: table-cell; padding: 6px 8px; border: 1px solid #e5e7eb; }
        .summary { margin-top: 8px; }
        .summary .box { display: inline-block; width: 48%; margin: 0 1% 8px 0; vertical-align: top; border: 1px solid #e5e7eb; padding: 8px; }
        .label { font-size: 10px; color: #6b7280; text-transform: uppercase; }
        .value { font-size: 14px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Laporan Dashboard YeneRo</h1>
    <p class="muted">Dicetak pada: {{ $generatedAt->translatedFormat('d M Y H:i') }}</p>

    <h2>Ringkasan Pendapatan</h2>
    <div class="summary">
        <div class="box">
            <div class="label">Total Pendapatan (non-batal)</div>
            <div class="value">Rp{{ number_format($revenueAll, 0, ',', '.') }}</div>
        </div>
        <div class="box">
            <div class="label">Pendapatan Terkonfirmasi</div>
            <div class="value">Rp{{ number_format($revenuePaid, 0, ',', '.') }}</div>
        </div>
        <div class="box">
            <div class="label">Menunggu Pembayaran</div>
            <div class="value">Rp{{ number_format($revenuePending, 0, ',', '.') }}</div>
        </div>
        <div class="box">
            <div class="label">Dibatalkan</div>
            <div class="value">Rp{{ number_format($revenueCancelled, 0, ',', '.') }}</div>
        </div>
    </div>

    <h2>Ringkasan Pesanan</h2>
    <table>
        <tr><th>Status</th><th class="right">Jumlah</th></tr>
        <tr><td>Total Pesanan</td><td class="right">{{ $totalOrders }}</td></tr>
        <tr><td>Menunggu Pembayaran</td><td class="right">{{ $pendingOrders }}</td></tr>
        <tr><td>Dibayar</td><td class="right">{{ $paidOrders }}</td></tr>
        <tr><td>Sedang Diproses</td><td class="right">{{ $processedOrders }}</td></tr>
        <tr><td>Sedang Dikirim</td><td class="right">{{ $shippedOrders }}</td></tr>
        <tr><td>Selesai</td><td class="right">{{ $completedOrders }}</td></tr>
        <tr><td>Dibatalkan</td><td class="right">{{ $cancelledOrders }}</td></tr>
        <tr><td>Rata-rata Nilai Pesanan</td><td class="right">Rp{{ number_format($avgOrder, 0, ',', '.') }}</td></tr>
    </table>

    <h2>Pengguna</h2>
    <table>
        <tr><th>Kategori</th><th class="right">Jumlah</th></tr>
        <tr><td>Total Pengguna</td><td class="right">{{ $totalUsers }}</td></tr>
        <tr><td>Admin</td><td class="right">{{ $adminUsers }}</td></tr>
        <tr><td>Pelanggan</td><td class="right">{{ $customerUsers }}</td></tr>
    </table>

    <h2>Pendapatan 6 Bulan Terakhir</h2>
    @if (!empty($chartImage))
        <div style="text-align: center; margin: 6px 0 10px;">
            <img src="{{ $chartImage }}" alt="Grafik pendapatan" style="width: 100%; max-width: 640px;">
        </div>
    @endif
    <table>
        <tr><th>Bulan</th><th class="right">Pendapatan</th></tr>
        @foreach ($months as $m)
            <tr><td>{{ $m['label'] }}</td><td class="right">Rp{{ number_format($m['value'], 0, ',', '.') }}</td></tr>
        @endforeach
    </table>

    <h2>Produk Terlaris</h2>
    <table>
        <tr><th>Produk</th><th class="right">Qty</th><th class="right">Pendapatan</th></tr>
        @forelse ($topProducts as $tp)
            <tr>
                <td>{{ $tp->keripik->nama ?? 'Produk dihapus' }}</td>
                <td class="right">{{ (int) $tp->total_qty }}</td>
                <td class="right">Rp{{ number_format($tp->total_revenue, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="3">Belum ada data.</td></tr>
        @endforelse
    </table>

    <h2>Metode Pembayaran</h2>
    <table>
        <tr><th>Metode</th><th class="right">Jumlah</th><th class="right">Pendapatan</th></tr>
        @forelse ($paymentMethods as $pm)
            <tr>
                <td>{{ $pm->metode_pembayaran ?? '-' }}</td>
                <td class="right">{{ $pm->total_count }}</td>
                <td class="right">Rp{{ number_format($pm->total_revenue, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="3">Belum ada data.</td></tr>
        @endforelse
    </table>

    <h2>Pesanan Terbaru</h2>
    <table>
        <tr><th>ID</th><th>Pembeli</th><th class="right">Total</th><th>Status</th></tr>
        @forelse ($recentOrders as $po)
            <tr>
                <td>#{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }}</td>
                <td>{{ $po->nama_pembeli }}</td>
                <td class="right">Rp{{ number_format($po->total_harga, 0, ',', '.') }}</td>
                <td>{{ $po->status }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada pesanan.</td></tr>
        @endforelse
    </table>
</body>
</html>