<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#DC2626">

    <title>Dashboard Keuangan - YeneRo</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        mentari: {
                            red: '#DC2626',
                            'green-dark': '#991B1B',
                            gold: '#F59E0B',
                            green: '#16A34A',
                            'green-dark': '#15803D',
                            warm: '#FAFAF9'
                        }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- Lucide Icons -->
    <script src="{{ asset('js/lucide.min.js') }}"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="bg-stone-100 text-stone-800 font-sans antialiased min-h-screen">

    <x-layouts.admin title="Dashboard Keuangan">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-stone-800">Dashboard Keuangan</h1>
                <p class="text-stone-500 text-sm mt-1">Pantau pendapatan, pesanan, dan performa toko YeneRo.</p>
            </div>
            <a href="{{ route('admin.dashboard.pdf') }}"
                class="inline-flex items-center gap-2 bg-mentari-red hover:bg-mentari-red-dark text-white font-bold px-4 py-2 rounded-lg text-sm transition">
                <i data-lucide="file-text" class="w-4 h-4"></i>
                Cetak Laporan PDF
            </a>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Total Pendapatan</p>
                    <div class="w-9 h-9 rounded-xl bg-green-100 text-mentari-green-dark flex items-center justify-center">
                        <i data-lucide="wallet" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="mt-3 text-2xl font-black text-stone-800">Rp{{ number_format($revenueAll, 0, ',', '.') }}</p>
                <p class="text-xs text-stone-500 mt-1">Semua pesanan non-batal</p>
            </div>

            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Pendapatan Terkonfirmasi</p>
                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
                        <i data-lucide="badge-check" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="mt-3 text-2xl font-black text-stone-800">Rp{{ number_format($revenuePaid, 0, ',', '.') }}</p>
                <p class="text-xs text-stone-500 mt-1">Dibayar, diproses, dikirim, selesai</p>
            </div>

            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Menunggu Pembayaran</p>
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                        <i data-lucide="clock" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="mt-3 text-2xl font-black text-stone-800">Rp{{ number_format($revenuePending, 0, ',', '.') }}</p>
                <p class="text-xs text-stone-500 mt-1">{{ $pendingOrders }} pesanan pending</p>
            </div>

            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Dibatalkan</p>
                    <div class="w-9 h-9 rounded-xl bg-red-100 text-red-700 flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-4 h-4"></i>
                    </div>
                </div>
                <p class="mt-3 text-2xl font-black text-stone-800">Rp{{ number_format($revenueCancelled, 0, ',', '.') }}</p>
                <p class="text-xs text-stone-500 mt-1">{{ $cancelledOrders }} pesanan batal</p>
            </div>
        </div>

        <!-- Order Stats + Average -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-3">Ringkasan Pesanan</p>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-stone-600">Total Pesanan</span><span class="font-bold text-stone-800">{{ $totalOrders }}</span></div>
                    <div class="flex justify-between"><span class="text-stone-600">Pending</span><span class="font-bold text-amber-700">{{ $pendingOrders }}</span></div>
                    <div class="flex justify-between"><span class="text-stone-600">Dibayar</span><span class="font-bold text-blue-700">{{ $paidOrders }}</span></div>
                    <div class="flex justify-between"><span class="text-stone-600">Diproses</span><span class="font-bold text-indigo-700">{{ $processedOrders }}</span></div>
                    <div class="flex justify-between"><span class="text-stone-600">Dikirim</span><span class="font-bold text-purple-700">{{ $shippedOrders }}</span></div>
                    <div class="flex justify-between"><span class="text-stone-600">Selesai</span><span class="font-bold text-green-700">{{ $completedOrders }}</span></div>
                    <div class="flex justify-between"><span class="text-stone-600">Batal</span><span class="font-bold text-red-700">{{ $cancelledOrders }}</span></div>
                </div>
            </div>

            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-3">Rata-rata Nilai Pesanan</p>
                <p class="text-3xl font-black text-stone-800">Rp{{ number_format($avgOrder, 0, ',', '.') }}</p>
                <p class="text-xs text-stone-500 mt-2">Dihitung dari pesanan non-batal</p>
            </div>

            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-3">Jumlah Pengguna</p>
                <p class="text-3xl font-black text-stone-800">{{ $totalUsers }}</p>
                <div class="space-y-1 text-sm mt-3">
                    <div class="flex justify-between"><span class="text-stone-600">Admin</span><span class="font-bold text-stone-800">{{ $adminUsers }}</span></div>
                    <div class="flex justify-between"><span class="text-stone-600">Pelanggan</span><span class="font-bold text-stone-800">{{ $customerUsers }}</span></div>
                </div>
            </div>

            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-3">Metode Pembayaran</p>
                <div class="space-y-2 text-sm">
                    @forelse($paymentMethods as $pm)
                        <div class="flex justify-between items-center">
                            <span class="text-stone-600">{{ $pm->metode_pembayaran ?? '-' }}</span>
                            <div class="text-right">
                                <span class="font-bold text-stone-800">{{ $pm->total_count }}</span>
                                <span class="text-xs text-stone-500 ml-2">Rp{{ number_format($pm->total_revenue, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-stone-500">Belum ada data.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Monthly Revenue Chart -->
        <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500">Pendapatan 6 Bulan Terakhir</h2>
                    <p class="text-xs text-stone-400 mt-1">Total pendapatan dari pesanan non-batal.</p>
                </div>
                <div class="inline-flex items-center gap-1 rounded-lg border border-stone-200 bg-stone-50 p-1 text-xs font-bold">
                    <button type="button" class="period-btn rounded-md px-3 py-1.5 bg-mentari-red text-white transition" data-period="6">6 Bulan</button>
                    <button type="button" class="period-btn rounded-md px-3 py-1.5 text-stone-600 hover:text-stone-900 transition" data-period="12">1 Tahun</button>
                    <button type="button" class="period-btn rounded-md px-3 py-1.5 text-stone-600 hover:text-stone-900 transition" data-period="all">Semua</button>
                </div>
            </div>
            <div class="relative w-full h-72">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const chartPeriods = @json($chartPeriods);
                const canvas = document.getElementById('revenueChart');
                const ctx = canvas.getContext('2d');

                const formatRupiah = (value) => 'Rp' + Number(value).toLocaleString('id-ID');

                const buildGradient = () => {
                    const height = canvas.parentElement.clientHeight || 288;
                    const gradient = ctx.createLinearGradient(0, 0, 0, height);
                    gradient.addColorStop(0, 'rgba(229, 37, 42, 0.32)');
                    gradient.addColorStop(0.7, 'rgba(229, 37, 42, 0.08)');
                    gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
                    return gradient;
                };

                const chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: chartPeriods['6'].map(item => item.label),
                        datasets: [{
                            label: 'Pendapatan',
                            data: chartPeriods['6'].map(item => item.value),
                            borderColor: '#E5252A',
                            backgroundColor: buildGradient(),
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 3.5,
                            pointHoverRadius: 6,
                            pointBackgroundColor: '#E5252A',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointHoverBackgroundColor: '#E5252A',
                            pointHoverBorderColor: '#ffffff',
                            pointHoverBorderWidth: 2,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#ffffff',
                                titleColor: '#78716c',
                                bodyColor: '#1c1917',
                                borderColor: '#e7e5e4',
                                borderWidth: 1,
                                padding: 10,
                                cornerRadius: 8,
                                displayColors: false,
                                titleFont: { size: 11, weight: '600' },
                                bodyFont: { size: 13, weight: '700' },
                                callbacks: {
                                    title: (items) => items[0].label,
                                    label: (item) => formatRupiah(item.parsed.y),
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                border: { display: false },
                                grid: {
                                    color: '#f5f5f4',
                                    drawTicks: false,
                                },
                                ticks: {
                                    color: '#a8a29e',
                                    font: { size: 10 },
                                    padding: 8,
                                    callback: (value) => formatRupiah(value),
                                }
                            },
                            x: {
                                border: { display: false },
                                grid: { display: false },
                                ticks: {
                                    color: '#a8a29e',
                                    font: { size: 10 },
                                    padding: 6,
                                }
                            }
                        }
                    }
                });

                const buttons = document.querySelectorAll('.period-btn');
                const activeClass = ['bg-mentari-red', 'text-white'];
                const inactiveClass = ['text-stone-600', 'hover:text-stone-900'];

                buttons.forEach((button) => {
                    button.addEventListener('click', () => {
                        buttons.forEach((item) => {
                            item.classList.remove(...activeClass);
                            item.classList.add(...inactiveClass);
                        });

                        button.classList.remove(...inactiveClass);
                        button.classList.add(...activeClass);

                        const period = button.dataset.period;
                        const data = chartPeriods[period] || [];

                        chart.data.labels = data.map((item) => item.label);
                        chart.data.datasets[0].data = data.map((item) => item.value);
                        chart.data.datasets[0].backgroundColor = buildGradient();
                        chart.update();
                    });
                });

                window.addEventListener('resize', () => {
                    chart.data.datasets[0].backgroundColor = buildGradient();
                    chart.update('none');
                });
            });
        </script>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 mb-6">
            <!-- Top Products -->
            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500 mb-4">Produk Terlaris</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="text-xs uppercase tracking-wider text-stone-500 border-b border-stone-200">
                                <th class="py-2 font-semibold">Produk</th>
                                <th class="py-2 font-semibold text-right">Qty</th>
                                <th class="py-2 font-semibold text-right">Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse($topProducts as $tp)
                                <tr>
                                    <td class="py-2 text-stone-800 font-medium">{{ $tp->keripik->nama ?? 'Produk dihapus' }}</td>
                                    <td class="py-2 text-right text-stone-600">{{ (int) $tp->total_qty }}</td>
                                    <td class="py-2 text-right font-bold text-stone-800">Rp{{ number_format($tp->total_revenue, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-4 text-center text-stone-500">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="bg-white border border-stone-200 rounded-xl p-5 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Pesanan Terbaru</p>
                    <a href="{{ route('admin.pesanan.index') }}" class="text-xs font-bold text-mentari-red hover:underline">Lihat semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="text-xs uppercase tracking-wider text-stone-500 border-b border-stone-200">
                                <th class="py-2 font-semibold">ID</th>
                                <th class="py-2 font-semibold">Pembeli</th>
                                <th class="py-2 font-semibold text-right">Total</th>
                                <th class="py-2 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse($recentOrders as $po)
                                <tr>
                                    <td class="py-2 font-medium text-stone-800">#{{ str_pad($po->id, 4, '0', STR_PAD_LEFT) }}</td>
                                    <td class="py-2 text-stone-600">{{ $po->nama_pembeli }}</td>
                                    <td class="py-2 text-right font-bold text-stone-800">Rp{{ number_format($po->total_harga, 0, ',', '.') }}</td>
                                    <td class="py-2">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 text-stone-700">{{ $po->status }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-4 text-center text-stone-500">Belum ada pesanan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
</x-layouts.admin>
</body>
</html>
PYEOF