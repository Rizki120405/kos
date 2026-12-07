<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Artikel;
use App\Models\PaymentMethod;
use App\Models\ProductKamarKosan;
use App\Models\ProductKosan;
use App\Models\Testimoni;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $payload = Cache::remember('home_frontend_payload', 30, function () use ($today) {
            $kosan = ProductKosan::with([
                'productImageKosan',
                'productKamarKosan' => function ($rooms) use ($today) {
                    $rooms->with([
                        'productKamarImageKosan',
                        'priceKamar',
                        'tamu' => function ($bookings) use ($today) {
                            $bookings->where(function ($query) use ($today) {
                                $query->where(function ($approved) use ($today) {
                                    $approved->where('status', 'approved')
                                        ->whereDate('end_date', '>=', $today);
                                })->orWhere(function ($pending) {
                                    $pending->where('status', 'pending')
                                        ->where(function ($payment) {
                                            $payment->whereNotNull('proof_of_transfer')
                                                ->orWhere('created_at', '>=', now()->subHours(24));
                                        });
                                });
                            });
                        },
                    ])->orderBy('id');
                },
            ])->orderBy('id')->first();

            return [
                'kosan' => $kosan,
                'kosanList' => $kosan ? collect([$kosan]) : collect(),
                'kamarList' => $kosan ? $kosan->productKamarKosan : collect(),
            ];
        });

        $kosan = $payload['kosan'];
        $kosanList = $payload['kosanList'];
        $kamarList = $payload['kamarList'];

        $testimonis = Cache::remember('home_testimonis', 3600, function () {
            return Testimoni::orderByDesc('created_at')->get();
        });

        return view('frontend.landing', compact('kosan', 'kamarList', 'kosanList', 'testimonis'));
    }

    public function kosanIndex(Request $request)
    {
        return redirect(route('home') . '#tentang');
    }

    public function kosanDetail($slug)
    {
        $kosan = ProductKosan::with([
            'productImageKosan',
            'productKamarKosan.productKamarImageKosan',
            'productKamarKosan.priceKamar',
            'productKamarKosan.tamu' => function ($t) {
                $t->where(function ($query) {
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
            }
        ])->orderBy('id')->firstOrFail();

        if ($kosan->slug !== $slug) {
            return redirect()->route('kosan.detail', $kosan->slug);
        }

        // Increment view count realistically
        $kosan->increment('view');

        $relatedKosans = collect();

        return view('frontend.kosan.detail-kos', compact('kosan', 'relatedKosans'));
    }

    public function kamarDetail($product_kamar_kosan = null)
    {
        if (!$product_kamar_kosan) {
            return redirect()->route('kosan.index');
        }

        $primaryKosanId = ProductKosan::query()->orderBy('id')->value('id');
        $kamar = ProductKamarKosan::with([
            'productKosan.productImageKosan',
            'productKosan.productKamarKosan' => function ($q) use ($product_kamar_kosan) {
                $q->where('id', '!=', $product_kamar_kosan)
                  ->with(['productKamarImageKosan', 'priceKamar']);
            },
            'productKamarImageKosan',
            'priceKamar',
            'tamu' => function ($t) {
                $t->where(function ($query) {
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
            }
        ])->where('product_kosan_id', $primaryKosanId)->findOrFail($product_kamar_kosan);
        $kamar->increment('views');

        return view('frontend.kosan.kamar.detail-kamar', compact('kamar'));
    }

    /**
     * Form booking kamar kos (dipindahkan dari route closure).
     */
    public function formBooking($product_kamar_kosan)
    {
        abort_unless(auth()->user()?->isTenant(), 403, 'Silakan masuk dengan akun penyewa untuk memesan kamar.');

        $primaryKosanId = ProductKosan::query()->orderBy('id')->value('id');
        $kamar = ProductKamarKosan::with(['priceKamar', 'productKosan', 'tamu', 'productKamarImageKosan'])
            ->where('product_kosan_id', $primaryKosanId)
            ->findOrFail($product_kamar_kosan);

        $bookedRanges = [];
        $latestBookedEnd = null;
        if ($kamar && $kamar->tamu) {
            foreach ($kamar->tamu as $t) {
                // Booking pending yang melewati batas 24 jam tidak lagi mengunci kamar.
                $isStalePending = (
                    $t->status === 'pending'
                    && !$t->proof_of_transfer
                    && $t->created_at
                    && $t->created_at->lt(now()->subHours(24))
                );
                if (!$isStalePending && in_array(strtolower($t->status), ['approved', 'pending']) && $t->start_date && $t->end_date) {
                    $sDate = \Carbon\Carbon::parse($t->start_date)->format('Y-m-d');
                    $eDate = \Carbon\Carbon::parse($t->end_date)->format('Y-m-d');
                    $bookedRanges[] = [
                        'from' => $sDate,
                        'to'   => $eDate,
                    ];
                    if (!$latestBookedEnd || $eDate > $latestBookedEnd) {
                        $latestBookedEnd = $eDate;
                    }
                }
            }
        }

        $todayStr = now()->format('Y-m-d');
        $isTodayBooked = false;
        foreach ($bookedRanges as $r) {
            if ($todayStr >= $r['from'] && $todayStr <= $r['to']) {
                $isTodayBooked = true;
                break;
            }
        }

        $firstAvailableDate = $todayStr;
        if ($isTodayBooked && $latestBookedEnd) {
            $firstAvailableDate = \Carbon\Carbon::parse($latestBookedEnd)->addDay()->format('Y-m-d');
        }

        $paymentMethods = PaymentMethod::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->filter(fn ($method) => $method->type !== 'qris' || $method->qr_image_url !== null)
            ->values();

        return view('frontend.kosan.kamar.form-booking', compact('kamar', 'bookedRanges', 'latestBookedEnd', 'isTodayBooked', 'firstAvailableDate', 'paymentMethods'));
    }

    /**
     * API: Cek tanggal ketersediaan kamar (dipindahkan dari route closure).
     */
    public function checkDateKamar($id)
    {
        $primaryKosanId = ProductKosan::query()->orderBy('id')->value('id');
        $kamar = ProductKamarKosan::where('product_kosan_id', $primaryKosanId)->findOrFail($id);

        $tamu = $kamar->tamu()
            ->where(function ($q) {
                $q->where('status', 'approved')
                  ->orWhere(function ($qp) {
                      $qp->where('status', 'pending')
                         ->where(function ($paymentQuery) {
                             $paymentQuery->whereNotNull('proof_of_transfer')
                                 ->orWhere('created_at', '>=', now()->subHours(24));
                         });
                  });
            })
            ->whereDate('end_date', '>=', now()->toDateString())
            ->select('start_date', 'end_date')
            ->get();

        return response()->json($tamu);
    }

    public function newsDetail($slug)
    {
        $artikel = Cache::remember("artikel_detail_{$slug}", 3600, function () use ($slug) {
            return Artikel::where('slug', $slug)->firstOrFail();
        });

        // Increment view di database secara efisien tanpa menghancurkan cache konten artikel
        Artikel::where('id', $artikel->id)->increment('view');

        $beritaLainnya = Cache::remember("artikel_berita_lainnya_{$artikel->id}", 3600, function () use ($artikel) {
            return Artikel::where('id', '!=', $artikel->id)
                                ->orderByDesc('created_at')
                                ->take(5)
                                ->get();
        });

        return view('frontend.news.detail-news', compact('artikel', 'beritaLainnya'));
    }
}
