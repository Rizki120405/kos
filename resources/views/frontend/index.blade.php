<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ $kosan ? 'Lihat fasilitas, harga, dan ketersediaan kamar di ' . $kosan->title . '. Buat akun dan pesan kamar secara online.' : 'Informasi kost dan pemesanan kamar online.' }}">
    <title>KosKu{{ $kosan ? ' | ' . $kosan->title : '' }} — Kost Nyaman, Pesan Online</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('kosku-mark.svg') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-[#fff9f1] text-[#38251a] antialiased">
    @include('frontend.navbar')

    @if (session('success'))
        <div role="status" class="mx-auto mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
        </div>
    @endif

    @if ($kosan)
        @php
            $cover = $kosan->productImageKosan->first();
            $monthlyPrices = $kamarList->map(fn ($room) => $room->finalPriceForCategory('bulan'))->filter();
            $minimumPrice = $monthlyPrices->min();
            $minimumSemesterPrice = $kamarList->map(fn ($room) => $room->finalPriceForCategory('6bulan'))->filter()->min();
            $minimumYearlyPrice = $kamarList->map(fn ($room) => $room->finalPriceForCategory('tahun'))->filter()->min();
            $facilities = array_filter(array_map('trim', explode(',', $kosan->fasilitas ?? '')));
            $availableCount = $kamarList->filter(fn ($room) => $room->room_status === 'kosong')->count();
            $roomTypeSummary = [
                'besar' => $kamarList->filter(fn ($room) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($room->room), 'besar')),
                'kecil' => $kamarList->filter(fn ($room) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($room->room), 'kecil')),
            ];
        @endphp

        <main>
            <section class="relative isolate overflow-hidden bg-[#163d33] text-white">
                @if ($cover)
                    <img
                        src="{{ asset('storage/' . $cover->image) }}"
                        alt="{{ $kosan->title }}"
                        class="absolute inset-0 -z-20 h-full w-full object-cover opacity-30"
                    >
                @endif
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#163d33] via-[#163d33]/90 to-[#163d33]/55"></div>
                <div class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.25fr_.75fr] lg:items-center lg:px-8 lg:py-28">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-xs font-bold uppercase tracking-wider text-emerald-100">
                            <i class="fa-solid fa-house"></i> Satu kost, pilihan kamar untukmu
                        </span>
                        <h1 class="mt-6 max-w-3xl text-4xl font-black leading-tight sm:text-5xl lg:text-6xl">{{ $kosan->title }}</h1>
                        <p class="mt-5 flex items-center gap-2 text-sm text-white/80 sm:text-base">
                            <i class="fa-solid fa-location-dot text-amber-300"></i>
                            {{ $kosan->wilayah ?: 'Lokasi kost' }}
                        </p>
                        <p class="mt-5 max-w-2xl text-sm leading-7 text-white/75 sm:text-base">
                            {{ \Illuminate\Support\Str::limit(strip_tags($kosan->description ?: 'Temukan kamar yang sesuai, cek fasilitas dan ketersediaannya, lalu lakukan pemesanan dengan mudah.'), 260) }}
                        </p>
                        <a href="#tentang" class="mt-8 inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-6 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-emerald-950/20 transition hover:bg-emerald-400">
                            Lihat fasilitas <i class="fa-solid fa-arrow-down"></i>
                        </a>
                    </div>

                    <div class="rounded-3xl border border-white/15 bg-white/10 p-6 shadow-2xl backdrop-blur-md sm:p-8">
                        <p class="text-sm font-bold text-emerald-100">Informasi kost</p>
                        <div class="mt-5 grid grid-cols-2 gap-4">
                            <div class="rounded-2xl bg-black/15 p-4">
                                <p class="text-xs text-white/65">Kamar tersedia</p>
                                <p class="mt-2 text-2xl font-black">{{ $availableCount }} <span class="text-sm font-semibold">kamar</span></p>
                            </div>
                            <div class="rounded-2xl bg-black/15 p-4">
                                <p class="text-xs text-white/65">Harga mulai</p>
                                <p class="mt-2 text-xl font-black">{{ $minimumPrice ? 'Rp ' . number_format($minimumPrice, 0, ',', '.') : 'Hubungi kami' }}</p>
                                @if ($minimumPrice)<p class="text-xs text-white/65">per bulan</p>@endif
                            </div>
                        </div>
                        <div class="mt-3 grid grid-cols-3 gap-2" aria-label="Harga mulai berdasarkan paket sewa">
                            <div class="rounded-xl bg-black/15 p-3">
                                <p class="text-[11px] text-white/65">1 bulan</p>
                                <p class="mt-1 text-sm font-black">{{ $minimumPrice ? 'Rp ' . number_format($minimumPrice, 0, ',', '.') : 'Hubungi kami' }}</p>
                            </div>
                            <div class="rounded-xl bg-black/15 p-3">
                                <p class="text-[11px] text-white/65">6 bulan</p>
                                <p class="mt-1 text-sm font-black">{{ $minimumSemesterPrice ? 'Rp ' . number_format($minimumSemesterPrice, 0, ',', '.') : 'Hubungi kami' }}</p>
                            </div>
                            <div class="rounded-xl bg-black/15 p-3">
                                <p class="text-[11px] text-white/65">1 tahun</p>
                                <p class="mt-1 text-sm font-black">{{ $minimumYearlyPrice ? 'Rp ' . number_format($minimumYearlyPrice, 0, ',', '.') : 'Hubungi kami' }}</p>
                            </div>
                        </div>
                        <p class="mt-5 text-xs leading-5 text-white/70">
                            Kamar besar: {{ $roomTypeSummary['besar']->filter(fn ($room) => $room->room_status === 'kosong')->count() }}/{{ $roomTypeSummary['besar']->count() }} unit tersedia
                            <span class="mx-1">·</span>
                            Kamar kecil: {{ $roomTypeSummary['kecil']->filter(fn ($room) => $room->room_status === 'kosong')->count() }}/{{ $roomTypeSummary['kecil']->count() }} unit tersedia.
                            Pemesanan kamar tersedia melalui dashboard member.
                        </p>
                    </div>
                </div>
            </section>

            <section id="tentang" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
                <div class="grid gap-10 lg:grid-cols-[.8fr_1.2fr]">
                    <div>
                        <p class="text-xs font-black uppercase tracking-[.18em] text-emerald-700">Tentang kost</p>
                        <h2 class="mt-3 text-3xl font-black sm:text-4xl">Nyaman untuk jadi tempat pulang.</h2>
                        <p class="mt-4 whitespace-pre-line text-sm leading-7 text-stone-600">{{ $kosan->description ?: 'Lihat pilihan kamar, fasilitas, dan harga yang tersedia di satu tempat.' }}</p>
                        @if ($kosan->gmaps)
                            @php
                                $mapUrl = $kosan->gmaps;
                                if (str_contains($mapUrl, '<iframe') && preg_match('/src=["\']([^"\']+)["\']/', $mapUrl, $matches)) {
                                    $mapUrl = $matches[1];
                                }
                            @endphp
                            @if (filter_var($mapUrl, FILTER_VALIDATE_URL))
                                <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-emerald-700 hover:underline">
                                    <i class="fa-solid fa-map-location-dot"></i> Buka lokasi kost
                                </a>
                            @endif
                        @endif
                    </div>

                    <div>
                        <h2 class="text-xl font-black">Fasilitas kost</h2>
                        @if (count($facilities))
                            <ul class="mt-5 grid gap-3 sm:grid-cols-2">
                                @foreach ($facilities as $facility)
                                    <li class="flex items-center gap-3 rounded-xl border border-[#eee2d5] bg-white px-4 py-3 text-sm font-semibold">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700"><i class="fa-solid fa-check"></i></span>
                                        {{ $facility }}
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-3 text-sm text-stone-500">Informasi fasilitas akan segera diperbarui.</p>
                        @endif
                    </div>
                </div>
            </section>

        </main>
    @else
        <main class="mx-auto max-w-3xl px-4 py-24 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700"><i class="fa-solid fa-house text-2xl"></i></span>
            <h1 class="mt-6 text-3xl font-black">Informasi kost sedang disiapkan</h1>
            <p class="mt-3 text-stone-600">Belum ada kost aktif. Silakan hubungi pengelola untuk mendapatkan informasi lebih lanjut.</p>
        </main>
    @endif

    @include('frontend.footer')
</body>
</html>
