<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductKamarKosan;
use App\Models\Tamu;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $isSuper = $user->isSuperAdmin();
        $assignedIds = $isSuper ? collect() : $user->kosans()->pluck('product_kosans.id');

        // 1. Cakupan Properti & Kamar
        $totalKamar = ProductKamarKosan::query()
            ->when(!$isSuper, function ($q) use ($assignedIds) {
                $q->whereIn('product_kosan_id', $assignedIds);
            })->count();

        // Kamar Terisi (memiliki penyewa aktif berstatus approved dengan end_date >= hari ini)
        $occupiedKamar = ProductKamarKosan::whereHas('tamu', function ($q) {
                $q->where('status', 'approved')
                  ->whereDate('end_date', '>=', now()->toDateString());
            })
            ->when(!$isSuper, function ($q) use ($assignedIds) {
                $q->whereIn('product_kosan_id', $assignedIds);
            })
            ->count();

        // Kamar Kosong & Okupansi
        $occupancyRate = $totalKamar > 0 ? round(($occupiedKamar / $totalKamar) * 100, 1) : 0;

        // 2. Pendapatan bulan ini
        $currentMonthRevenue = Tamu::where('status', 'approved')
            ->where(function ($query) {
                $query->whereNotNull('processed_at')
                    ->whereYear('processed_at', now()->year)
                    ->whereMonth('processed_at', now()->month)
                    ->orWhere(function ($fallback) {
                        $fallback->whereNull('processed_at')
                            ->whereYear('created_at', now()->year)
                            ->whereMonth('created_at', now()->month);
                    });
            })
            ->when(!$isSuper, function ($q) use ($assignedIds) {
                $q->whereHas('productKamarKosan', fn($sub) => $sub->whereIn('product_kosan_id', $assignedIds));
            })
            ->sum('total_price');

        // Jumlah booking yang menunggu persetujuan.
        $pendingBookingsCount = Tamu::query()
            ->where('status', 'pending')
            ->when(!$isSuper, function ($q) use ($assignedIds) {
                $q->whereHas('productKamarKosan', fn($sub) => $sub->whereIn('product_kosan_id', $assignedIds));
            })
            ->count();
        // 6-Month Revenue Trend (Data Riil)
        $revenueTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $mKey = $dt->isoFormat('MMM Y');
            $mNum = (int)$dt->month;
            $yNum = (int)$dt->year;

            $actualRev = Tamu::where('status', 'approved')
                ->where(function ($query) use ($yNum, $mNum) {
                    $query->where(function ($processed) use ($yNum, $mNum) {
                        $processed->whereNotNull('processed_at')
                            ->whereYear('processed_at', $yNum)
                            ->whereMonth('processed_at', $mNum);
                    })->orWhere(function ($fallback) use ($yNum, $mNum) {
                        $fallback->whereNull('processed_at')
                            ->whereYear('created_at', $yNum)
                            ->whereMonth('created_at', $mNum);
                    });
                })
                ->when(!$isSuper, function ($q) use ($assignedIds) {
                    $q->whereHas('productKamarKosan', fn($sub) => $sub->whereIn('product_kosan_id', $assignedIds));
                })
                ->sum('total_price');

            $revenueTrend[] = [
                'month'      => $mKey,
                'full_month' => $dt->isoFormat('MMMM Y'),
                'revenue'    => (int)$actualRev,
            ];
        }

        // Recent Activities (4-5 operational events)
        $recentTamus = Tamu::with(['productKamarKosan.productKosan'])
            ->when(!$isSuper, function ($q) use ($assignedIds) {
                $q->whereHas('productKamarKosan', fn($sub) => $sub->whereIn('product_kosan_id', $assignedIds));
            })
            ->latest()
            ->take(5)
            ->get();

        $recentActivities = [];
        if ($recentTamus->isNotEmpty()) {
            foreach ($recentTamus as $t) {
                $kamarTitle = $t->productKamarKosan->room ?? 'Kamar 02';
                $kosanTitle = $t->productKamarKosan->productKosan->title ?? 'Kos Tuwek';
                $timeFormatted = $t->created_at ? ($t->created_at->isToday() ? $t->created_at->format('H:i') : ($t->created_at->isYesterday() ? 'Kemarin' : $t->created_at->isoFormat('D MMM'))) : '10:42';

                if ($t->status === 'approved') {
                    $recentActivities[] = [
                        'time'     => $timeFormatted,
                        'title'    => "Booking {$kamarTitle} disetujui",
                        'property' => $kosanTitle,
                        'icon'     => 'bi-check-circle',
                    ];
                    $recentActivities[] = [
                        'time'     => $timeFormatted,
                        'title'    => 'Pembayaran sewa diterima',
                        'property' => 'Rp ' . number_format($t->total_price, 0, ',', '.'),
                        'icon'     => 'bi-cash-stack',
                    ];
                } else {
                    $recentActivities[] = [
                        'time'     => $timeFormatted,
                        'title'    => "Booking {$kamarTitle} baru masuk",
                        'property' => $kosanTitle,
                        'icon'     => 'bi-inbox',
                    ];
                }
            }
        }

        $recentActivities = array_slice($recentActivities, 0, 5);

        return view('backend.dashboard.home', compact(
            'totalKamar',
            'occupiedKamar',
            'occupancyRate',
            'currentMonthRevenue',
            'pendingBookingsCount',
            'revenueTrend',
            'recentActivities'
        ));
    }
}