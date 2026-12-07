<?php

namespace App\Http\Controllers;

use App\Mail\BookingConfirmationMail;
use App\Models\PaymentMethod;
use App\Models\ProductKamarKosan;
use App\Models\Tamu;
use App\Rules\TurnstileRule;
use App\Service\ProcessBookingDate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class TamuBookingController extends Controller
{
    protected $processBookingDates;

    public function __construct(ProcessBookingDate $processBookingDates)
    {
        $this->processBookingDates = $processBookingDates;
    }

    public function booking($product_kamar_kosan, Request $request)
    {
        $tenant = $request->user();
        abort_unless($tenant && $tenant->isTenant(), 403, 'Pemesanan hanya dapat dilakukan dengan akun penyewa.');

        $activeMethods = PaymentMethod::where('is_active', true)
            ->get()
            ->filter(fn ($method) => $method->type !== 'qris' || $method->qr_image_url !== null)
            ->values();
        $validCodes = $activeMethods->pluck('code')->toArray();

        // Saat pengelola belum mengatur metode pembayaran, izinkan pembayaran tunai saja.
        if (empty($validCodes)) {
            $validCodes = ['cash'];
        } else {
            if ($activeMethods->contains(fn($m) => $m->type !== 'cash') && !in_array('transfer', $validCodes)) {
                $validCodes[] = 'transfer';
            }
            if ($activeMethods->contains(fn($m) => $m->type === 'cash') && !in_array('cash', $validCodes)) {
                $validCodes[] = 'cash';
            }
        }

        $selectedCode = strtolower((string)$request->payment_method);
        $selectedMethod = $activeMethods->firstWhere('code', $selectedCode);
        $isCash = ($selectedMethod && $selectedMethod->type === 'cash') || $selectedCode === 'cash';

        $validationRules = [
            'start_date'        => 'required|date_format:Y-m-d|after_or_equal:today',
            'start_time'        => 'required|date_format:H:i',
            'notes'             => 'nullable|string|max:1000',
            'payment_method'    => ['required', 'string', Rule::in($validCodes)],
            'bulan'             => 'required|integer|min:1|max:12',
            'jam'               => 'nullable|integer|in:0',
            'hari'              => 'nullable|integer|in:0',
            'minggu'            => 'nullable|integer|in:0',
            'tahun'             => 'nullable|integer|in:0',
            'proof_of_transfer' => $isCash
                ? 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120'
                : 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ];

        if (config('services.turnstile.enabled', true)) {
            $validationRules['cf-turnstile-response'] = ['required', 'string', new TurnstileRule(false)];
        }

        $request->validate($validationRules, [
            'payment_method.in'                 => 'Metode pembayaran yang dipilih sedang tidak aktif atau tidak valid. Silakan pilih metode lain.',
            'proof_of_transfer.required'        => 'Lampiran foto bukti transfer/struk pembayaran wajib diunggah untuk metode transfer atau non-tunai.',
            'proof_of_transfer.required_unless' => 'Lampiran foto bukti transfer/struk pembayaran wajib diunggah untuk metode transfer atau non-tunai.',
            'cf-turnstile-response.required'    => 'Verifikasi keamanan bot wajib diselesaikan sebelum konfirmasi booking.',
        ]);

        try {
            $tamu = DB::transaction(function () use ($product_kamar_kosan, $request, $tenant) {
                // Kunci baris data kamar untuk mencegah race condition / double booking konkuren
                $kamar = ProductKamarKosan::with(['priceKamar', 'productKosan'])
                    ->where('id', $product_kamar_kosan)
                    ->whereHas('productKosan', function ($query) {
                        $primaryKosanId = \App\Models\ProductKosan::query()->orderBy('id')->value('id');
                        $query->where('id', $primaryKosanId);
                    })
                    ->lockForUpdate()
                    ->firstOrFail();

                // 1. Validasi ketersediaan jadwal kamar secara atomic di dalam lock
                $bookingDate = $this->processBookingDates->calculateBookingRange($kamar->id, $request);
                if (isset($bookingDate['status']) && $bookingDate['status'] === false) {
                    throw new \DomainException($bookingDate['message']);
                }

                // 2. Kalkulasi total harga resmi dari sisi backend (Anti Price Tampering)
                $serverCalculatedPrice = $this->processBookingDates->calculateBookingPrice($kamar, $request);
                if ($serverCalculatedPrice <= 0) {
                    throw new \DomainException('Total harga sewa kamar tidak valid (Rp 0). Pemesanan tidak dapat diproses.');
                }

                $data = [
                    'product_kamar_kosan_id' => $kamar->id,
                    'user_id'                => $tenant->id,
                    'name'                   => $tenant->name,
                    'telp'                   => $tenant->telp,
                    'email'                  => $tenant->email,
                    'notes'                  => $request->input('notes'),
                    'start_time'             => $request->start_time,
                    'start_date'             => $bookingDate['start'],
                    'end_date'               => $bookingDate['end'],
                    'payment_method'         => strtolower($request->payment_method),
                    'total_price'            => $serverCalculatedPrice,
                    'status'                 => 'pending',
                ];

                if ($request->hasFile('proof_of_transfer') && $request->file('proof_of_transfer')->isValid()) {
                    $path = $request->file('proof_of_transfer')->store('tamu/proof-of-transfer', 'local');
                    $data['proof_of_transfer'] = $path;
                }

                return Tamu::create($data);
            });
        } catch (\DomainException $e) {
            return back()->withInput()->with('failed', $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Error saat proses transaksi booking: ' . $e->getMessage());
            return back()->withInput()->with('failed', 'Terjadi kendala saat memproses booking Anda. Silakan coba beberapa saat lagi.');
        }

        // 3. Bersihkan cache ketersediaan beranda
        \Illuminate\Support\Facades\Cache::forget('home_kamar_list');
        \Illuminate\Support\Facades\Cache::forget('home_kosan_list');
        \Illuminate\Support\Facades\Cache::forget('home_frontend_payload');

        // 4. Kirim email tanda terima permohonan booking (tanpa lampiran PDF; PDF resmi dikirim saat disetujui)
        try {
            $tamu->load(['productKamarKosan.productKosan']);
            Mail::to($tamu->email)->send(new BookingConfirmationMail($tamu));
        } catch (\Exception $e) {
            Log::error('Gagal mengirim email konfirmasi booking awal: ' . $e->getMessage());
        }

        return redirect()->route('booking.success', $tamu->access_token)->with('success', 'Booking Berhasil! Simpan bukti reservasi ini.');
    }

    public function bookingSuccess(string $token)
    {
        $tamu = Tamu::where('access_token', $token)->firstOrFail();
        $tamu->load(['productKamarKosan.productKosan', 'productKamarKosan.priceKamar', 'productKamarKosan.productKamarImageKosan']);
        return view('frontend.kosan.kamar.booking-success', compact('tamu'));
    }

    public function downloadInvoice(string $token)
    {
        $tamu = Tamu::where('access_token', $token)->firstOrFail();
        $tamu->load(['productKamarKosan.productKosan']);
        $pdf = Pdf::loadView('pdf.booking_invoice', compact('tamu'));
        $filename = 'Invoice-Booking-' . str_pad($tamu->id, 5, '0', STR_PAD_LEFT) . '.pdf';
        return $pdf->download($filename);
    }
}
