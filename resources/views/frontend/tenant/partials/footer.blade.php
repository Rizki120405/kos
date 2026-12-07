<footer class="bg-[#142451] text-white">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-5 sm:flex-row sm:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-white no-underline">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white p-1.5"><img src="{{ asset('kosku-mark.svg') }}" alt="" class="h-full w-full object-contain"></span>
            <span class="font-black tracking-wide">KOSKU</span>
        </a>
        <span class="text-xs text-white/65">© {{ date('Y') }} KosKu. Seluruh hak cipta dilindungi.</span>
    </div>
</footer>
