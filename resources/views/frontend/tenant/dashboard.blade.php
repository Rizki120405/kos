<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Saya - KosKu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('kosku-mark.svg') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="tenant-page min-h-screen bg-[#f4f6ff] text-[#142451] antialiased">
    @include('frontend.tenant.partials.navbar')

    <main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        @if (session('success'))
            <div role="status" class="mb-6 rounded-xl border border-[#dbe2ff] bg-[#edf1ff] px-4 py-3 text-sm font-semibold text-[#3157e7]">
                {{ session('success') }}
            </div>
        @endif

        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-[.18em] text-[#3157e7]">Akun penyewa</p>
                <h1 class="mt-2 text-3xl font-black sm:text-4xl">Halo, {{ $tenant->name }}</h1>
                <p class="mt-2 text-sm text-slate-600">Lihat informasi akun dan status pemesanan kamar Anda.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="#kamar-tersedia" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#3157e7] px-5 py-3 text-sm font-extrabold text-white no-underline transition hover:bg-[#2445c8]"><i class="fa-solid fa-bed"></i> Pesan kamar</a>
                <a href="{{ route('tenant.history') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#dbe2ff] bg-white px-5 py-3 text-sm font-extrabold text-[#3157e7] no-underline transition hover:bg-[#edf1ff]"><i class="fa-regular fa-clock"></i> Riwayat <span class="rounded-full bg-[#edf1ff] px-2 py-0.5 text-xs">{{ $bookingCount }}</span></a>
            </div>
        </div>

        <section aria-labelledby="account-heading" class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h2 id="account-heading" class="text-lg font-black">Informasi akun</h2>
            <dl class="mt-5 grid gap-5 sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Nama</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $tenant->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Email</dt>
                    <dd class="mt-1 break-all text-sm font-semibold">{{ $tenant->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Nomor WhatsApp</dt>
                    <dd class="mt-1 text-sm font-semibold">{{ $tenant->telp ?: 'Belum diisi' }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="my-bookings-heading" class="mt-8">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-black uppercase tracking-[.18em] text-[#3157e7]">Aktivitas akun</p>
                    <h2 id="my-bookings-heading" class="mt-1 text-xl font-black">Pemesanan saya</h2>
                </div>
                <a href="{{ route('tenant.history') }}" class="text-sm font-bold text-[#3157e7] hover:underline">Lihat semua riwayat</a>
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
                <article class="mt-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Pemesanan #{{ str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT) }}</p>
                            <h3 class="mt-1 truncate font-black">{{ $booking->productKamarKosan?->room ?? 'Kamar tidak tersedia' }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $booking->productKamarKosan?->productKosan?->title ?? 'KosKu' }} · {{ $booking->start_date?->translatedFormat('d M Y') ?? '—' }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="inline-flex rounded-full px-3 py-1.5 text-xs font-extrabold {{ $statusClasses[$booking->status] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $statusLabels[$booking->status] ?? ucfirst($booking->status) }}
                            </span>
                            <span class="text-sm font-black text-[#3157e7]">Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ route('booking.success', $booking->access_token) }}" class="rounded-lg border border-[#dbe2ff] px-3 py-2 text-sm font-bold text-[#3157e7]">Detail pemesanan</a>
                        <a href="{{ route('booking.download.invoice', $booking->access_token) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-bold text-slate-700">Unduh invoice</a>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-6 text-sm text-slate-600">
                    Belum ada pemesanan. Pilihan kamar tersedia di bagian bawah halaman ini.
                </div>
            @endforelse
        </section>



        <section id="kamar-tersedia" aria-labelledby="available-rooms-heading" class="mt-10 scroll-mt-24">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-black uppercase tracking-[.18em] text-[#3157e7]">Pemesanan</p>
                    <h2 id="available-rooms-heading" class="mt-2 text-2xl font-black">Pilih kamar</h2>
                </div>
                <p class="max-w-md text-sm leading-6 text-slate-600">Ajukan pemesanan langsung dari dashboard member. Kamar penuh tidak dapat dipesan.</p>
            </div>

            @if ($rooms->isEmpty())
                <div class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-10 text-center">
                    <i class="fa-solid fa-bed text-3xl text-stone-400"></i>
                    <h3 class="mt-3 font-black">Belum ada kamar tersedia</h3>
                    <p class="mt-1 text-sm text-slate-600">Silakan hubungi pengelola kost untuk informasi lebih lanjut.</p>
                </div>
            @else
                <div class="mt-5 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @php
                        $referenceImageOptions = [
                            'besar' => [
                                'images/kamar/besar-01.jpg',
                                'images/kamar/besar-02.jpg',
                                'images/kamar/besar-03.jpg',
                                'images/kamar/besar-04.jpg',
                                'images/kamar/besar-05.jpg',
                                'images/kamar/besar-06.jpg',
                                'images/kamar/besar-07.webp',
                                'images/kamar/besar-08.jpg',
                            ],
                            'kecil' => [
                                'images/kamar/kecil-01.jpg',
                                'images/kamar/kecil-02.jpg',
                                'images/kamar/kecil-03.jpg',
                                'images/kamar/kecil-04.jpg',
                                'images/kamar/kecil-05.jpg',
                                'images/kamar/kecil-06.webp',
                            ],
                        ];
                        $referenceImageIndexes = ['besar' => 0, 'kecil' => 0];
                        $usedRoomImageSources = [];
                    @endphp
                    @foreach ($rooms as $room)
                        @php
                            $roomImage = $room->primary_image;
                            $roomImageSource = $roomImage ? asset('storage/' . $roomImage->image) : null;
                            if ($roomImageSource && in_array($roomImageSource, $usedRoomImageSources, true)) {
                                $roomImageSource = null;
                            }
                            if ($roomImageSource) {
                                $usedRoomImageSources[] = $roomImageSource;
                            }
                            $imageType = \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($room->room), 'besar') ? 'besar' : 'kecil';
                            $imageOptions = $referenceImageOptions[$imageType];
                            $referenceImage = $imageOptions[$referenceImageIndexes[$imageType]] ?? null;
                            if (!$roomImageSource) {
                                if ($referenceImage) {
                                    $usedRoomImageSources[] = asset($referenceImage);
                                }
                                $referenceImageIndexes[$imageType]++;
                            }
                            $monthlyPrice = $room->finalPriceForCategory('bulan');
                            $semesterPrice = $room->finalPriceForCategory('6bulan');
                            $yearlyPrice = $room->finalPriceForCategory('tahun');
                            $roomStatus = $room->room_status;
                            $isAvailable = $roomStatus === 'kosong' && $monthlyPrice;
                            $pendingBooking = $room->pending_tenant;
                            $statusLabel = $isAvailable
                                ? 'Tersedia'
                                : ($roomStatus === 'kosong' && !$monthlyPrice
                                    ? 'Harga belum tersedia'
                                    : ($roomStatus === 'pending'
                                        ? ($pendingBooking?->proof_of_transfer ? 'Menunggu verifikasi' : 'Menunggu pembayaran')
                                        : 'Penuh'));
                        @endphp
                        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                            <div class="relative h-44 overflow-hidden bg-[#e8ecfb]">
                                @if ($roomImageSource)
                                    <img src="{{ $roomImageSource }}" alt="Kamar {{ $room->room }}" loading="lazy" class="room-unit-image w-full">
                                @elseif ($referenceImage)
                                    <img src="{{ asset($referenceImage) }}" alt="Foto referensi {{ strtolower($room->room) }}" loading="lazy" class="room-unit-image w-full">
                                @else
                                    <div class="flex h-full flex-col items-center justify-center gap-2 text-slate-500">
                                        <i class="fa-solid fa-bed text-3xl"></i>
                                        <span class="text-xs font-semibold">Foto kamar belum tersedia</span>
                                    </div>
                                @endif
                                <span class="absolute left-4 top-4 rounded-full px-3 py-1.5 text-xs font-extrabold {{ $isAvailable ? 'bg-emerald-600 text-white' : ($roomStatus === 'pending' ? 'bg-amber-100 text-amber-900' : 'bg-red-100 text-red-800') }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>
                            <div class="p-5">
                                <h3 class="text-lg font-black">{{ $room->room }}</h3>
                                <p class="mt-1 text-sm text-slate-600">{{ $room->productKosan?->title ?? 'KosKu' }}</p>
                                <p class="mt-2 min-h-10 text-sm leading-5 text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($room->description ?: $room->fasilitas ?: 'Kamar nyaman'), 90) }}</p>
                                <div class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-[#f7f8ff] p-3 text-center">
                                    <div>
                                        <span class="block text-[10px] font-semibold text-slate-500">1 bulan</span>
                                        <span class="mt-1 block text-xs font-black text-[#142451]">{{ $monthlyPrice ? 'Rp ' . number_format($monthlyPrice, 0, ',', '.') : 'Hubungi kami' }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] font-semibold text-slate-500">6 bulan</span>
                                        <span class="mt-1 block text-xs font-black text-[#142451]">{{ $semesterPrice ? 'Rp ' . number_format($semesterPrice, 0, ',', '.') : '—' }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] font-semibold text-slate-500">1 tahun</span>
                                        <span class="mt-1 block text-xs font-black text-[#142451]">{{ $yearlyPrice ? 'Rp ' . number_format($yearlyPrice, 0, ',', '.') : '—' }}</span>
                                    </div>
                                </div>
                                @if ($isAvailable)
                                    <a href="{{ route('form.booking.kamar', $room->id) }}" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-[#3157e7] px-5 py-3 font-extrabold text-white transition hover:bg-[#2445c8]">
                                        Pesan kamar <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                @else
                                    <button type="button" disabled class="mt-5 w-full cursor-not-allowed rounded-xl bg-stone-200 px-5 py-3 font-bold text-slate-500">
                                        {{ $roomStatus === 'pending' ? 'Sedang diproses' : ($monthlyPrice ? 'Kamar penuh' : 'Hubungi pengelola') }}
                                    </button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>


    </main>

    @include('frontend.tenant.partials.footer')
</body>
</html>

