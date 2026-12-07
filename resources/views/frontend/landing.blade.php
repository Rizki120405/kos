<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Lihat pilihan kamar, fasilitas, harga, dan ketersediaan di {{ $kosan?->title ?? 'KosKu' }}. Pesan kamar secara online.">
    <title>{{ $kosan?->title ?? 'KosKu' }} — Kost nyaman, pesan online</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ asset('kosku-mark.svg') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-white text-[#142451] antialiased">
    @php
        $isTenant = auth()->check() && auth()->user()->isTenant();
        $accountUrl = $isTenant ? route('tenant.dashboard') : route('tenant.register');
        $whatsappNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp_number'));
        if (str_starts_with($whatsappNumber, '0')) {
            $whatsappNumber = '62' . substr($whatsappNumber, 1);
        } elseif (str_starts_with($whatsappNumber, '8')) {
            $whatsappNumber = '62' . $whatsappNumber;
        }
        $monthlyPrices = $kamarList->map(fn ($room) => $room->finalPriceForCategory('bulan'))->filter();
        $minimumPrice = $monthlyPrices->min();
        $roomTypes = [
            'besar' => $kamarList->filter(fn ($room) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($room->room), 'besar')),
            'kecil' => $kamarList->filter(fn ($room) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($room->room), 'kecil')),
        ];
        $facilities = array_values(array_filter(array_map('trim', explode(',', $kosan?->fasilitas ?? ''))));
        $locationUrl = $kosan?->gmaps;
        if ($locationUrl && str_contains($locationUrl, '<iframe') && preg_match('/src=["\']([^"\']+)["\']/', $locationUrl, $mapMatch)) {
            $locationUrl = $mapMatch[1];
        }
        if ($locationUrl && !filter_var($locationUrl, FILTER_VALIDATE_URL)) $locationUrl = null;
    @endphp

    <header class="sticky top-0 z-40 border-b border-slate-100 bg-white/95 backdrop-blur">
        <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:h-[72px] sm:px-6" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="KosKu, beranda">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-[#3157e7] to-[#ec5aa3] p-2 shadow-sm">
                    <img src="{{ asset('kosku-mark.svg') }}" alt="" class="h-full w-full object-contain brightness-0 invert">
                </span>
                <span class="text-lg font-black tracking-tight">KosKu</span>
            </a>
            <div class="flex items-center gap-2 sm:gap-7">
                <a href="#fasilitas" class="hidden text-sm font-semibold text-slate-700 transition hover:text-[#3157e7] sm:inline">Fasilitas</a>
                @if ($whatsappNumber !== '')
                    <a href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener noreferrer" class="hidden rounded-xl border border-emerald-200 px-3 py-2 text-sm font-bold text-emerald-700 transition hover:bg-emerald-50 sm:inline-flex">WhatsApp</a>
                @endif
                <a href="{{ $isTenant ? route('tenant.dashboard') : route('login') }}" class="px-2 py-2 text-sm font-semibold text-slate-700 transition hover:text-[#3157e7]">{{ $isTenant ? 'Akun saya' : 'Masuk' }}</a>
                @unless($isTenant)
                    <a href="{{ route('tenant.register') }}" class="rounded-xl bg-[#3157e7] px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#2445c8]">Daftar</a>
                @endunless
            </div>
        </nav>
    </header>

    @if (session('success'))
        <div role="status" class="mx-auto mt-4 max-w-6xl px-4 sm:px-6">
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
        </div>
    @endif

    @if ($kosan)
        <main>
            <section class="relative overflow-hidden">
                <div class="pointer-events-none absolute -right-16 top-12 h-72 w-72 rounded-full bg-[#3157e7] sm:right-[8%] sm:h-96 sm:w-96"></div>
                <div class="pointer-events-none absolute right-4 top-48 h-44 w-44 rounded-full bg-[#ef5aa3] sm:right-[5%] sm:top-64 sm:h-64 sm:w-64"></div>
                <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[1.05fr_.95fr] lg:py-24">
                    <div class="relative z-10 max-w-2xl">
                        <span class="inline-flex rounded-full bg-pink-50 px-3.5 py-2 text-xs font-extrabold text-[#c6337c]">Kost khusus putri</span>
                        <h1 class="mt-5 text-5xl font-black leading-[.98] tracking-tight sm:text-6xl lg:text-7xl">
                            <span class="text-[#3157e7]">Kos putri</span><br>
                            <span class="text-[#ef5aa3]">yang nyaman.</span>
                        </h1>
                        <p class="mt-5 max-w-xl text-base leading-7 text-slate-600 sm:text-lg">
                            {{ \Illuminate\Support\Str::limit(strip_tags($kosan->description ?: 'Pilih kamar yang sesuai, cek fasilitas dan harga dengan jelas, lalu pesan dengan mudah.'), 180) }}
                        </p>
                        <p class="mt-4 flex items-start gap-2 text-sm leading-6 text-slate-600">
                            <i class="fa-solid fa-location-dot mt-1 text-[#ef5aa3]"></i>
                            <span>{{ $kosan->wilayah ?: 'Lokasi kost tersedia setelah Anda memilih kamar.' }}</span>
                        </p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <a href="#pilih-kamar" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#ef5aa3] px-5 py-3.5 text-sm font-extrabold text-[#371b37] shadow-md shadow-pink-200 transition hover:bg-[#e94a97]">Pilih kamar <i class="fa-solid fa-arrow-right"></i></a>
                            <a href="#fasilitas" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3.5 text-sm font-bold text-slate-800 transition hover:border-[#3157e7] hover:text-[#3157e7]">Lihat fasilitas</a>
                        </div>
                    </div>

                    <div class="relative z-10 flex min-h-[300px] items-center justify-center sm:min-h-[390px]">
                        <div class="relative flex h-56 w-56 items-center justify-center rounded-full bg-[#3157e7] text-white shadow-xl shadow-blue-200 sm:h-72 sm:w-72">
                            <i class="fa-solid fa-house-chimney-window text-8xl sm:text-9xl" aria-hidden="true"></i>
                            <div class="absolute -right-6 top-8 rounded-2xl bg-white px-4 py-3 text-center shadow-lg">
                                <span class="block text-xl font-black text-[#3157e7]">{{ $kamarList->count() }}</span>
                                <span class="text-xs font-bold text-slate-600">kamar</span>
                            </div>
                            <div class="absolute -bottom-1 -left-8 rounded-2xl bg-white px-4 py-3 shadow-lg">
                                <span class="block text-xs font-semibold text-slate-500">Mulai dari</span>
                                <span class="text-lg font-black text-[#3157e7]">{{ $minimumPrice ? 'Rp ' . number_format($minimumPrice, 0, ',', '.') : 'Hubungi kami' }}</span>
                                @if($minimumPrice)<span class="block text-xs font-semibold text-slate-500">per bulan</span>@endif
                            </div>
                        </div>
                        <span class="absolute bottom-3 right-3 h-20 w-20 rounded-full bg-[#ef5aa3] sm:bottom-4 sm:right-5 sm:h-28 sm:w-28" aria-hidden="true"></span>
                    </div>
                </div>
            </section>

            <section id="pilih-kamar" class="scroll-mt-24 bg-[#f5f7ff] py-14 sm:py-16">
                <div class="mx-auto max-w-6xl px-4 sm:px-6">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-xs font-black uppercase tracking-[.18em] text-[#3157e7]">Pilihan kamar</p>
                            <h2 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Pilih kamarmu</h2>
                        </div>
                        <p class="max-w-md text-sm leading-6 text-slate-600">Tersedia {{ $kamarList->count() }} unit. Harga paket ditampilkan sebelum Anda mengirim pemesanan.</p>
                    </div>

                    <div class="mt-7 grid gap-4">
                        @foreach($roomTypes as $type => $rooms)
                            @php
                                $prices = $rooms->map(fn ($room) => $room->finalPriceForCategory('bulan'))->filter();
                                $available = $rooms->filter(fn ($room) => $room->room_status === 'kosong')->count();
                                $capacity = $rooms->count();
                                $availabilityPercent = $capacity > 0 ? round(($available / $capacity) * 100) : 0;
                                $firstRoom = $rooms->first();
                            @endphp
                            @if($capacity)
                                <a href="{{ route('kosan.detail', $kosan->slug) }}#kamar-tersedia" class="grid gap-3 rounded-2xl border border-transparent {{ $type === 'besar' ? 'bg-[#edf1ff]' : 'bg-[#fff0f7]' }} p-5 transition hover:border-[#3157e7]/20 sm:grid-cols-[1.1fr_1.4fr_auto] sm:items-center sm:gap-6 sm:px-6">
                                    <div>
                                        <h3 class="text-lg font-black">Kamar {{ ucfirst($type) }}</h3>
                                        <p class="mt-1 text-xs text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($firstRoom?->description ?: $firstRoom?->fasilitas ?: 'Fasilitas nyaman untuk kebutuhan harian.'), 85) }}</p>
                                    </div>
                                    <div>
                                        <div class="h-2.5 overflow-hidden rounded-full bg-white/90">
                                            <span class="block h-full rounded-full {{ $type === 'besar' ? 'bg-[#3157e7]' : 'bg-[#ef5aa3]' }}" style="width: {{ $availabilityPercent }}%"></span>
                                        </div>
                                        <p class="mt-1.5 text-xs font-semibold text-slate-600">{{ $available }} dari {{ $capacity }} kamar tersedia</p>
                                    </div>
                                    <div class="sm:text-right">
                                        @if($prices->isNotEmpty())
                                            <span class="block text-lg font-black">Rp {{ number_format($prices->min(), 0, ',', '.') }}–{{ number_format($prices->max(), 0, ',', '.') }}</span>
                                            <span class="text-xs font-medium text-slate-600">per bulan</span>
                                        @else
                                            <span class="text-sm font-bold text-slate-600">Tanya harga ke pengelola</span>
                                        @endif
                                    </div>
                                </a>
                            @endif
                        @endforeach
                    </div>
                    <p class="mt-4 text-xs text-slate-500">Pemesanan dilakukan dari akun penyewa setelah Anda mendaftar atau masuk.</p>
                </div>
            </section>

            <section id="fasilitas" class="scroll-mt-24 mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-16">
                <div class="mb-7">
                    <p class="text-xs font-black uppercase tracking-[.18em] text-[#3157e7]">Fasilitas</p>
                    <h2 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Fasilitas kost</h2>
                </div>
                @if(count($facilities))
                    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($facilities as $index => $facility)
                            <li class="flex min-h-16 items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 shadow-sm">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $index % 2 === 0 ? 'bg-[#edf1ff] text-[#3157e7]' : 'bg-[#fff0f7] text-[#d8438a]' }}"><i class="fa-solid fa-check"></i></span>
                                <span class="text-sm font-bold text-slate-800">{{ $facility }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="rounded-2xl border border-dashed border-slate-300 px-5 py-8 text-sm text-slate-500">Informasi fasilitas akan segera diperbarui.</p>
                @endif
            </section>

            <section class="mx-auto max-w-6xl px-4 pb-14 sm:px-6 sm:pb-16">
                <div class="flex flex-col gap-5 rounded-3xl bg-[#3157e7] p-6 text-white sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div>
                        <h2 class="text-2xl font-black sm:text-3xl">Siap pindah?</h2>
                        <p class="mt-2 max-w-xl text-sm leading-6 text-white/80">Buat akun untuk memilih kamar dan mengajukan pemesanan. Ada pertanyaan? Hubungi pengelola.</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-3">
                        <a href="{{ $accountUrl }}" class="rounded-xl bg-[#ef5aa3] px-5 py-3 text-sm font-extrabold text-[#371b37] transition hover:bg-[#f47ab4]">{{ $isTenant ? 'Pilih kamar' : 'Buat akun' }}</a>
                        @if($locationUrl)
                            <a href="{{ $locationUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-xl border border-white/50 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">Lihat lokasi</a>
                        @endif
                    </div>
                </div>
            </section>
        </main>
    @else
        <main class="mx-auto max-w-3xl px-4 py-24 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-[#edf1ff] text-[#3157e7]"><i class="fa-solid fa-house text-2xl"></i></span>
            <h1 class="mt-6 text-3xl font-black">Informasi kost sedang disiapkan</h1>
            <p class="mt-3 text-slate-600">Belum ada kost aktif. Silakan hubungi pengelola untuk informasi lebih lanjut.</p>
        </main>
    @endif

    <footer class="border-t border-slate-100 py-6 text-center text-xs font-medium text-slate-500">
        @if(isset($globalSosmed) && $globalSosmed->isNotEmpty())
            <div class="mb-4 flex flex-wrap items-center justify-center gap-3" aria-label="Sosial media KosKu">
                @foreach($globalSosmed as $social)
                    @php
                        $platform = strtolower(trim($social->title ?? ''));
                        $icon = match(true) {
                            str_contains($platform, 'instagram'), $platform === 'ig' => 'fa-instagram',
                            str_contains($platform, 'facebook'), $platform === 'fb' => 'fa-facebook-f',
                            str_contains($platform, 'youtube') => 'fa-youtube',
                            str_contains($platform, 'tiktok') => 'fa-tiktok',
                            str_contains($platform, 'whatsapp'), $platform === 'wa' => 'fa-whatsapp',
                            default => 'fa-globe',
                        };
                        $prefix = $icon === 'fa-globe' ? 'fa-solid' : 'fa-brands';
                    @endphp
                    <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social->title }}" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 transition hover:border-[#3157e7] hover:text-[#3157e7]">
                        <i class="{{ $prefix }} {{ $icon }}" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        @endif
        © {{ date('Y') }} KosKu{{ $kosan?->wilayah ? ' · ' . $kosan->wilayah : '' }}
    </footer>
</body>
</html>
