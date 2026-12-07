<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pemesanan - KosKu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('kosku-mark.svg') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-[#f4f6ff] text-[#142451] antialiased">
    @include('frontend.tenant.partials.navbar')

    <main class="mx-auto min-h-[65vh] max-w-5xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-[.18em] text-[#3157e7]">Akun penyewa</p>
                <h1 class="mt-2 text-3xl font-black sm:text-4xl">Riwayat pemesanan</h1>
                <p class="mt-2 text-sm text-slate-600">Pantau status, rincian, dan invoice pemesanan Anda.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('tenant.dashboard') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-[#f7f8ff]">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke akun
                </a>
                <a href="{{ route('tenant.dashboard') }}#kamar-tersedia" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#3157e7] px-4 py-3 text-sm font-extrabold text-white transition hover:bg-[#2445c8]">
                    <i class="fa-solid fa-bed"></i> Pesan kamar
                </a>
            </div>
        </div>

        <section aria-label="Daftar pemesanan" class="mt-8">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-lg font-black">Semua pemesanan</h2>
                <span class="rounded-full bg-[#edf1ff] px-3 py-1 text-sm font-bold text-[#3157e7]">{{ $bookings->total() }} pemesanan</span>
            </div>

            @forelse ($bookings as $booking)
                @php
                    $statusLabels = [
                        'pending' => 'Menunggu verifikasi',
                        'approved' => 'Disetujui',
                        'reject' => 'Ditolak',
                    ];
                    $statusClasses = [
                        'pending' => 'bg-amber-100 text-amber-900',
                        'approved' => 'bg-[#edf1ff] text-[#3157e7]',
                        'reject' => 'bg-red-100 text-red-800',
                    ];
                @endphp
                <details class="group mt-3 rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <summary class="grid cursor-pointer list-none grid-cols-[1fr_auto] items-center gap-x-4 gap-y-3 p-4 marker:hidden sm:grid-cols-[1.4fr_1fr_auto_auto] sm:gap-6 sm:px-5">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Pemesanan #{{ str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT) }}</p>
                            <h3 class="mt-0.5 truncate text-base font-black">{{ $booking->productKamarKosan?->room ?? 'Kamar tidak tersedia' }}</h3>
                            <p class="truncate text-xs text-slate-600">{{ $booking->productKamarKosan?->productKosan?->title ?? 'KosKu' }}</p>
                        </div>
                        <div class="text-right sm:text-left">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Masa sewa</p>
                            <p class="mt-0.5 text-xs font-semibold sm:text-sm">{{ $booking->start_date?->translatedFormat('d M Y') ?? '—' }} – {{ $booking->end_date?->translatedFormat('d M Y') ?? '—' }}</p>
                        </div>
                        <div class="text-right sm:text-left">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Total</p>
                            <p class="mt-0.5 text-sm font-black text-[#3157e7]">Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</p>
                        </div>
                        <div class="col-span-2 flex items-center justify-between gap-3 sm:col-span-1 sm:justify-end">
                            <span class="inline-flex w-fit rounded-full px-3 py-1.5 text-xs font-extrabold {{ $statusClasses[$booking->status] ?? 'bg-stone-100 text-slate-700' }}">
                                {{ $statusLabels[$booking->status] ?? ucfirst($booking->status) }}
                            </span>
                            <i class="fa-solid fa-chevron-down text-xs text-slate-500 transition-transform group-open:rotate-180" aria-hidden="true"></i>
                        </div>
                    </summary>
                    <div class="border-t border-slate-100 px-4 pb-4 pt-3 sm:px-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Metode pembayaran</p>
                                <p class="mt-1 text-sm font-semibold">{{ strtoupper($booking->payment_method ?: '—') }}</p>
                            </div>
                            @if ($booking->status === 'reject' && $booking->rejection_reason)
                                <p class="min-w-[min(100%,24rem)] flex-1 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">
                                    <span class="font-bold">Catatan pengelola:</span> {{ $booking->rejection_reason }}
                                </p>
                            @endif
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ route('booking.success', $booking->access_token) }}" class="inline-flex items-center gap-2 rounded-lg border border-[#dbe2ff] px-3.5 py-2 text-sm font-bold text-[#3157e7] transition hover:bg-[#edf1ff]">
                                <i class="fa-regular fa-eye"></i> Detail pemesanan
                            </a>
                            <a href="{{ route('booking.download.invoice', $booking->access_token) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3.5 py-2 text-sm font-bold text-slate-700 transition hover:bg-[#f7f8ff]">
                                <i class="fa-regular fa-file-pdf"></i> Unduh invoice
                            </a>
                        </div>
                    </div>
                </details>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-12 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#edf1ff] text-[#3157e7]">
                        <i class="fa-regular fa-calendar"></i>
                    </span>
                    <h3 class="mt-4 text-lg font-black">Belum ada pemesanan</h3>
                    <p class="mt-2 text-sm text-slate-600">Pemesanan yang Anda buat akan muncul di halaman ini.</p>
                </div>
            @endforelse

            @if ($bookings->hasPages())
                <div class="mt-6 flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-slate-600">
                        Menampilkan {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} dari {{ $bookings->total() }} pemesanan
                    </p>
                    <nav aria-label="Navigasi halaman riwayat pemesanan">
                        {{ $bookings->onEachSide(1)->links() }}
                    </nav>
                </div>
            @endif
        </section>
    </main>

    @include('frontend.tenant.partials.footer')
</body>
</html>

