<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard.index', $this->dashboardData());
    }

    public function exportPdf()
    {
        $data = $this->dashboardData();
        $data['generatedAt'] = Carbon::now();
        $data['chartImage'] = $this->revenueChartImage($data['months']->all());

        $pdf = Pdf::loadView('admin.dashboard.pdf', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download('laporan-dashboard-yenero-'.Carbon::now()->format('Ymd-His').'.pdf');
    }

    protected function dashboardData(): array
    {
        $revenueAll = (int) Pesanan::where('status', '!=', 'batal')->sum('total_harga');
        $revenuePaid = (int) Pesanan::whereIn('status', ['dibayar', 'diproses', 'dikirim', 'selesai'])->sum('total_harga');
        $revenuePending = (int) Pesanan::where('status', 'pending')->sum('total_harga');
        $revenueCancelled = (int) Pesanan::where('status', 'batal')->sum('total_harga');

        $totalOrders = Pesanan::count();
        $pendingOrders = Pesanan::where('status', 'pending')->count();
        $paidOrders = Pesanan::where('status', 'dibayar')->count();
        $processedOrders = Pesanan::where('status', 'diproses')->count();
        $shippedOrders = Pesanan::where('status', 'dikirim')->count();
        $completedOrders = Pesanan::where('status', 'selesai')->count();
        $cancelledOrders = Pesanan::where('status', 'batal')->count();

        $avgOrder = (int) (Pesanan::where('status', '!=', 'batal')->avg('total_harga') ?? 0);

        $totalUsers = User::count();
        $adminUsers = User::where('role', 'admin')->count();
        $customerUsers = User::where('role', 'customer')->count();

        $revenuePerMonth = Pesanan::query()
            ->where('status', '!=', 'batal')
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as periode, SUM(total_harga) as total")
            ->groupBy('periode')
            ->pluck('total', 'periode');

        $buildMonthlySeries = function (Carbon $start, Carbon $end) use ($revenuePerMonth) {
            $series = collect();
            $cursor = $start->copy()->startOfMonth();
            $end = $end->copy()->startOfMonth();

            while ($cursor->lte($end)) {
                $series->push([
                    'label' => $cursor->translatedFormat('M Y'),
                    'value' => (int) ($revenuePerMonth[$cursor->format('Y-m')] ?? 0),
                ]);

                $cursor->addMonth();
            }

            return $series;
        };

        $now = Carbon::now();
        $months = $buildMonthlySeries($now->copy()->subMonths(5), $now);
        $monthsYear = $buildMonthlySeries($now->copy()->subMonths(11), $now);

        $firstOrderDate = Pesanan::where('status', '!=', 'batal')->min('created_at');
        $allStart = $firstOrderDate ? Carbon::parse($firstOrderDate) : $now;
        $monthsAll = $buildMonthlySeries($allStart, $now);

        $chartPeriods = [
            '6' => $months->values()->all(),
            '12' => $monthsYear->values()->all(),
            'all' => $monthsAll->values()->all(),
        ];

        $maxMonthly = max(1, (int) $months->max('value'));

        $topProducts = Pesanan::query()
            ->select('keripik_id')
            ->selectRaw('SUM(jumlah) as total_qty, SUM(total_harga) as total_revenue')
            ->where('status', '!=', 'batal')
            ->groupBy('keripik_id')
            ->orderByDesc('total_revenue')
            ->with('keripik')
            ->limit(5)
            ->get();

        $paymentMethods = Pesanan::query()
            ->select('metode_pembayaran')
            ->selectRaw('COUNT(*) as total_count, SUM(total_harga) as total_revenue')
            ->groupBy('metode_pembayaran')
            ->orderByDesc('total_revenue')
            ->get();

        $recentOrders = Pesanan::with('keripik')->latest()->limit(8)->get();

        return compact(
            'revenueAll',
            'revenuePaid',
            'revenuePending',
            'revenueCancelled',
            'totalOrders',
            'pendingOrders',
            'paidOrders',
            'processedOrders',
            'shippedOrders',
            'completedOrders',
            'cancelledOrders',
            'avgOrder',
            'totalUsers',
            'adminUsers',
            'customerUsers',
            'months',
            'chartPeriods',
            'maxMonthly',
            'topProducts',
            'paymentMethods',
            'recentOrders',
        );
    }

    /**
     * Membuat gambar grafik area line (PNG base64) untuk laporan PDF.
     *
     * @param  array<int, array{label: string, value: int}>  $series
     */
    protected function revenueChartImage(array $series): string
    {
        if (empty($series)) {
            return '';
        }

        $scale = 2;
        $width = 1000 * $scale;
        $height = 320 * $scale;

        $paddingLeft = 95 * $scale;
        $paddingRight = 35 * $scale;
        $paddingTop = 28 * $scale;
        $paddingBottom = 52 * $scale;

        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, 0, 0, $width, $height, $white);

        $gridColor = imagecolorallocate($image, 231, 229, 228);
        $axisTextColor = imagecolorallocate($image, 120, 113, 108);
        $mutedTextColor = imagecolorallocate($image, 168, 162, 158);
        $areaColor = imagecolorallocate($image, 253, 232, 232);
        $lineColor = imagecolorallocate($image, 229, 37, 42);

        $plotLeft = $paddingLeft;
        $plotRight = $width - $paddingRight;
        $plotTop = $paddingTop;
        $plotBottom = $height - $paddingBottom;
        $plotWidth = $plotRight - $plotLeft;
        $plotHeight = $plotBottom - $plotTop;

        $values = array_map(fn (array $row) => (int) $row['value'], $series);
        $labels = array_map(fn (array $row) => (string) $row['label'], $series);

        $maxValue = $this->niceChartCeiling(max($values));
        $count = count($series);
        $divisor = max(1, $count - 1);

        $points = [];
        foreach ($values as $index => $value) {
            $x = $plotLeft + ($count === 1 ? ($plotWidth / 2) : ($plotWidth * $index / $divisor));
            $y = $plotBottom - (($value / $maxValue) * $plotHeight);

            $points[] = ['x' => $x, 'y' => $y];
        }

        $fontRegular = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');

        // Grid horizontal + label sumbu Y.
        for ($step = 0; $step <= 4; $step++) {
            $ratio = $step / 4;
            $y = $plotBottom - ($plotHeight * $ratio);

            imageline($image, $plotLeft, (int) $y, $plotRight, (int) $y, $gridColor);

            $label = 'Rp'.number_format((int) round($maxValue * $ratio), 0, ',', '.');
            $box = imagettfbbox(10 * $scale, 0, $fontRegular, $label);
            $labelWidth = abs($box[2] - $box[0]);

            imagettftext(
                $image,
                10 * $scale,
                0,
                (int) ($plotLeft - $labelWidth - (10 * $scale)),
                (int) ($y + (4 * $scale)),
                $axisTextColor,
                $fontRegular,
                $label,
            );
        }

        $smoothPoints = $this->smoothChartPoints($points);

        // Area di bawah garis.
        $areaPoints = $smoothPoints;
        $areaPoints[] = ['x' => $plotRight, 'y' => $plotBottom];
        $areaPoints[] = ['x' => $plotLeft, 'y' => $plotBottom];

        $polygon = [];
        foreach ($areaPoints as $point) {
            $polygon[] = (int) $point['x'];
            $polygon[] = (int) $point['y'];
        }
        imagefilledpolygon($image, $polygon, $areaColor);

        // Garis grafik.
        imagesetthickness($image, 2 * $scale);
        for ($index = 1; $index < count($smoothPoints); $index++) {
            imageline(
                $image,
                (int) $smoothPoints[$index - 1]['x'],
                (int) $smoothPoints[$index - 1]['y'],
                (int) $smoothPoints[$index]['x'],
                (int) $smoothPoints[$index]['y'],
                $lineColor,
            );
        }

        // Marker titik data.
        foreach ($points as $point) {
            $radius = 4 * $scale;
            imagefilledellipse($image, (int) $point['x'], (int) $point['y'], $radius * 2 + (3 * $scale), $radius * 2 + (3 * $scale), $white);
            imagefilledellipse($image, (int) $point['x'], (int) $point['y'], $radius * 2, $radius * 2, $lineColor);
        }

        // Label sumbu X.
        foreach ($points as $index => $point) {
            $box = imagettfbbox(9 * $scale, 0, $fontRegular, $labels[$index]);
            $labelWidth = abs($box[2] - $box[0]);

            imagettftext(
                $image,
                9 * $scale,
                0,
                (int) ($point['x'] - ($labelWidth / 2)),
                (int) ($plotBottom + (24 * $scale)),
                $mutedTextColor,
                $fontRegular,
                $labels[$index],
            );
        }

        $finalImage = imagescale($image, 1000, 320, IMG_BICUBIC);
        imagedestroy($image);

        ob_start();
        imagepng($finalImage);
        $png = ob_get_clean();
        imagedestroy($finalImage);

        return 'data:image/png;base64,'.base64_encode($png);
    }

    protected function niceChartCeiling(int $value): int
    {
        if ($value <= 0) {
            return 1000;
        }

        $exponent = (int) floor(log10($value));
        $base = (int) (10 ** $exponent);
        $fraction = $value / $base;

        foreach ([1, 2, 2.5, 3, 4, 5, 10] as $nice) {
            if ($fraction <= $nice) {
                return (int) round($nice * $base);
            }
        }

        return (int) (10 * $base);
    }

    /**
     * @param  array<int, array{x: float|int, y: float|int}>  $points
     * @return array<int, array{x: float, y: float}>
     */
    protected function smoothChartPoints(array $points): array
    {
        if (count($points) < 3) {
            return array_map(fn (array $point) => ['x' => (float) $point['x'], 'y' => (float) $point['y']], $points);
        }

        $smooth = [];
        $samplesPerSegment = 32;
        $total = count($points);

        for ($index = 0; $index < $total - 1; $index++) {
            $p0 = $points[max(0, $index - 1)];
            $p1 = $points[$index];
            $p2 = $points[$index + 1];
            $p3 = $points[min($total - 1, $index + 2)];

            for ($sample = 0; $sample < $samplesPerSegment; $sample++) {
                $t = $sample / $samplesPerSegment;
                $t2 = $t * $t;
                $t3 = $t2 * $t;

                $x = $p1['x'] + (($p2['x'] - $p1['x']) * $t);
                $y = 0.5 * (
                    (2 * $p1['y'])
                    + ((-$p0['y'] + $p2['y']) * $t)
                    + ((2 * $p0['y'] - 5 * $p1['y'] + 4 * $p2['y'] - $p3['y']) * $t2)
                    + ((-$p0['y'] + 3 * $p1['y'] - 3 * $p2['y'] + $p3['y']) * $t3)
                );

                $smooth[] = ['x' => (float) $x, 'y' => (float) $y];
            }
        }

        $last = $points[$total - 1];
        $smooth[] = ['x' => (float) $last['x'], 'y' => (float) $last['y']];

        return $smooth;
    }
}
