@php
    $tenantContact = null;
    if (isset($globalSosmed)) {
        $tenantWhatsapp = $globalSosmed->first(function ($social) {
            $title = strtolower($social->title ?? '');
            $url = strtolower($social->url ?? '');
            return str_contains($title, 'whatsapp') || str_contains($url, 'wa.me');
        });
        $tenantContact = $tenantWhatsapp?->url;
    }
    if (!$tenantContact && config('services.whatsapp_number')) {
        $tenantContact = 'https://wa.me/' . preg_replace('/[^0-9]/', '', config('services.whatsapp_number'));
    }
@endphp
<header class="sticky top-0 z-40 border-b border-slate-100 bg-white/95 shadow-sm backdrop-blur">
    <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:h-[72px] sm:px-6" aria-label="Navigasi akun penyewa">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 text-[#142451] no-underline">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-[#3157e7] to-[#ef5aa3] p-2 shadow-sm">
                <img src="{{ asset('kosku-mark.svg') }}" alt="" class="h-full w-full object-contain brightness-0 invert">
            </span>
            <span class="text-lg font-black tracking-tight">KosKu</span>
        </a>
        <div class="hidden items-center gap-1 md:flex">
            <a href="{{ route('home') }}" class="rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-700 no-underline transition hover:bg-[#edf1ff] hover:text-[#3157e7]">Beranda</a>
            <a href="{{ route('tenant.dashboard') }}#kamar-tersedia" class="rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-700 no-underline transition hover:bg-[#edf1ff] hover:text-[#3157e7]">Pesan Kamar</a>
            <a href="{{ route('tenant.dashboard') }}" class="rounded-xl bg-[#edf1ff] px-3.5 py-2.5 text-sm font-extrabold text-[#3157e7] no-underline">Akun Saya</a>
            <a href="{{ route('tenant.history') }}" class="rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-700 no-underline transition hover:bg-[#edf1ff] hover:text-[#3157e7]">Riwayat</a>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="rounded-xl px-3.5 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-100">Keluar</button>
            </form>
            @if($tenantContact)
                <a href="{{ $tenantContact }}" target="_blank" rel="noopener noreferrer" class="ml-1 rounded-xl bg-[#3157e7] px-4 py-2.5 text-sm font-extrabold text-white no-underline shadow-sm transition hover:bg-[#2445c8]">Hubungi kami</a>
            @endif
        </div>
        <details class="relative md:hidden">
            <summary class="flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-xl border border-slate-200 text-[#142451]" aria-label="Buka menu"><i class="fa-solid fa-bars"></i></summary>
            <div class="absolute right-0 top-12 z-50 w-56 rounded-2xl border border-slate-100 bg-white p-2 shadow-xl">
                <a href="{{ route('home') }}" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-slate-700 no-underline hover:bg-[#edf1ff]">Beranda</a>
                <a href="{{ route('tenant.dashboard') }}#kamar-tersedia" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-slate-700 no-underline hover:bg-[#edf1ff]">Pesan Kamar</a>
                <a href="{{ route('tenant.dashboard') }}" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-[#3157e7] no-underline hover:bg-[#edf1ff]">Akun Saya</a>
                <a href="{{ route('tenant.history') }}" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-slate-700 no-underline hover:bg-[#edf1ff]">Riwayat</a>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="block w-full rounded-xl px-3 py-2.5 text-left text-sm font-bold text-slate-700 hover:bg-slate-100">Keluar</button>
                </form>
                @if($tenantContact)
                    <a href="{{ $tenantContact }}" target="_blank" rel="noopener noreferrer" class="mt-1 block rounded-xl bg-[#3157e7] px-3 py-2.5 text-sm font-extrabold text-white no-underline">Hubungi kami</a>
                @endif
            </div>
        </details>
    </nav>
</header>
