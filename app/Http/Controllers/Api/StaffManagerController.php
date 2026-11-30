<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BarangTemuan;
use App\Models\BastPengambilan;
use App\Models\LaporanBarangHilang;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StaffManagerController extends Controller
{
    /**
     * GET /api/staff/manager/stats
     * Provides aggregated statistics and series for the executive dashboard.
     */
    public function stats(Request $request)
    {
        $totalReports = LaporanBarangHilang::count();
        $returnedReports = LaporanBarangHilang::where('status', 'selesai')->count();
        $ratio = $totalReports > 0 ? round(($returnedReports / $totalReports) * 100, 1) : 0;

        // 7-day trend series from real tanggal_kejadian / created_at
        $labels7 = [];
        $reports7 = [];
        $completed7 = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i);
            $labels7[] = $i === 0 ? 'Hari Ini' : $day->isoFormat('D MMM');

            $rCount = LaporanBarangHilang::whereDate('tanggal_kejadian', $day->toDateString())->count();
            $cCount = LaporanBarangHilang::where('status', 'selesai')
                ->whereDate('tanggal_kejadian', $day->toDateString())->count();

            $reports7[] = $rCount;
            $completed7[] = $cCount;
        }

        // 30-day (5 weeks) real distribution
        $labels30 = ['Mg 1', 'Mg 2', 'Mg 3', 'Mg 4', 'Mg 5'];
        $reports30 = [];
        $completed30 = [];
        for ($w = 4; $w >= 0; $w--) {
            $start = Carbon::now()->subDays(($w + 1) * 6)->toDateString();
            $end = Carbon::now()->subDays($w * 6)->toDateString();
            $reports30[] = LaporanBarangHilang::whereBetween('tanggal_kejadian', [$start, $end])->count();
            $completed30[] = LaporanBarangHilang::where('status', 'selesai')->whereBetween('tanggal_kejadian', [$start, $end])->count();
        }

        // 12 months real database aggregation
        $labels12 = [];
        $reports12 = [];
        $completed12 = [];
        for ($m = 11; $m >= 0; $m--) {
            $month = Carbon::now()->startOfMonth()->subMonths($m);
            $labels12[] = $month->locale('id')->isoFormat('MMM');
            $reports12[] = LaporanBarangHilang::whereYear('tanggal_kejadian', $month->year)
                ->whereMonth('tanggal_kejadian', $month->month)
                ->count();
            $completed12[] = LaporanBarangHilang::where('status', 'selesai')
                ->whereYear('tanggal_kejadian', $month->year)
                ->whereMonth('tanggal_kejadian', $month->month)
                ->count();
        }

        // Compute average resolution hours from completed reports
        $completedSamples = LaporanBarangHilang::where('status', 'selesai')
            ->get(['created_at', 'updated_at']);
        $avgHours = $completedSamples->count() > 0
            ? round($completedSamples->avg(fn ($lap) => max(0.1, $lap->created_at->diffInMinutes($lap->updated_at) / 60)), 1)
            : 0;
        $avgTimeLabel = $avgHours > 0 ? "{$avgHours} Jam" : '—';

        // Compare recent 30 days vs previous 30 days for real KPI deltas
        $now = Carbon::now();
        $curStart = $now->copy()->subDays(30)->toDateString();
        $prevStart = $now->copy()->subDays(60)->toDateString();
        $prevEnd = $now->copy()->subDays(31)->toDateString();

        $curTotal = LaporanBarangHilang::whereBetween('tanggal_kejadian', [$curStart, $now->toDateString()])->count();
        $prevTotal = LaporanBarangHilang::whereBetween('tanggal_kejadian', [$prevStart, $prevEnd])->count();
        $curDone = LaporanBarangHilang::where('status', 'selesai')->whereBetween('tanggal_kejadian', [$curStart, $now->toDateString()])->count();
        $prevDone = LaporanBarangHilang::where('status', 'selesai')->whereBetween('tanggal_kejadian', [$prevStart, $prevEnd])->count();

        $curRatio = $curTotal > 0 ? round(($curDone / $curTotal) * 100, 1) : 0;
        $prevRatio = $prevTotal > 0 ? round(($prevDone / $prevTotal) * 100, 1) : 0;
        $deltaRatio = round($curRatio - $prevRatio, 1);

        $formatPctDelta = function (int $cur, int $prev): string {
            if ($prev === 0) {
                return $cur > 0 ? "+{$cur} baru" : '0%';
            }
            $pct = round((($cur - $prev) / $prev) * 100, 1);
            return ($pct >= 0 ? '+' : '') . $pct . '%';
        };

        $exportRows = LaporanBarangHilang::with(['items.kategori', 'stasiunDari', 'stasiunKe', 'user'])
            ->orderByDesc('id')
            ->limit(150)
            ->get()
            ->map(function ($lap) {
                $firstItem = $lap->items->first();
                return [
                    'kode'     => $lap->kode,
                    'tanggal'  => $lap->tanggal_kejadian?->format('Y-m-d') ?? '-',
                    'pelapor'  => $lap->user?->name ?? 'Penumpang',
                    'kategori' => $firstItem?->kategori?->nama ?? '-',
                    'barang'   => $firstItem?->nama_barang ?? '-',
                    'warna'    => $firstItem?->warna ?? '-',
                    'rute'     => ($lap->stasiunDari?->nama ?? '-') . ' -> ' . ($lap->stasiunKe?->nama ?? '-'),
                    'status'   => strtoupper($lap->status),
                ];
            });

        return response()->json([
            'kpis' => [
                'ratio'           => "{$ratio}%",
                'avg_time'        => $avgTimeLabel,
                'total_reports'   => (string) $totalReports,
                'completed'       => (string) $returnedReports,
                'delta_ratio'     => ($deltaRatio >= 0 ? '+' : '') . $deltaRatio . '% vs 30h',
                'delta_avg_time'  => "{$completedSamples->count()} sampel selesai",
                'delta_reports'   => $formatPctDelta($curTotal, $prevTotal) . ' (30h)',
                'delta_completed' => $formatPctDelta($curDone, $prevDone) . ' (30h)',
            ],
            'series' => [
                '7' => [
                    'labels' => $labels7,
                    'a'      => $reports7,
                    'b'      => $completed7,
                ],
                '30' => [
                    'labels' => $labels30,
                    'a'      => $reports30,
                    'b'      => $completed30,
                ],
                '12' => [
                    'labels' => $labels12,
                    'a'      => $reports12,
                    'b'      => $completed12,
                ],
            ],
            'export_rows' => $exportRows,
        ]);
    }
}
