<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ProductKamarKosan;
use App\Models\ProductKosan;
use Illuminate\Http\Request;

class TenantDashboardController extends Controller
{
    public function history(Request $request)
    {
        $tenant = $request->user();

        if (! $tenant->isTenant()) {
            return redirect()->route('admin.dashboard');
        }

        $bookings = $tenant->tamus()
            ->with('productKamarKosan.productKosan')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('frontend.tenant.history', compact('tenant', 'bookings'));
    }

    public function index(Request $request)
    {
        $tenant = $request->user();

        if (! $tenant->isTenant()) {
            return redirect()->route('admin.dashboard');
        }

        $bookingCount = $tenant->tamus()->count();
        $bookings = $tenant->tamus()
            ->with('productKamarKosan.productKosan')
            ->latest()
            ->take(3)
            ->get();

        $primaryKosanId = ProductKosan::query()->orderBy('id')->value('id');
        $rooms = ProductKamarKosan::query()
            ->where('product_kosan_id', $primaryKosanId)
            ->with([
                'productKosan',
                'productKamarImageKosan',
                'priceKamar',
                'tamu' => function ($bookings) {
                    $bookings->where(function ($query) {
                        $query->where(function ($approved) {
                            $approved->where('status', 'approved')
                                ->whereDate('end_date', '>=', now()->toDateString());
                        })->orWhere(function ($pending) {
                            $pending->where('status', 'pending')
                                ->where(function ($payment) {
                                    $payment->whereNotNull('proof_of_transfer')
                                        ->orWhere('created_at', '>=', now()->subHours(24));
                                });
                        });
                    });
                },
            ])
            ->orderBy('id')
            ->get();

        return view('frontend.tenant.dashboard', compact('tenant', 'bookingCount', 'bookings', 'rooms'));
    }
}
