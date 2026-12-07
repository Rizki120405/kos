<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Form Booking - {{ $kamar->room ?? 'Kamar Kos' }} - KosKu</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="icon" href="{{ asset('kosku-mark.svg') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  @endif

  <style>
    :root {
      --brown: #142451;
      --red: #ef5aa3;
      --yellow: #3157e7;
      --green: #3157e7;
      --cream: #f4f6ff;
      --line: #dbe2ff;
    }

    body {
      background:
        radial-gradient(circle at 5% 10%, rgba(243,168,51,.13), transparent 23rem),
        radial-gradient(circle at 95% 55%, rgba(230,0,73,.06), transparent 25rem),
        var(--cream);
    }

    .reveal {
      opacity: 0;
      transform: translateY(24px);
      transition: opacity .65s ease, transform .65s cubic-bezier(.16,1,.3,1);
    }

    .reveal.active {
      opacity: 1;
      transform: translateY(0);
    }

    .booking-card {
      background: rgba(255,255,255,.9);
      border: 1px solid rgba(233,221,210,.95);
      box-shadow: 0 18px 50px rgba(59,35,20,.07);
    }

    .input-scl {
      transition: border-color .25s ease, box-shadow .25s ease, background .25s ease;
    }

    .input-scl:focus {
      border-color: var(--yellow) !important;
      box-shadow: 0 0 0 4px rgba(243,168,51,.14);
      outline: none;
    }

    .payment-option {
      transition: transform .25s ease, border-color .25s ease, background .25s ease, box-shadow .25s ease;
    }

    .payment-option:hover {
      transform: translateY(-2px);
    }

    /* FLATPICKR LUXURY THEME (RESPONSIVE & ZERO CLIPPING) */
    .flatpickr-calendar {
      background: #FFFFFF !important;
      border-radius: 1.5rem !important;
      box-shadow: 0 24px 60px rgba(59,35,20,0.18) !important;
      border: 1px solid var(--line) !important;
      font-family: inherit !important;
      width: min(320px, calc(100vw - 20px)) !important;
      max-width: calc(100vw - 20px) !important;
      padding: 12px !important;
      box-sizing: border-box !important;
      z-index: 99999 !important;
    }

    .flatpickr-calendar::before,
    .flatpickr-calendar::after {
      border-bottom-color: #FFFFFF !important;
    }

    .flatpickr-months {
      position: relative !important;
      align-items: center !important;
      padding: 4px 0 10px 0 !important;
      border-bottom: 1px solid #F3ECE6 !important;
    }

    .flatpickr-months .flatpickr-month {
      color: #142451 !important;
      height: 38px !important;
    }

    .flatpickr-current-month {
      font-size: 105% !important;
      font-weight: 800 !important;
      padding-top: 2px !important;
    }

    .flatpickr-current-month .cur-month {
      font-weight: 800 !important;
      color: #142451 !important;
    }

    .flatpickr-current-month input.cur-year {
      font-weight: 800 !important;
      color: #142451 !important;
    }

    /* Month Navigation Prev / Next Buttons */
    .flatpickr-months .flatpickr-prev-month,
    .flatpickr-months .flatpickr-next-month {
      position: absolute !important;
      top: 6px !important;
      width: 32px !important;
      height: 32px !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      border-radius: 10px !important;
      background: #f4f6ff !important;
      border: 1px solid #dbe2ff !important;
      color: #142451 !important;
      transition: all 0.2s ease !important;
      cursor: pointer !important;
      z-index: 10 !important;
    }

    .flatpickr-months .flatpickr-prev-month {
      left: 6px !important;
    }

    .flatpickr-months .flatpickr-next-month {
      right: 6px !important;
    }

    .flatpickr-months .flatpickr-prev-month:hover,
    .flatpickr-months .flatpickr-next-month:hover {
      background: #ef5aa3 !important;
      color: #FFFFFF !important;
      border-color: #ef5aa3 !important;
    }

    .flatpickr-months .flatpickr-prev-month svg,
    .flatpickr-months .flatpickr-next-month svg {
      width: 14px !important;
      height: 14px !important;
      fill: currentColor !important;
      stroke: currentColor !important;
      stroke-width: 1px !important;
    }

    /* Weekday Headers */
    .flatpickr-weekdays {
      margin-top: 6px !important;
      height: 30px !important;
    }

    span.flatpickr-weekday {
      color: #64708d !important;
      font-weight: 800 !important;
      font-size: 11px !important;
      letter-spacing: 0.05em !important;
    }

    /* Days Grid Layout (7 columns, guaranteed fit with zero cut off) */
    .flatpickr-innerContainer {
      width: 100% !important;
      justify-content: center !important;
      overflow: visible !important;
    }

    .flatpickr-rContainer {
      width: 100% !important;
    }

    .flatpickr-days {
      width: 100% !important;
    }

    .dayContainer {
      width: 100% !important;
      min-width: 100% !important;
      max-width: 100% !important;
      display: grid !important;
      grid-template-columns: repeat(7, 1fr) !important;
      gap: 3px !important;
      padding: 4px 0 !important;
    }

    .flatpickr-day {
      width: auto !important;
      max-width: none !important;
      height: 38px !important;
      line-height: 36px !important;
      margin: 0 !important;
      border-radius: 10px !important;
      font-weight: 700 !important;
      font-size: 13px !important;
      color: #142451 !important;
      border: 1px solid transparent !important;
      transition: all 0.15s ease !important;
    }

    .flatpickr-day:hover {
      background: #fff0f7 !important;
      border-color: #ef5aa3 !important;
      color: #ef5aa3 !important;
    }

    .flatpickr-day.selected,
    .flatpickr-day.selected:hover {
      background: #ef5aa3 !important;
      border-color: #ef5aa3 !important;
      color: #FFFFFF !important;
      font-weight: 800 !important;
      box-shadow: 0 4px 14px rgba(230,0,73,0.35) !important;
    }

    .flatpickr-day.today {
      border-color: #3157e7 !important;
      background: #f4f6ff !important;
      color: #142451 !important;
      font-weight: 800 !important;
    }

    /* Disabled Dates (Past or Booked) */
    .flatpickr-day.flatpickr-disabled,
    .flatpickr-day.flatpickr-disabled:hover {
      color: #C0B4AB !important;
      background: #F9F6F3 !important;
      cursor: not-allowed !important;
      border-color: transparent !important;
      opacity: 0.65 !important;
      text-decoration: line-through !important;
    }

    .flatpickr-day.prevMonthDay,
    .flatpickr-day.nextMonthDay {
      color: #D3C7BD !important;
    }

    .shine {
      position: relative;
      overflow: hidden;
    }

    .shine::after {
      content: "";
      position: absolute;
      inset: 0;
      transform: translateX(-110%);
      background: linear-gradient(110deg, transparent 35%, rgba(255,255,255,.22), transparent 65%);
      transition: transform .7s ease;
      pointer-events: none;
    }

    .shine:hover::after {
      transform: translateX(110%);
    }

    @media (max-width: 360px) {
      .flatpickr-calendar {
        width: calc(100vw - 16px) !important;
        max-width: calc(100vw - 16px) !important;
        padding: 8px !important;
        border-radius: 1rem !important;
      }
      .flatpickr-day {
        height: 33px !important;
        line-height: 31px !important;
        font-size: 11px !important;
      }
      .flatpickr-current-month {
        font-size: 90% !important;
      }
    }

    /* Prevent sticky stepper crowding mobile landscape (< 520px height) */
    @media (max-height: 520px) {
      .booking-stepper-sticky {
        position: relative !important;
        top: 0 !important;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      .reveal, .payment-option, .shine::after, .input-scl {
        transition: none;
      }
    }
  </style>
</head>

<body class="bg-[#f4f6ff] text-[#142451] font-sans antialiased overflow-x-hidden min-h-screen flex flex-col justify-between">

  <!-- 1. BAR LOADING -->
  <div id="page-loader"
       class="fixed top-0 left-0 w-full h-1 bg-gradient-to-r from-[#142451] via-[#ef5aa3] to-[#3157e7] z-[100] transition-all duration-500 ease-out">
  </div>

  <!-- 2. NAVBAR -->
  @include('frontend.tenant.partials.navbar')

  <!-- 3. STICKY BOOKING STEPPER -->
  <div class="booking-stepper-sticky sticky top-[64px] sm:top-[80px] z-30 bg-[#f4f6ff]/95 backdrop-blur-md border-b border-[#dbe2ff] py-3 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <nav aria-label="Tahapan pemesanan" class="flex items-center justify-between gap-2">

        <button type="button" onclick="goToBookingStep(0)" id="step-btn-1" aria-current="step"
          class="step-btn flex items-center gap-2 text-left transition-all shrink-0">
          <span class="w-9 h-9 rounded-2xl bg-[#ef5aa3] text-white flex items-center justify-center text-xs font-black shadow-sm">1</span>
          <span class="hidden sm:block">
            <span class="block text-[10px] uppercase tracking-wider font-black text-[#ef5aa3]">Langkah 01</span>
            <span class="block text-xs font-extrabold text-[#142451]">Informasi Penyewa</span>
          </span>
        </button>

        <div class="flex-1 h-px bg-[#dbe2ff] max-w-[70px]"></div>

        <button type="button" onclick="goToBookingStep(1)" id="step-btn-2"
          class="step-btn flex items-center gap-2 text-left transition-all shrink-0">
          <span class="w-9 h-9 rounded-2xl bg-[#dbe2ff] text-[#53617f] flex items-center justify-center text-xs font-black">2</span>
          <span class="hidden sm:block">
            <span class="block text-[10px] uppercase tracking-wider font-black text-[#64708d]">Langkah 02</span>
            <span class="block text-xs font-bold text-[#53617f]">Durasi & Tanggal</span>
          </span>
        </button>

        <div class="flex-1 h-px bg-[#dbe2ff] max-w-[70px]"></div>

        <button type="button" onclick="goToBookingStep(2)" id="step-btn-3"
          class="step-btn flex items-center gap-2 text-left transition-all shrink-0">
          <span class="w-9 h-9 rounded-2xl bg-[#dbe2ff] text-[#53617f] flex items-center justify-center text-xs font-black">3</span>
          <span class="hidden sm:block">
            <span class="block text-[10px] uppercase tracking-wider font-black text-[#64708d]">Langkah 03</span>
            <span class="block text-xs font-bold text-[#53617f]">Pembayaran</span>
          </span>
        </button>

      </nav>
      <p id="booking-step-label" class="sm:hidden mt-2 text-center text-[11px] font-bold text-[#53617f]" aria-live="polite">
        Langkah 1 dari 3 · Informasi Penyewa
      </p>
    </div>
  </div>

  <!-- MAIN CONTENT CONTAINER -->
  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 pb-28 sm:py-8 sm:pb-32 lg:pb-8 flex-grow w-full">

    @php
      $namaKosan = $kamar->productKosan->title ?? 'KosKu';
      $bookedRanges = $bookedRanges ?? [];
      $latestBookedEnd = $latestBookedEnd ?? null;
      $isTodayBooked = $isTodayBooked ?? false;
      $firstAvailableDate = $firstAvailableDate ?? now()->format('Y-m-d');
    @endphp

    <!-- BREADCRUMB -->
    <nav class="reveal mb-7" aria-label="Breadcrumb">
      <div class="inline-flex flex-wrap items-center gap-2 bg-white/90 border border-[#dbe2ff] rounded-full px-4 py-2.5 shadow-sm text-[11px] sm:text-xs">
        <a href="{{ route('kosan.index') }}" class="font-bold hover:text-[#ef5aa3] transition-colors">Kos-Kosan</a>
        <i class="fa-solid fa-minus text-[#3157e7] text-[9px]"></i>
        @if($kamar->productKosan)
          <a href="{{ route('kosan.detail', $kamar->productKosan->slug) }}" class="font-semibold text-[#3157e7] hover:text-[#ef5aa3] transition-colors">{{ $namaKosan }}</a>
          <i class="fa-solid fa-minus text-[#3157e7] text-[9px]"></i>
        @endif
        <a href="{{ route('kamar.detail', $kamar->id) }}" class="font-semibold hover:text-[#ef5aa3] transition-colors">{{ $kamar->room }}</a>
        <i class="fa-solid fa-minus text-[#3157e7] text-[9px]"></i>
        <span class="font-black">Booking Kamar</span>
      </div>
    </nav>

    <!-- HEADER TITLE -->
    <header class="reveal mb-10 grid lg:grid-cols-[1fr_auto] gap-6 items-end">
      <div>
        <span class="inline-flex items-center gap-2 text-[10px] uppercase tracking-[.2em] font-black text-[#ef5aa3]">
          <span class="w-8 h-8 rounded-xl bg-[#ef5aa3]/10 flex items-center justify-center">
            <i class="fa-solid fa-key"></i>
          </span>
          Reservasi Kamar
        </span>
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight mt-4 text-[#142451]">
          Amankan kamar pilihanmu.
        </h1>
        <p class="text-sm sm:text-base text-[#53617f] mt-3 max-w-2xl leading-7">
          Isi informasi penyewa, tentukan durasi, lalu pilih metode pembayaran. Ringkasan biaya akan diperbarui otomatis.
        </p>
      </div>

      <div class="hidden sm:flex items-center gap-3 rounded-2xl bg-[#142451] text-white px-5 py-4 shadow-lg">
        <span class="w-10 h-10 rounded-xl bg-[#3157e7] text-[#142451] flex items-center justify-center">
          <i class="fa-solid fa-house"></i>
        </span>
        <div>
          <p class="text-[10px] uppercase tracking-wider text-white/50 font-bold">Kamar dipilih</p>
          <p class="text-sm font-black">{{ $kamar->room }}</p>
        </div>
      </div>
    </header>

    <!-- FORM UTAMA -->
    <form id="booking-form" action="{{ route('tamu.booking', $kamar->id) }}" method="POST" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="total_price" id="input-hidden-total-price" value="0">

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 lg:gap-10 items-start">

        <!-- KOLOM FORM (3 SECTION) -->
        <div class="lg:col-span-8 space-y-7">

          <!-- SECTION 1: DATA DIRI -->
          <section id="sec-data-diri" data-booking-step="0" class="booking-card rounded-[2rem] overflow-hidden reveal">
            <div class="bg-[#142451] text-white p-6 sm:p-8">
              <div class="flex items-center gap-4">
                <span class="w-12 h-12 rounded-2xl bg-[#3157e7] text-[#142451] flex items-center justify-center font-black text-lg">1</span>
                <div>
                  <p class="text-[10px] uppercase tracking-[.18em] font-black text-[#3157e7]">Langkah 1 dari 3</p>
                  <h2 class="text-xl sm:text-2xl font-black">Informasi Penyewa</h2>
                </div>
              </div>
            </div>

            <div class="p-6 sm:p-8 space-y-5">
              <div class="rounded-2xl border border-[#dbe2ff] bg-[#f4f6ff] p-4 sm:p-5">
                <div class="flex items-start gap-3">
                  <span class="w-9 h-9 rounded-xl bg-[#3157e7]/10 text-[#3157e7] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-user-check"></i>
                  </span>
                  <div class="min-w-0 flex-1">
                    <p class="text-sm font-black text-[#142451]">Data kontak dari akun Anda</p>
                    <p class="text-[11px] leading-5 text-[#64708d] mt-1">Data ini akan digunakan untuk mengirim konfirmasi booking.</p>
                  </div>
                </div>
                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4">
                  <div class="min-w-0">
                    <dt class="text-[10px] uppercase tracking-wide font-bold text-[#9A887A]">Nama</dt>
                    <dd id="booking-contact-name" class="text-xs font-bold text-[#142451] mt-1 break-words">{{ auth()->user()->name }}</dd>
                  </div>
                  <div class="min-w-0">
                    <dt class="text-[10px] uppercase tracking-wide font-bold text-[#9A887A]">WhatsApp / HP</dt>
                    <dd id="booking-contact-phone" class="text-xs font-bold text-[#142451] mt-1 break-words">{{ auth()->user()->telp ?: 'Belum diisi' }}</dd>
                  </div>
                  <div class="min-w-0">
                    <dt class="text-[10px] uppercase tracking-wide font-bold text-[#9A887A]">Email</dt>
                    <dd id="booking-contact-email" class="text-xs font-bold text-[#142451] mt-1 break-words">{{ auth()->user()->email }}</dd>
                  </div>
                </dl>
              </div>

              <div>
                <label for="booking-notes" class="block text-xs font-bold text-[#5D483A] mb-2">Catatan untuk pemilik <span class="font-medium text-[#9A887A]">(opsional)</span></label>
                <textarea id="booking-notes" name="notes" rows="3" maxlength="1000" placeholder="Tuliskan kebutuhan atau pertanyaan khusus (opsional)"
                  class="input-scl w-full px-4 py-3.5 bg-white border border-[#dbe2ff] rounded-2xl font-medium text-[#142451]">{{ old('notes') }}</textarea>
              </div>

            </div>
          </section>

          <!-- SECTION 2: DURASI & TANGGAL -->
          <section id="sec-durasi" data-booking-step="1" class="booking-card rounded-[2rem] p-6 sm:p-8 reveal">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7">
              <div>
                <span class="text-[10px] uppercase tracking-[.18em] font-black text-[#3157e7]">Langkah 2 dari 3</span>
                <h2 class="text-2xl sm:text-3xl font-black mt-2">Durasi & tanggal masuk</h2>
              </div>
              <span class="w-11 h-11 rounded-2xl bg-[#3157e7]/10 text-[#3157e7] flex items-center justify-center">
                <i class="fa-solid fa-calendar-days"></i>
              </span>
            </div>

            <div class="space-y-6 text-xs sm:text-sm">
              <div>
                <span class="block font-bold text-[#5D483A] mb-3">Pilih Durasi Sewa <span class="text-[#ef5aa3]">*</span></span>

                <input type="hidden" id="durasi-jam" name="jam" value="0">
                <input type="hidden" id="durasi-hari" name="hari" value="0">
                <input type="hidden" id="durasi-minggu" name="minggu" value="0">

                <div class="grid grid-cols-1 gap-4">
                  <div class="rounded-2xl border-2 border-[#3157e7] bg-[#f4f6ff] p-4 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                      <label for="durasi-bulan" class="font-black text-[#142451] cursor-pointer flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-[#3157e7]/20 flex items-center justify-center">
                          <i class="fa-solid fa-calendar text-[#142451]"></i>
                        </span>
                        Pilih Paket Sewa
                      </label>
                      <span class="text-[9px] font-black text-[#142451] bg-[#3157e7]/30 px-2 py-1 rounded-full">HARGA FINAL</span>
                    </div>
                    @php
                      $monthlyRate = $kamar->priceKamar->firstWhere('kategori', 'bulan');
                      $semesterRate = $kamar->priceKamar->firstWhere('kategori', '6bulan');
                      $yearlyRate = $kamar->priceKamar->firstWhere('kategori', 'tahun');
                      $selectedDuration = (int) old('bulan', 1);
                      $monthlyFinalPrice = $kamar->finalPriceForCategory('bulan');
                      $semesterFinalPrice = $kamar->finalPriceForCategory('6bulan');
                      $yearlyFinalPrice = $kamar->finalPriceForCategory('tahun');
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-3" role="group" aria-label="Pilih paket sewa">
                      @if($monthlyRate)
                        <button type="button" data-duration-choice="1" aria-pressed="{{ $selectedDuration === 1 ? 'true' : 'false' }}" onclick="selectDurationPackage(1)"
                          class="rounded-xl border-2 p-3 text-left transition {{ $selectedDuration === 1 ? 'border-[#ef5aa3] bg-rose-50 ring-2 ring-[#ef5aa3]/15' : 'border-[#dbe2ff] bg-white hover:border-[#ef5aa3]/60' }}">
                          <span class="block text-xs font-bold text-[#53617f]">1 bulan</span>
                          <span class="mt-1 block text-sm font-black text-[#142451]">Rp {{ number_format($monthlyFinalPrice, 0, ',', '.') }}</span>
                        </button>
                      @endif
                      @if($semesterRate)
                        <button type="button" data-duration-choice="6" aria-pressed="{{ $selectedDuration === 6 ? 'true' : 'false' }}" onclick="selectDurationPackage(6)"
                          class="rounded-xl border-2 p-3 text-left transition {{ $selectedDuration === 6 ? 'border-[#ef5aa3] bg-rose-50 ring-2 ring-[#ef5aa3]/15' : 'border-[#dbe2ff] bg-white hover:border-[#ef5aa3]/60' }}">
                          <span class="block text-xs font-bold text-[#53617f]">6 bulan</span>
                          <span class="mt-1 block text-sm font-black text-[#142451]">Rp {{ number_format($semesterFinalPrice, 0, ',', '.') }}</span>
                        </button>
                      @endif
                      @if($yearlyRate)
                        <button type="button" data-duration-choice="12" aria-pressed="{{ $selectedDuration === 12 ? 'true' : 'false' }}" onclick="selectDurationPackage(12)"
                          class="rounded-xl border-2 p-3 text-left transition {{ $selectedDuration === 12 ? 'border-[#ef5aa3] bg-rose-50 ring-2 ring-[#ef5aa3]/15' : 'border-[#dbe2ff] bg-white hover:border-[#ef5aa3]/60' }}">
                          <span class="block text-xs font-bold text-[#53617f]">1 tahun</span>
                          <span class="mt-1 block text-sm font-black text-[#142451]">Rp {{ number_format($yearlyFinalPrice, 0, ',', '.') }}</span>
                        </button>
                      @endif
                    </div>
                    <select id="durasi-bulan" name="bulan" aria-hidden="true" tabindex="-1" hidden
                      class="input-scl w-full px-4 py-3 bg-white border border-[#dbe2ff] rounded-xl font-black text-base text-[#142451]">
                      @if($monthlyRate)
                        <option value="1" {{ $selectedDuration === 1 ? 'selected' : '' }}>1 bulan â€” Rp {{ number_format($monthlyFinalPrice, 0, ',', '.') }}</option>
                      @endif
                      @if($semesterRate)
                        <option value="6" {{ $selectedDuration === 6 ? 'selected' : '' }}>6 bulan â€” Rp {{ number_format($semesterFinalPrice, 0, ',', '.') }}</option>
                      @endif
                      @if($yearlyRate)
                        <option value="12" {{ $selectedDuration === 12 ? 'selected' : '' }}>1 tahun â€” Rp {{ number_format($yearlyFinalPrice, 0, ',', '.') }}</option>
                      @endif
                    </select>
                  </div>

                  <input type="hidden" id="durasi-tahun" name="tahun" value="0">
                </div>

                <p class="mt-3 text-[10px] text-[#64708d] flex items-start gap-2">
                  <i class="fa-solid fa-circle-info text-[#ef5aa3] mt-0.5"></i>
                  <span>Harga paket sudah final, tanpa tambahan PPN atau biaya sewa lain.</span>
                </p>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                  <div class="flex items-center justify-between mb-2">
                    <label class="block font-bold text-[#5D483A]">Tanggal Mulai Masuk <span class="text-[#ef5aa3]">*</span></label>
                    @if($isTodayBooked && $latestBookedEnd)
                      <span class="text-[10px] font-extrabold text-[#ef5aa3] bg-rose-50 border border-rose-200/80 px-2 py-0.5 rounded-md">
                        Ter-booking s/d {{ \Carbon\Carbon::parse($latestBookedEnd)->locale('id')->isoFormat('D MMM Y') }}
                      </span>
                    @endif
                  </div>

                  @if($isTodayBooked && $latestBookedEnd)
                    <div class="mb-3 p-3.5 rounded-2xl bg-[#f4f6ff] border-2 border-[#3157e7] shadow-sm flex items-start gap-3 text-xs text-[#142451] leading-relaxed">
                      <span class="w-8 h-8 rounded-xl bg-[#3157e7]/20 text-[#D97706] flex items-center justify-center shrink-0 text-sm mt-0.5">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                      </span>
                      <div class="flex-1">
                        <span class="font-black text-[#142451] block">Kamar sedang terisi saat ini.</span>
                        <p class="text-[11px] text-[#53617f] mt-0.5">
                          Tersedia mulai: <strong class="text-[#ef5aa3]">{{ \Carbon\Carbon::parse($firstAvailableDate)->locale('id')->isoFormat('D MMMM Y') }}</strong>
                        </p>
                        <button
                          type="button"
                          onclick="selectQuickDate('{{ $firstAvailableDate }}')"
                          style="background-color: #ef5aa3; color: #FFFFFF;"
                          class="mt-2 inline-flex items-center gap-1.5 px-3.5 py-2 hover:bg-[#C90040] text-white rounded-xl font-black text-xs shadow-md transition-all active:scale-95 cursor-pointer"
                        >
                          <i class="fa-solid fa-calendar-check text-[#3157e7]"></i>
                          <span>Pilih Cepat ({{ \Carbon\Carbon::parse($firstAvailableDate)->locale('id')->isoFormat('D MMMM Y') }})</span>
                        </button>
                      </div>
                    </div>
                  @endif

                  <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-[#ef5aa3] z-10">
                      <i class="fa-solid fa-calendar-day"></i>
                    </div>
                    <input type="text" id="input-tanggal" name="start_date" value="{{ old('start_date') }}" required placeholder="Pilih tanggal mulai masuk..."
                      class="input-scl w-full pl-11 pr-10 py-3.5 bg-white border border-[#dbe2ff] rounded-2xl font-bold text-[#142451] cursor-pointer">
                    <button type="button" onclick="if(fpInstance) fpInstance.toggle()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[#64708d] hover:text-[#ef5aa3] transition-colors cursor-pointer z-10" title="Buka/Tutup Kalender">
                      <i class="fa-solid fa-chevron-down text-xs"></i>
                    </button>
                  </div>

                  <!-- Legend Status Kalender -->
                  <div class="mt-2.5 flex items-center gap-3 text-[10px] text-[#53617f]">
                    <span class="flex items-center gap-1.5 font-bold">
                      <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                      <span>Bisa Dipilih</span>
                    </span>
                    <span class="flex items-center gap-1.5 font-bold text-rose-700">
                      <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                      <span>Terisi / Booked</span>
                    </span>
                    <span class="text-[#9A887A] ml-auto">Bisa digeser â†”</span>
                  </div>
                </div>

                <div>
                  <label class="block font-bold text-[#5D483A] mb-2">Perkiraan Jam Check-in <span class="text-[#ef5aa3]">*</span></label>
                  <div class="relative">
                    <i class="fa-solid fa-clock absolute left-4 top-1/2 -translate-y-1/2 text-[#3157e7] pointer-events-none"></i>
                    <input type="time" id="input-jam" name="start_time" value="{{ old('start_time', '13:00') }}" required
                      class="input-scl w-full pl-11 pr-4 py-3.5 bg-white border border-[#dbe2ff] rounded-2xl font-medium text-[#142451]">
                  </div>
                </div>
              </div>
            </div>

            <div class="flex justify-start mt-7 pt-5 border-t border-[#dbe2ff]">
              <button type="button" onclick="goToBookingStep(0)"
                class="inline-flex items-center justify-center gap-2 rounded-2xl border border-[#dbe2ff] bg-white px-5 py-3 text-sm font-bold text-[#5D483A] transition-colors hover:bg-[#f4f6ff]">
                <i class="fa-solid fa-arrow-left text-xs"></i> Kembali
              </button>
            </div>
          </section>

          <!-- SECTION 3: PEMBAYARAN -->
          @php
            $methodsList = isset($paymentMethods) && $paymentMethods->count() > 0 
                ? $paymentMethods 
                : \App\Models\PaymentMethod::where('is_active', true)
                    ->orderBy('sort_order', 'asc')
                    ->get()
                    ->filter(fn($method) => $method->type !== 'qris' || $method->qr_image_url !== null)
                    ->values();

            if ($methodsList->isEmpty()) {
                $methodsList = collect([
                    (object)['code' => 'cash', 'name' => 'Bayar di Tempat (COD)', 'type' => 'cash', 'bank_code' => 'COD', 'account_number' => null, 'account_holder' => null, 'qr_image_url' => null, 'instructions' => 'Pembayaran dilakukan secara langsung kepada pengelola kos saat serah terima kunci di lokasi.', 'is_active' => true],
                ]);
            }

            $onlineMethods = $methodsList->filter(fn($m) => $m->type !== 'cash');
            $cashMethod = $methodsList->firstWhere('type', 'cash');
            $hasOnline = $onlineMethods->isNotEmpty();
            $hasCash = !is_null($cashMethod);

            $firstOnline = $onlineMethods->first();
            $defaultMethod = $hasOnline ? $firstOnline : $cashMethod;
            $oldPaymentMethod = $methodsList->firstWhere('code', old('payment_method'));
            if ($oldPaymentMethod) {
                $defaultMethod = $oldPaymentMethod;
            }
            $defaultPaymentType = $defaultMethod && $defaultMethod->type === 'cash' ? 'cod' : 'transfer';
            $defaultCode = $defaultMethod ? $defaultMethod->code : 'transfer';
            $transferSelected = $defaultPaymentType === 'transfer';
          @endphp

          <section id="sec-pembayaran" data-booking-step="2" class="booking-card rounded-[2rem] overflow-hidden reveal">
            <div class="p-6 sm:p-8 border-b border-[#dbe2ff]">
              <span class="text-[10px] uppercase tracking-[.18em] font-black text-[#ef5aa3]">Langkah 3 dari 3</span>
              <div class="flex items-center justify-between gap-4 mt-2">
                <div>
                  <h2 class="text-2xl sm:text-3xl font-black">Opsi & metode pembayaran</h2>
                  <p class="text-xs text-[#64708d] mt-2">Pilih cara pembayaran yang paling sesuai.</p>
                </div>
                <span class="hidden sm:flex w-12 h-12 rounded-2xl bg-[#ef5aa3]/10 text-[#ef5aa3] items-center justify-center">
                  <i class="fa-solid fa-wallet"></i>
                </span>
              </div>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
              <!-- PILIHAN TIPE PEMBAYARAN (ONLINE VS COD) -->
              @if($hasOnline && $hasCash)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <button type="button" onclick="selectPaymentOption('transfer')" id="opt-transfer"
                    class="payment-option p-5 rounded-2xl {{ $transferSelected ? 'border-2 border-[#ef5aa3] bg-[#ef5aa3]/5 shadow-sm' : 'border border-[#dbe2ff] bg-white' }} text-left">
                    <span class="flex items-center justify-between gap-3">
                      <span class="font-black text-sm text-[#142451]">TRANSFER ONLINE / E-WALLET</span>
                      <i class="{{ $transferSelected ? 'fa-solid fa-circle-check text-[#ef5aa3]' : 'fa-regular fa-circle text-[#9A887A]' }}"></i>
                    </span>
                    <span class="block text-[11px] text-[#53617f] mt-2">QRIS / Rekening Bank / E-Wallet</span>
                  </button>

                  <button type="button" onclick="selectPaymentOption('cod')" id="opt-cod"
                    class="payment-option p-5 rounded-2xl {{ $transferSelected ? 'border border-[#dbe2ff] bg-white' : 'border-2 border-[#3157e7] bg-[#3157e7]/5 shadow-sm' }} text-left">
                    <span class="flex items-center justify-between gap-3">
                      <span class="font-black text-sm text-[#142451]">BAYAR DI TEMPAT (COD)</span>
                      <i class="{{ $transferSelected ? 'fa-regular fa-circle text-[#9A887A]' : 'fa-solid fa-circle-check text-[#3157e7]' }}"></i>
                    </span>
                    <span class="block text-[11px] text-[#53617f] mt-2">Bayar saat check-in di kos</span>
                  </button>
                </div>
              @elseif($hasOnline && !$hasCash)
                <div class="p-4 rounded-2xl bg-[#ef5aa3]/5 border border-[#ef5aa3]/20 flex items-center justify-between">
                  <div>
                    <span class="font-black text-sm text-[#142451] block">TRANSFER ONLINE / E-WALLET</span>
                    <span class="text-[11px] text-[#53617f]">Selesaikan pembayaran via QRIS, Rekening Bank, atau E-Wallet di bawah.</span>
                  </div>
                  <i class="fa-solid fa-circle-check text-[#ef5aa3] text-lg"></i>
                </div>
              @elseif(!$hasOnline && $hasCash)
                <div class="p-4 rounded-2xl bg-[#3157e7]/10 border border-[#3157e7]/30 flex items-center justify-between">
                  <div>
                    <span class="font-black text-sm text-[#142451] block">BAYAR DI TEMPAT (TUNAI / COD)</span>
                    <span class="text-[11px] text-[#53617f]">Pembayaran dilakukan langsung saat serah terima kunci kamar.</span>
                  </div>
                  <i class="fa-solid fa-circle-check text-[#3157e7] text-lg"></i>
                </div>
              @endif

              <input type="hidden" name="payment_method" id="input-payment-method" value="{{ $defaultCode }}">

              <!-- CONTAINER TRANSFER ONLINE (BANK & QRIS) -->
              <div id="transfer-method-container" class="{{ $defaultPaymentType === 'transfer' ? '' : 'hidden' }} space-y-5">
                @if($hasOnline)
                  <div>
                    <label class="block font-bold text-xs sm:text-sm text-[#5D483A] mb-2">Pilih Rekening / Saluran Pembayaran</label>
                    <select id="select-bank" onchange="updateSelectedBank(this.value); toggleQrisDisplay();"
                      class="input-scl w-full px-4 py-3.5 bg-white border border-[#dbe2ff] rounded-2xl font-medium text-[#142451]">
                      @foreach($onlineMethods as $m)
                        <option value="{{ $m->code }}" {{ $m->code === $defaultCode ? 'selected' : '' }}>
                          {{ $m->name }} @if($m->account_number) - {{ $m->account_number }} @endif @if($m->account_holder) (a/n {{ $m->account_holder }}) @endif
                        </option>
                      @endforeach
                    </select>
                  </div>

                  @php
                    $initQrSrc = $defaultMethod && $defaultMethod->type === 'qris'
                        ? ($defaultMethod->qr_image_url ?? '')
                        : '';
                  @endphp

                  <!-- BLOK QRIS DISPLAY -->
                  <div id="qris-display" class="{{ $defaultMethod && $defaultMethod->type === 'qris' ? '' : 'hidden' }} rounded-3xl bg-[#142451] p-5 sm:p-7 text-center text-white">
                    <div class="flex flex-col sm:flex-row items-center gap-6">
                      <div class="shrink-0">
                        <p class="text-[10px] uppercase tracking-widest text-[#3157e7] font-black mb-3">Pembayaran Barcode QRIS</p>
                        <!-- Wadah gambar QRIS dengan proteksi distorsi rasio (object-contain aspect-square) -->
                        <div id="qris-image-container" class="{{ $initQrSrc ? '' : 'hidden' }} p-3 bg-white rounded-2xl shadow-xl aspect-square w-44 h-44 sm:w-52 sm:h-52 flex items-center justify-center mx-auto overflow-hidden">
                          <img id="qris-image-el" src="{{ $initQrSrc }}"
                            alt="Kode QRIS Pembayaran" class="w-full h-full object-contain">
                        </div>
                        <p id="qris-unavailable" class="{{ $initQrSrc ? 'hidden' : '' }} text-xs text-white/70">Gambar QRIS belum tersedia. Silakan pilih metode pembayaran lain.</p>
                        <div class="mt-3 flex items-center justify-center gap-2">
                          <a id="btn-download-qris" href="{{ $initQrSrc }}" download="QRIS-Pembayaran-Kosan.png" target="_blank"
                             class="{{ $initQrSrc ? '' : 'hidden' }} inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-[10px] font-bold text-white transition-all active:scale-95">
                            <i class="fa-solid fa-download text-[9px]"></i>
                            <span>Simpan QRIS ke Galeri</span>
                          </a>
                        </div>
                      </div>
                      <div class="text-left space-y-2">
                        <h3 class="text-xl font-black text-white" id="qris-title-label">
                          {{ $defaultMethod && $defaultMethod->type === 'qris' ? 'Scan & bayar via ' . $defaultMethod->name : 'Scan & selesaikan pembayaran' }}
                        </h3>
                        <p class="text-xs leading-6 text-white/70" id="qris-instructions-label">
                          {{ ($defaultMethod && $defaultMethod->instructions) ? $defaultMethod->instructions : 'Buka aplikasi m-Banking (BCA, Mandiri, BRI, BNI) atau e-Wallet (GoPay, OVO, DANA, ShopeePay), pilih menu QRIS / Scan, lalu bayar sesuai total tagihan.' }}
                        </p>
                        <div class="pt-2 flex flex-wrap items-center gap-2">
                          <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#3157e7]/15 text-[#6DE2D5] text-[10px] font-bold">
                            <i class="fa-solid fa-shield-halved"></i> Pindai dengan aplikasi pembayaran yang mendukung QRIS
                          </span>
                          <span class="text-[10px] text-white/50">Mendukung semua bank & e-wallet</span>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- BLOK BANK / E-WALLET TRANSFER CARD -->
                  <div id="bank-transfer-card" class="{{ $defaultMethod && $defaultMethod->type !== 'qris' ? '' : 'hidden' }} rounded-3xl bg-[#142451] p-5 sm:p-7 text-white space-y-4 shadow-lg border border-white/10">
                    <div class="flex items-center justify-between border-b border-white/10 pb-4">
                      <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-white text-[#142451] font-black flex items-center justify-center text-xs tracking-wider uppercase shadow-md" id="bank-badge-name">
                          {{ $defaultMethod ? ($defaultMethod->bank_code ?: strtoupper(substr($defaultMethod->code, 0, 3))) : 'BANK' }}
                        </div>
                        <div>
                          <h3 class="text-sm sm:text-base font-black text-white" id="bank-name-label">
                            {{ $defaultMethod ? 'Transfer ' . $defaultMethod->name : 'Transfer Bank' }}
                          </h3>
                          <p class="text-[11px] text-white/60">Verifikasi manual via bukti resi transfer</p>
                        </div>
                      </div>
                      <span class="px-2.5 py-1 rounded-full bg-[#3157e7]/20 text-[#6DE2D5] text-[10px] font-bold">
                        <i class="fa-solid fa-circle-check mr-1"></i> Aktif
                      </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                      <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-white/50 block">Nomor Rekening / Akun Tujuan</span>
                        <div class="flex items-center justify-between gap-2 mt-1">
                          <span id="bank-account-number" class="text-base sm:text-lg font-black tracking-wider text-[#3157e7]">
                            {{ $defaultMethod->account_number ?? '-' }}
                          </span>
                          <button
                            type="button"
                            id="btn-copy-rekening"
                            onclick="copyToClipboard(document.getElementById('bank-account-number').textContent, 'btn-copy-rekening', 'Tersalin! âœ…')"
                            class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-bold text-white transition-all active:scale-95 flex items-center gap-1 shrink-0"
                            title="Salin Nomor Rekening"
                          >
                            <i class="fa-regular fa-copy text-[10px]"></i>
                            <span>Salin</span>
                          </button>
                        </div>
                        <span id="bank-account-holder" class="text-[10px] text-white/60 block mt-1">
                          {{ $defaultMethod && $defaultMethod->account_holder ? 'a/n ' . $defaultMethod->account_holder : 'a/n Pengelola Kos' }}
                        </span>
                      </div>

                      <div class="bg-white/5 border border-white/10 rounded-2xl p-4">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-white/50 block">Nominal Harus Ditransfer</span>
                        <div class="flex items-center justify-between gap-2 mt-1">
                          <span id="bank-nominal-transfer" class="text-base sm:text-lg font-black text-[#3157e7]">Rp 0</span>
                          <button
                            type="button"
                            id="btn-copy-nominal"
                            onclick="copyNominalTransfer()"
                            class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[11px] font-bold text-white transition-all active:scale-95 flex items-center gap-1 shrink-0"
                            title="Salin Nominal Transfer"
                          >
                            <i class="fa-regular fa-copy text-[10px]"></i>
                            <span>Salin</span>
                          </button>
                        </div>
                        <span class="text-[10px] text-white/60 block mt-1">Transfer tepat sesuai angka di atas</span>
                      </div>
                    </div>

                    <div id="bank-instructions-box" class="p-3 bg-white/5 rounded-2xl border border-white/10 flex items-start gap-2.5 text-[11px] text-white/70">
                      <i class="fa-solid fa-circle-info text-[#3157e7] mt-0.5 shrink-0"></i>
                      <span id="bank-instructions-text">
                        {{ ($defaultMethod && $defaultMethod->instructions) ? $defaultMethod->instructions : 'Setelah transfer berhasil, simpan dan lampirkan bukti transfer/struk di bawah ini untuk verifikasi admin yang lebih cepat.' }}
                      </span>
                    </div>

                    <!-- OPSIONAL QR CODE PADA E-WALLET / REKENING BANK -->
                    <div id="bank-optional-qr-container" class="{{ ($defaultMethod && $defaultMethod->qr_image_url && $defaultMethod->type !== 'qris') ? '' : 'hidden' }} p-3 bg-white/5 rounded-2xl border border-white/10 text-center">
                      <span class="text-[10px] text-white/60 block mb-2">Atau scan barcode di bawah:</span>
                      <div class="p-2 bg-white rounded-xl aspect-square w-36 h-36 mx-auto flex items-center justify-center">
                        <img id="bank-optional-qr-img" src="{{ $defaultMethod->qr_image_url ?? '' }}" alt="QR" class="w-full h-full object-contain">
                      </div>
                    </div>
                  </div>

                  <!-- UPLOAD BUKTI TRANSFER -->
                  <div>
                    <label class="block font-bold text-xs sm:text-sm text-[#5D483A] mb-2">Unggah Bukti Transfer / Resi <span class="text-[#ef5aa3]">*</span></label>
                    <div onclick="document.getElementById('file-bukti').click()"
                      class="border-2 border-dashed border-[#D8C9BC] hover:border-[#ef5aa3] rounded-3xl p-7 text-center bg-[#f4f6ff]/70 hover:bg-[#ef5aa3]/5 transition-all cursor-pointer group">
                      <input type="file" id="file-bukti" name="proof_of_transfer" accept="image/*" class="hidden" onchange="handleFileUpload(event)">

                      <div id="upload-placeholder" class="space-y-2">
                        <span class="mx-auto w-14 h-14 rounded-2xl bg-[#3157e7]/15 text-[#142451] flex items-center justify-center">
                          <i class="fa-solid fa-cloud-arrow-up text-2xl"></i>
                        </span>
                        <p class="text-sm font-black text-[#142451]">Klik untuk upload bukti pembayaran</p>
                        <p class="text-[10px] text-[#9A887A]">JPG, PNG, WEBP · Maksimal 5MB</p>
                      </div>

                      <div id="upload-preview" class="hidden flex-col items-center justify-center space-y-2">
                        <img id="preview-img" src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" alt="Bukti Transfer" class="h-32 rounded-xl object-contain border border-[#dbe2ff] shadow-sm">
                        <span id="preview-filename" class="text-xs font-semibold text-[#142451] truncate max-w-full block"></span>
                        <span class="text-[10px] text-[#3157e7] font-bold bg-[#3157e7]/10 px-3 py-1 rounded-full">
                          <i class="fa-solid fa-check mr-1"></i> File Siap Diunggah
                        </span>
                      </div>
                    </div>
                  </div>
                @endif
              </div>

              <!-- CONTAINER INFORMASI COD / TUNAI -->
              <div id="cod-method-container" class="{{ $defaultPaymentType === 'cod' ? '' : 'hidden' }} rounded-3xl bg-[#FFF3D9] border border-[#3157e7]/50 p-5 text-[#5C3D14] text-xs leading-relaxed">
                <span class="font-black block mb-2">
                  <i class="fa-solid fa-circle-info text-[#ef5aa3] mr-1"></i> Informasi Pembayaran Tunai (Bayar di Tempat)
                </span>
                <p id="cod-instructions-text">
                  {{ $cashMethod->instructions ?? 'Pembayaran dilakukan secara langsung kepada pengelola kos saat serah terima kunci di lokasi. Pastikan nomor kontak WhatsApp aktif untuk konfirmasi jadwal kedatangan.' }}
                </p>
              </div>

              @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
                <div class="rounded-2xl bg-[#f4f6ff] border border-[#dbe2ff] p-3 text-center">
                  <div class="flex items-center justify-center gap-1.5 mb-2 text-[11px] font-bold text-[#64708d]">
                    <i class="fa-solid fa-shield-halved text-[#3157e7]"></i>
                    <span>Verifikasi keamanan</span>
                  </div>
                  <div class="flex justify-center overflow-hidden rounded-lg">
                    <div class="cf-turnstile"
                         data-sitekey="{{ config('services.turnstile.site_key') }}"
                         data-theme="light"
                         data-size="flexible"></div>
                  </div>
                </div>
              @endif

              <div class="pt-2 border-t border-[#dbe2ff]">
                <button type="button" onclick="goToBookingStep(1)"
                  class="inline-flex items-center justify-center gap-2 rounded-2xl border border-[#dbe2ff] bg-white px-5 py-3 text-sm font-bold text-[#5D483A] transition-colors hover:bg-[#f4f6ff]">
                  <i class="fa-solid fa-arrow-left text-xs"></i> Kembali ke Durasi & Tanggal
                </button>
              </div>
            </div>
          </section>

        </div>

        <!-- KOLOM SIDEBAR RINGKASAN -->
        <aside class="lg:col-span-4 lg:sticky lg:top-[140px] reveal">
          @php
            $imgKamar = $kamar->productKamarImageKosan->first();
            $previewKamarImg = $imgKamar
              ? asset('storage/' . $imgKamar->image)
              : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=300&q=80';
          @endphp

          <div class="rounded-[2rem] bg-[#142451] p-2 shadow-[0_25px_60px_rgba(59,35,20,.16)]">
            <div class="rounded-[1.7rem] bg-white overflow-hidden">

              <div class="relative h-52">
                <img src="{{ $previewKamarImg }}" alt="{{ $kamar->room }}" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-[#142451]/85 via-transparent to-transparent"></div>
                <div class="absolute left-5 right-5 bottom-5 text-white">
                  <p class="text-[10px] uppercase tracking-widest text-[#3157e7] font-black">Ringkasan Booking</p>
                  <h2 class="text-2xl font-black mt-1">{{ $kamar->room }}</h2>
                  <p class="text-xs text-white/75 mt-1">
                    <i class="fa-solid fa-location-dot text-[#3157e7] mr-1"></i>
                    {{ $kamar->productKosan->wilayah ?? 'Lokasi Terdaftar' }}
                  </p>
                </div>
              </div>

              <div class="p-5 sm:p-6 space-y-5">
                <div class="rounded-2xl bg-[#f4f6ff] border border-[#dbe2ff] p-4">
                  <div class="flex items-center justify-between gap-3">
                    <span class="text-[10px] uppercase tracking-wider font-black text-[#64708d]">Durasi</span>
                    <span id="summary-durasi-text" class="text-xs font-black text-[#ef5aa3]">1 Bulan</span>
                  </div>
                </div>

                <div class="space-y-3 text-xs sm:text-sm">
                  <div class="flex justify-between gap-4 text-[#53617f]">
                    <span>Subtotal Sewa</span>
                    <span id="summary-subtotal" class="font-black text-[#142451]">Rp 0</span>
                  </div>

                  <div id="summary-discount-row" class="flex justify-between gap-4 hidden">
                    <span class="text-[#3157e7] font-bold">Diskon Promo</span>
                    <span id="summary-discount-amount" class="font-black text-[#3157e7]">- Rp 0</span>
                  </div>

                </div>

                <div class="h-px bg-[#dbe2ff]"></div>

                <div class="rounded-2xl bg-[#142451] p-5 text-white">
                  <span class="text-[10px] uppercase tracking-widest text-white/50 font-black">Total Pembayaran</span>
                  <div id="summary-grand-total" class="text-2xl sm:text-3xl font-black text-[#3157e7] mt-1">Rp 0</div>
                </div>

                <!-- Tombol Submit Form (Memicu Review Modal) -->
                <button id="btn-submit-booking" type="button" onclick="handleBookingAction()"
                  class="shine w-full py-4 bg-[#ef5aa3] hover:bg-[#C90040] text-white font-black rounded-2xl transition-all shadow-lg flex items-center justify-center gap-2 active:scale-[.98] text-xs sm:text-sm">
                  <span id="desktop-booking-action-label">Lanjut ke Durasi</span>
                  <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>

                <div class="p-4 rounded-2xl bg-[#3157e7]/8 border border-[#3157e7]/20 flex items-start gap-3 text-[10px] text-[#5D483A] leading-relaxed">
                  <i class="fa-solid fa-shield-halved text-[#3157e7] text-sm mt-0.5 shrink-0"></i>
                  <span>Periksa ringkasan sebelum mengirim. Booking akan menunggu verifikasi pengelola.</span>
                </div>
              </div>
            </div>
          </div>
        </aside>

      </div>
    </form>

  </main>

  <!-- MOBILE BOTTOM STICKY FLOATING ACTION BAR -->
  <aside class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#dbe2ff] p-3 px-4 shadow-[0_-8px_25px_rgba(59,35,20,0.12)]">
    <div class="max-w-xl mx-auto flex items-center justify-between gap-3">
      <div>
        <span class="text-[10px] uppercase font-black tracking-wider text-[#64708d] block leading-none">Total Pembayaran</span>
        <div id="mobile-grand-total" class="text-base sm:text-lg font-black text-[#ef5aa3] mt-0.5 leading-tight">Rp 0</div>
      </div>
      <button type="button" onclick="handleBookingAction()"
        class="shine px-5 py-2.5 bg-[#ef5aa3] hover:bg-[#C90040] text-white font-black rounded-xl text-xs sm:text-sm shadow-md active:scale-95 flex items-center gap-1.5 transition-all">
        <span id="mobile-booking-action-label">Lanjut</span>
        <i class="fa-solid fa-arrow-right text-xs"></i>
      </button>
    </div>
  </aside>

  <!-- MODAL REVIEW DATA RESERVASI SEBELUM SUBMIT -->
  <div id="modal-review-booking" 
       onclick="if(event.target.id === 'modal-review-booking') closeReviewModal();"
       class="fixed inset-0 z-[1000] hidden items-center justify-center p-3 sm:p-4 bg-[#142451]/75 backdrop-blur-sm overflow-y-auto">
    <div class="bg-white w-full max-w-lg rounded-[2rem] p-5 sm:p-7 shadow-2xl border border-[#dbe2ff] my-auto max-h-[94vh] flex flex-col transform transition-all duration-200">
      
      <!-- HEADER MODAL -->
      <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#dbe2ff]">
        <div class="flex items-center gap-3">
          <div class="w-11 h-11 rounded-2xl bg-[#3157e7]/15 text-[#3157e7] flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-clipboard-check"></i>
          </div>
          <div>
            <h3 class="text-lg sm:text-xl font-black text-[#142451] leading-tight">Periksa Data Reservasi</h3>
            <p class="text-[11px] sm:text-xs text-[#64708d] mt-0.5">Pastikan kontak & tanggal sudah sesuai sebelum memproses tiket.</p>
          </div>
        </div>
        <button type="button" onclick="closeReviewModal()" 
          class="w-8 h-8 rounded-full bg-[#f4f6ff] hover:bg-[#dbe2ff] text-[#64708d] flex items-center justify-center text-xs transition-colors shrink-0"
          title="Tutup dialog">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>

      <!-- KONTEN RINCIAN (SCROLLABLE UNTUK DEVICE LAYAR PENDEK) -->
      <div class="overflow-y-auto py-4 space-y-3 pr-1 text-xs sm:text-sm">
        
        <!-- CARD UNIT & JADWAL -->
        <div class="bg-[#f4f6ff] rounded-2xl p-4 border border-[#dbe2ff] space-y-2">
          <div class="flex items-center justify-between gap-3 border-b border-[#dbe2ff]/70 pb-2">
            <span class="text-[11px] font-bold text-[#64708d] shrink-0">Unit Kamar</span>
            <span class="font-black text-[#142451] text-right truncate">{{ $kamar->room }} - {{ $namaKosan }}</span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-[11px] font-bold text-[#64708d] shrink-0">Tanggal Check-in</span>
            <span id="review-modal-tanggal" class="font-extrabold text-[#142451] text-right">-</span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-[11px] font-bold text-[#64708d] shrink-0">Durasi Sewa</span>
            <span id="review-modal-durasi" class="font-extrabold text-[#ef5aa3] text-right">-</span>
          </div>
        </div>

        <!-- CARD DATA DIRI PENYEWA -->
        <div class="bg-white rounded-2xl p-4 border border-[#dbe2ff] space-y-2.5 shadow-sm">
          <div class="flex items-center justify-between">
            <span class="text-[10px] uppercase tracking-wider font-black text-[#ef5aa3]">
              <i class="fa-solid fa-address-card mr-1"></i> Data Kontak Penerima Tiket
            </span>
            <span class="text-[10px] text-[#3157e7] font-bold bg-[#3157e7]/10 px-2.5 py-0.5 rounded-full">
              Penting
            </span>
          </div>
          <div class="space-y-2 pt-1">
            <div class="flex items-start justify-between gap-3">
              <span class="text-[11px] font-bold text-[#64708d] shrink-0">Nama Lengkap</span>
              <span id="review-modal-nama" class="font-extrabold text-[#142451] text-right break-words">-</span>
            </div>
            <div class="flex items-start justify-between gap-3">
              <span class="text-[11px] font-bold text-[#64708d] shrink-0">WhatsApp / HP</span>
              <span id="review-modal-wa" class="font-mono font-extrabold text-[#3157e7] text-right break-words">-</span>
            </div>
            <div class="flex items-start justify-between gap-3">
              <span class="text-[11px] font-bold text-[#64708d] shrink-0">Email Penerima</span>
              <span id="review-modal-email" class="font-extrabold text-[#142451] text-right break-words text-xs">-</span>
            </div>
          </div>
        </div>

        <!-- CARD PEMBAYARAN -->
        <div class="bg-[#142451] text-white rounded-2xl p-4 space-y-2 shadow-md">
          <div class="flex items-center justify-between gap-3 text-xs">
            <span class="text-white/60 font-bold shrink-0">Metode Bayar</span>
            <span id="review-modal-metode" class="font-bold text-white text-right truncate">-</span>
          </div>
          <div class="flex items-center justify-between gap-3 pt-2 border-t border-white/10">
            <span class="text-[10px] uppercase tracking-wider text-white/60 font-bold shrink-0">Total Pembayaran</span>
            <span id="review-modal-total" class="text-lg sm:text-xl font-black text-[#3157e7] text-right">Rp 0</span>
          </div>
        </div>

        <!-- PERINGATAN EMAIL & WA -->
        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] leading-relaxed flex items-start gap-2">
          <i class="fa-solid fa-circle-exclamation text-amber-600 mt-0.5 shrink-0"></i>
          <span>Konfirmasi permohonan dikirim ke email akun. Tiket resmi diterbitkan setelah booking disetujui pengelola.</span>
        </div>

      </div>

      <!-- FOOTER TOMBOL AKSI -->
      <div class="pt-3 border-t border-[#dbe2ff] grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <button type="button" onclick="cancelReviewAndEdit()"
          class="w-full py-3.5 px-4 bg-[#f4f6ff] hover:bg-[#dbe2ff] text-[#5D483A] font-bold rounded-2xl transition-all border border-[#dbe2ff] text-xs sm:text-sm flex items-center justify-center gap-1.5 active:scale-95">
          <i class="fa-solid fa-pen-to-square text-xs"></i>
          <span>Kembali ke Form</span>
        </button>

        <button type="button" id="btn-modal-confirm-submit" onclick="executeFinalBookingSubmit()"
          class="shine w-full py-3.5 px-4 bg-[#ef5aa3] hover:bg-[#C90040] text-white font-black rounded-2xl transition-all shadow-md text-xs sm:text-sm flex items-center justify-center gap-1.5 active:scale-95">
          <span>Ya, Lanjutkan Booking</span>
          <i class="fa-solid fa-arrow-right text-xs"></i>
        </button>
      </div>

    </div>
  </div>

  <!-- 4. MODAL POP-UP FAILED BOOKING / VALIDATION ERROR -->
  @if (session('failed') || (isset($errors) && $errors->any()))
    <div id="flash-failed-modal" class="fixed inset-0 bg-[#142451]/70 backdrop-blur-sm z-[999] flex items-center justify-center p-4">
      <div class="bg-white w-full max-w-md rounded-[2rem] p-6 sm:p-8 shadow-2xl relative space-y-5 border border-[#dbe2ff]">
        <button type="button" onclick="closeFailedModal()"
          class="absolute top-5 right-5 w-9 h-9 rounded-full bg-[#f4f6ff] flex items-center justify-center text-[#64708d] hover:bg-[#dbe2ff] transition-colors">
          <i class="fa-solid fa-xmark text-sm"></i>
        </button>

        <div class="text-center">
          <div class="w-16 h-16 rounded-2xl bg-[#ef5aa3]/10 text-[#ef5aa3] flex items-center justify-center mx-auto mb-4">
            <i class="fa-solid fa-circle-xmark text-3xl"></i>
          </div>
          <h3 class="text-2xl font-black text-[#142451]">Booking Belum Berhasil</h3>
          <div class="text-xs sm:text-sm text-[#53617f] mt-2 leading-6 space-y-1.5 text-left bg-[#f4f6ff] border border-[#dbe2ff] rounded-xl p-3.5">
            @if (session('failed'))
              <p class="flex items-start gap-2">
                <i class="fa-solid fa-circle-exclamation text-[#ef5aa3] mt-0.5 shrink-0"></i>
                <span>{{ session('failed') }}</span>
              </p>
            @endif
            @if (isset($errors) && $errors->any())
              @foreach ($errors->all() as $err)
                <p class="flex items-start gap-2">
                  <i class="fa-solid fa-circle-exclamation text-[#ef5aa3] mt-0.5 shrink-0"></i>
                  <span>{{ $err }}</span>
                </p>
              @endforeach
            @endif
          </div>
        </div>

        <button type="button" onclick="closeFailedModal()"
          class="w-full py-3.5 bg-[#ef5aa3] hover:bg-[#C90040] text-white font-black rounded-2xl transition-all shadow-md active:scale-95 text-xs sm:text-sm">
          Tutup & Coba Lagi
        </button>
      </div>
    </div>
  @endif

  @include('frontend.tenant.partials.footer')

  <!-- Flatpickr JS & Locale ID -->
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>

  <script>
    let currentPaymentType = '{{ $defaultPaymentType }}';
    const initialBookingStep = @if(session('failed') || $errors->has('start_date') || $errors->has('start_time') || $errors->has('bulan')) 1 @elseif($errors->has('payment_method') || $errors->has('proof_of_transfer') || $errors->has('cf-turnstile-response')) 2 @else 0 @endif;
    let currentBookingStep = initialBookingStep;
    let highestBookingStep = initialBookingStep;
    const allPaymentMethods = @json($methodsList->keyBy('code'));
    let uploadedFileBase64 = '';
    let fpInstance = null;

    const kamarPriceData = @json($kamar->priceKamar);
    const cumulativeDiscountVal = parseFloat("{{ $kamar->cumulative_discount ?? 0 }}") || 0;
    const bookedRanges = @json($bookedRanges);
    const firstAvailableDateStr = "{{ $firstAvailableDate }}";

    function selectDurationPackage(value) {
      const durationInput = document.getElementById('durasi-bulan');
      if (!durationInput) return;
      durationInput.value = String(value);
      document.querySelectorAll('[data-duration-choice]').forEach((button) => {
        const isSelected = button.dataset.durationChoice === String(value);
        button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        button.classList.toggle('border-[#ef5aa3]', isSelected);
        button.classList.toggle('bg-rose-50', isSelected);
        button.classList.toggle('ring-2', isSelected);
        button.classList.toggle('ring-[#ef5aa3]/15', isSelected);
        button.classList.toggle('border-[#dbe2ff]', !isSelected);
        button.classList.toggle('bg-white', !isSelected);
      });
      durationInput.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function selectQuickDate(dateStr) {
      if (fpInstance) {
        fpInstance.setDate(dateStr, true);
        fpInstance.jumpToDate(dateStr);
      }
    }

    document.addEventListener("DOMContentLoaded", function() {
      // Initialize Flatpickr with preloaded booked ranges and swipe gestures
      fpInstance = flatpickr("#input-tanggal", {
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "j F Y",
        minDate: "today",
        locale: "id",
        disable: bookedRanges,
        defaultDate: document.getElementById('input-tanggal').value || null,
        appendTo: document.body,
        position: "auto left",
        onReady: function(selectedDates, dateStr, instance) {
          if (firstAvailableDateStr) {
            instance.jumpToDate(firstAvailableDateStr);
          }
          attachFlatpickrSwipe(instance);
        },
        onOpen: function(selectedDates, dateStr, instance) {
          if (!instance.selectedDates.length && firstAvailableDateStr) {
            instance.jumpToDate(firstAvailableDateStr);
          }
        }
      });

      // Enable touch swipe / drag gestures between months on mobile & tablet
      function attachFlatpickrSwipe(instance) {
        if (!instance || !instance.calendarContainer) return;
        const container = instance.calendarContainer;
        let startX = 0;
        let endX = 0;

        container.addEventListener('touchstart', function(e) {
          startX = e.changedTouches[0].screenX;
        }, { passive: true });

        container.addEventListener('touchend', function(e) {
          endX = e.changedTouches[0].screenX;
          const deltaX = endX - startX;
          if (Math.abs(deltaX) > 35) {
            if (deltaX < 0) {
              instance.changeMonth(1); // Swipe left -> Next month
            } else {
              instance.changeMonth(-1); // Swipe right -> Previous month
            }
          }
        }, { passive: true });
      }

      const durationInputs = ['durasi-jam', 'durasi-hari', 'durasi-minggu', 'durasi-bulan', 'durasi-tahun'];

      durationInputs.forEach(id => {
        const inputEl = document.getElementById(id);

        if (inputEl) {
          inputEl.addEventListener('input', calculateRealtimePrice);
          inputEl.addEventListener('change', calculateRealtimePrice);
        }
      });

      calculateRealtimePrice();
      setBookingStep(initialBookingStep, initialBookingStep > 0);

      const bookingForm = document.getElementById('booking-form');
      const submitBtn = document.getElementById('btn-submit-booking');

      if (bookingForm && submitBtn) {
        bookingForm.addEventListener('submit', function(e) {
          const fileInput = document.getElementById('file-bukti');
          if (currentPaymentType === 'transfer' && (!fileInput || !fileInput.files || fileInput.files.length === 0)) {
            e.preventDefault();
            alert('Silakan unggah bukti transfer / resi pembayaran terlebih dahulu sebelum melanjutkan reservasi.');
            document.getElementById('file-bukti')?.closest('.border-dashed')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return false;
          }
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-sm"></i> <span>Memproses Pesanan...</span>';
        });
      }

      // Inisialisasi tampilan metode pembayaran QRIS/Bank secara instan
      toggleQrisDisplay();
    });

    function calculateRealtimePrice() {
      const bulan = parseInt(document.getElementById('durasi-bulan')?.value) || 0;
      const tahun = parseInt(document.getElementById('durasi-tahun')?.value) || 0;

      const durationMap = {
        'bulan': bulan,
        'tahun': tahun
      };

      const filledCategories = Object.keys(durationMap).filter(cat => durationMap[cat] > 0);
      const isSingleInput = filledCategories.length === 1;
      const isMultipleInputs = filledCategories.length > 1;

      let totalBasePrice = 0;
      let totalDiscountAmount = 0;
      let durationTexts = [];

      function getCategoryPriceAndDiscount(categoryName) {
        if (!kamarPriceData || !Array.isArray(kamarPriceData)) {
          return { price: 0, discount: 0 };
        }

        const key = categoryName.toLowerCase().trim();

        const found = kamarPriceData.find(item => {
          const itemCat = (item.kategori || '').toLowerCase().trim();
          return itemCat === key || itemCat.startsWith(key) || key.startsWith(itemCat);
        });

        if (found) {
          return {
            price: parseFloat(found.price) || 0,
            discount: parseFloat(found.discount) || 0
          };
        }

        return { price: 0, discount: 0 };
      }

      Object.keys(durationMap).forEach(cat => {
        const qty = durationMap[cat];

        if (qty > 0) {
          const label = cat === 'bulan' && qty === 12 ? '1 Tahun' : `${qty} Bulan`;
          durationTexts.push(label);

          let priceCategory = cat;
          let priceQuantity = qty;
          if (cat === 'bulan' && qty === 6 && getCategoryPriceAndDiscount('6bulan').price > 0) {
            priceCategory = '6bulan';
            priceQuantity = 1;
          } else if (cat === 'bulan' && qty === 12 && getCategoryPriceAndDiscount('tahun').price > 0) {
            priceCategory = 'tahun';
            priceQuantity = 1;
          }

          const pInfo = getCategoryPriceAndDiscount(priceCategory);
          const categorySubtotal = pInfo.price * priceQuantity;

          totalBasePrice += categorySubtotal;

          if (isSingleInput) {
            let discVal = pInfo.discount;
            if (discVal <= 0 && priceCategory === 'bulan') {
              discVal = cumulativeDiscountVal;
            }

            if (discVal > 0) {
              if (discVal <= 100) {
                totalDiscountAmount = (categorySubtotal * discVal) / 100;
              } else {
                totalDiscountAmount = discVal * priceQuantity;
              }
            }
          }
        }
      });

      if (isMultipleInputs && cumulativeDiscountVal > 0) {
        if (cumulativeDiscountVal <= 100) {
          totalDiscountAmount = (totalBasePrice * cumulativeDiscountVal) / 100;
        } else {
          totalDiscountAmount = cumulativeDiscountVal;
        }
      }

      if (totalDiscountAmount > totalBasePrice) {
        totalDiscountAmount = totalBasePrice;
      }

      const priceAfterDiscount = totalBasePrice - totalDiscountAmount;
      const grandTotal = priceAfterDiscount;

      const durasiTextElem = document.getElementById('summary-durasi-text');
      const subtotalElem = document.getElementById('summary-subtotal');
      const grandTotalElem = document.getElementById('summary-grand-total');

      if (durasiTextElem) {
        durasiTextElem.textContent = durationTexts.length > 0 ? durationTexts.join(', ') : '0 Durasi';
      }

      if (subtotalElem) {
        subtotalElem.textContent = formatRupiah(totalBasePrice);
      }

      const discountRow = document.getElementById('summary-discount-row');
      const discountAmountText = document.getElementById('summary-discount-amount');

      if (discountRow) {
        if (totalDiscountAmount > 0) {
          discountRow.classList.remove('hidden');

          if (discountAmountText) {
            discountAmountText.textContent = `- ${formatRupiah(totalDiscountAmount)}`;
          }
        } else {
          discountRow.classList.add('hidden');
        }
      }

      if (grandTotalElem) {
        grandTotalElem.textContent = formatRupiah(grandTotal);
      }

      const mobileGrandTotal = document.getElementById('mobile-grand-total');
      if (mobileGrandTotal) {
        mobileGrandTotal.textContent = formatRupiah(grandTotal);
      }

      const bankNominal = document.getElementById('bank-nominal-transfer');
      if (bankNominal) {
        bankNominal.textContent = formatRupiah(grandTotal);
      }

      const hiddenTotalPrice = document.getElementById('input-hidden-total-price');

      if (hiddenTotalPrice) {
        hiddenTotalPrice.value = grandTotal;
      }
    }

    function formatRupiah(number) {
      return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
      }).format(number);
    }

    window.addEventListener('load', () => {
      const loader = document.getElementById('page-loader');

      if (loader) {
        loader.style.width = '100%';

        setTimeout(() => {
          loader.style.opacity = '0';
        }, 400);
      }

      toggleQrisDisplay();
    });

    function toggleQrisDisplay() {
      const selectBank = document.getElementById('select-bank');
      const qrisDisplay = document.getElementById('qris-display');
      const bankCard = document.getElementById('bank-transfer-card');
      const bankBadge = document.getElementById('bank-badge-name');
      const bankNameLabel = document.getElementById('bank-name-label');
      const bankAccNo = document.getElementById('bank-account-number');
      const bankAccHolder = document.getElementById('bank-account-holder');
      const bankInstructions = document.getElementById('bank-instructions-text');
      const optionalQrContainer = document.getElementById('bank-optional-qr-container');
      const optionalQrImg = document.getElementById('bank-optional-qr-img');

      const qrisImageEl = document.getElementById('qris-image-el');
      const qrisImageContainer = document.getElementById('qris-image-container');
      const qrisUnavailable = document.getElementById('qris-unavailable');
      const qrisTitleLabel = document.getElementById('qris-title-label');
      const qrisInstructionsLabel = document.getElementById('qris-instructions-label');
      const btnDownloadQris = document.getElementById('btn-download-qris');

      if (!selectBank) return;

      const code = selectBank.value;
      const method = allPaymentMethods[code];
      if (!method) return;

      if (method.type === 'qris') {
        if (qrisDisplay) qrisDisplay.classList.remove('hidden');
        if (bankCard) bankCard.classList.add('hidden');

        if (qrisTitleLabel) qrisTitleLabel.textContent = `Scan & bayar via ${method.name}`;
        if (qrisInstructionsLabel && method.instructions) {
          qrisInstructionsLabel.textContent = method.instructions;
        }

        const qrSrc = method.type === 'qris' ? (method.qr_image_url || '') : '';
        if (qrisImageEl) qrisImageEl.src = qrSrc;
        if (qrisImageContainer) qrisImageContainer.classList.toggle('hidden', !qrSrc);
        if (qrisUnavailable) qrisUnavailable.classList.toggle('hidden', Boolean(qrSrc));
        if (btnDownloadQris) {
          btnDownloadQris.href = qrSrc;
          btnDownloadQris.download = `QRIS-${method.code}.png`;
          btnDownloadQris.classList.toggle('hidden', !qrSrc);
        }
      } else {
        // Tipe bank atau ewallet
        if (qrisDisplay) qrisDisplay.classList.add('hidden');
        if (bankCard) {
          bankCard.classList.remove('hidden');
          if (bankBadge) bankBadge.textContent = method.bank_code || method.code.toUpperCase().slice(0, 4);
          if (bankNameLabel) bankNameLabel.textContent = `Transfer ${method.name}`;
          if (bankAccNo) bankAccNo.textContent = method.account_number || '-';
          if (bankAccHolder) bankAccHolder.textContent = method.account_holder ? `a/n ${method.account_holder}` : '';
          if (bankInstructions && method.instructions) {
            bankInstructions.textContent = method.instructions;
          }

          if (method.qr_image_url && optionalQrContainer && optionalQrImg) {
            optionalQrImg.src = method.qr_image_url;
            optionalQrContainer.classList.remove('hidden');
          } else if (optionalQrContainer) {
            optionalQrContainer.classList.add('hidden');
          }
        }
      }
    }

    function copyToClipboard(text, btnId, successMsg) {
      const cleanText = text.replace(/[^0-9]/g, '') || text;
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(cleanText).then(() => showBtnFeedback(btnId, successMsg)).catch(() => fallbackClipboardCopy(cleanText, btnId, successMsg));
      } else {
        fallbackClipboardCopy(cleanText, btnId, successMsg);
      }
    }

    function copyNominalTransfer() {
      const hiddenPrice = document.getElementById('input-hidden-total-price');
      const nominal = hiddenPrice ? hiddenPrice.value : '0';
      copyToClipboard(nominal, 'btn-copy-nominal', 'Tersalin! âœ…');
    }

    function fallbackClipboardCopy(text, btnId, successMsg) {
      const ta = document.createElement("textarea");
      ta.value = text;
      ta.style.position = "fixed";
      ta.style.left = "-999999px";
      document.body.appendChild(ta);
      ta.focus();
      ta.select();
      try {
        document.execCommand('copy');
        showBtnFeedback(btnId, successMsg);
      } catch(e) {}
      document.body.removeChild(ta);
    }

    function showBtnFeedback(btnId, msg) {
      const btn = document.getElementById(btnId);
      if (!btn) return;
      const span = btn.querySelector('span');
      if (span) {
        const orig = span.textContent;
        span.textContent = msg || 'Tersalin! âœ…';
        btn.classList.add('bg-emerald-600');
        setTimeout(() => {
          span.textContent = orig;
          btn.classList.remove('bg-emerald-600');
        }, 2000);
      }
    }

    function scrollToSection(id) {
      const element = document.getElementById(id);

      if (element) {
        const offset = 150;
        const top = element.getBoundingClientRect().top + window.scrollY - offset;

        window.scrollTo({
          top,
          behavior: 'smooth'
        });
      }
    }

    const bookingStepSections = ['sec-data-diri', 'sec-durasi', 'sec-pembayaran'];
    const bookingStepLabels = ['Informasi Penyewa', 'Durasi & Tanggal', 'Pembayaran'];

    function updateBookingStepUI() {
      const stepColors = ['#ef5aa3', '#3157e7', '#3157e7'];

      bookingStepSections.forEach((sectionId, index) => {
        const section = document.getElementById(sectionId);
        const button = document.getElementById(`step-btn-${index + 1}`);
        if (section) section.hidden = index !== currentBookingStep;
        if (!button) return;

        const circle = button.querySelector('span:first-child');
        const labelSpans = button.querySelectorAll('span span');
        const isCurrent = index === currentBookingStep;
        const isReached = index <= highestBookingStep;

        button.disabled = !isReached;
        button.setAttribute('aria-current', isCurrent ? 'step' : 'false');
        button.classList.toggle('cursor-not-allowed', !isReached);
        button.classList.toggle('opacity-50', !isReached);

        if (circle) {
          circle.style.backgroundColor = isCurrent ? stepColors[index] : (index < currentBookingStep ? '#3157e7' : '#dbe2ff');
          circle.style.color = isCurrent || index < currentBookingStep ? '#FFFFFF' : '#53617f';
        }

        if (labelSpans[0]) labelSpans[0].style.color = isCurrent ? stepColors[index] : '#64708d';
        if (labelSpans[1]) labelSpans[1].style.color = isCurrent ? '#142451' : '#53617f';
        button.style.transform = isCurrent ? 'translateY(-2px)' : '';
      });

      const stepLabel = document.getElementById('booking-step-label');
      if (stepLabel) {
        stepLabel.textContent = `Langkah ${currentBookingStep + 1} dari 3 · ${bookingStepLabels[currentBookingStep]}`;
      }

      const actionLabel = currentBookingStep === 0
        ? 'Lanjut ke Durasi'
        : currentBookingStep === 1
          ? 'Lanjut ke Pembayaran'
          : 'Periksa Pesanan';
      const desktopLabel = document.getElementById('desktop-booking-action-label');
      const mobileLabel = document.getElementById('mobile-booking-action-label');
      if (desktopLabel) desktopLabel.textContent = actionLabel;
      if (mobileLabel) mobileLabel.textContent = actionLabel;

      const activeSection = document.getElementById(bookingStepSections[currentBookingStep]);
      if (activeSection) activeSection.classList.add('active');
    }

    function setBookingStep(step, shouldScroll = true) {
      if (step < 0 || step >= bookingStepSections.length || step > highestBookingStep) return;

      currentBookingStep = step;
      updateBookingStepUI();

      if (shouldScroll) {
        scrollToSection(bookingStepSections[step]);
      }
    }

    function goToBookingStep(step) {
      setBookingStep(step);
    }

    function handleBookingAction() {
      if (!validateCurrentBookingStep()) return;

      if (currentBookingStep < bookingStepSections.length - 1) {
        highestBookingStep = Math.max(highestBookingStep, currentBookingStep + 1);
        setBookingStep(currentBookingStep + 1);
        return;
      }

      triggerBookingReview();
    }

    function selectPaymentOption(type) {
      currentPaymentType = type;

      const optTransfer = document.getElementById('opt-transfer');
      const optCod = document.getElementById('opt-cod');
      const transferContainer = document.getElementById('transfer-method-container');
      const codContainer = document.getElementById('cod-method-container');

      const transferIcon = optTransfer?.querySelector('i');
      const codIcon = optCod?.querySelector('i');

      if (type === 'transfer') {
        optTransfer.className = "payment-option p-5 rounded-2xl border-2 border-[#ef5aa3] bg-[#ef5aa3]/5 text-left shadow-sm";
        optCod.className = "payment-option p-5 rounded-2xl border border-[#dbe2ff] bg-white text-left";

        if (transferIcon) {
          transferIcon.className = "fa-solid fa-circle-check text-[#ef5aa3]";
        }

        if (codIcon) {
          codIcon.className = "fa-regular fa-circle text-[#9A887A]";
        }

        transferContainer.classList.remove('hidden');
        codContainer.classList.add('hidden');

        const selectBank = document.getElementById('select-bank');
        const paymentInput = document.getElementById('input-payment-method');
        if (paymentInput) {
          paymentInput.value = selectBank ? selectBank.value : 'qris';
        }
      } else {
        optCod.className = "payment-option p-5 rounded-2xl border-2 border-[#3157e7] bg-[#3157e7]/5 text-left shadow-sm";
        optTransfer.className = "payment-option p-5 rounded-2xl border border-[#dbe2ff] bg-white text-left";

        if (codIcon) {
          codIcon.className = "fa-solid fa-circle-check text-[#3157e7]";
        }

        if (transferIcon) {
          transferIcon.className = "fa-regular fa-circle text-[#9A887A]";
        }

        transferContainer.classList.add('hidden');
        codContainer.classList.remove('hidden');

        const paymentInput = document.getElementById('input-payment-method');
        if (paymentInput) {
          paymentInput.value = 'cash';
        }
      }
    }

    function updateSelectedBank(val) {
      if (currentPaymentType === 'transfer') {
        const paymentInput = document.getElementById('input-payment-method');
        if (paymentInput) {
          paymentInput.value = val;
        }
      }
    }

    function handleFileUpload(event) {
      const file = event.target.files[0];

      if (file) {
        if (file.size > 5 * 1024 * 1024) {
          alert('Ukuran file maksimal 5MB!');
          event.target.value = '';
          return;
        }

        const reader = new FileReader();

        reader.onload = function(e) {
          uploadedFileBase64 = e.target.result;

          document.getElementById('upload-placeholder').classList.add('hidden');

          const previewContainer = document.getElementById('upload-preview');
          previewContainer.classList.remove('hidden');
          previewContainer.classList.add('flex');

          document.getElementById('preview-img').src = uploadedFileBase64;
          document.getElementById('preview-filename').textContent = file.name;
        };

        reader.readAsDataURL(file);
      }
    }

    function closeFailedModal() {
      const modal = document.getElementById('flash-failed-modal');

      if (modal) {
        modal.remove();
      }
    }

    const revealElements = document.querySelectorAll('.reveal');

    const revealOnScroll = () => {
      const windowHeight = window.innerHeight;

      revealElements.forEach((el, index) => {
        if (el.getBoundingClientRect().top < windowHeight - 70) {
          el.style.transitionDelay = `${Math.min(index * 45, 250)}ms`;
          el.classList.add('active');
        }
      });
    };

    // --- FITUR PRE-SUBMISSION CONFIRMATION MODAL ---
    let isFinalBookingSubmitting = false;

    function formatReviewIndonesianDate(dateStr) {
      if (!dateStr) return '-';
      const parts = dateStr.split('-');
      if (parts.length !== 3) return dateStr;
      const year = parts[0];
      const monthIdx = parseInt(parts[1], 10) - 1;
      const day = parseInt(parts[2], 10);
      const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      const jamVal = document.getElementById('input-jam')?.value || '13:00';
      return `${day} ${months[monthIdx] || ''} ${year} (pkl ${jamVal} WIB)`;
    }

    function getReviewPaymentMethodLabel() {
      if (currentPaymentType === 'cod') {
        const cashM = Object.values(allPaymentMethods).find(m => m.type === 'cash');
        return cashM ? cashM.name : 'Bayar di Tempat (COD / Tunai)';
      }
      const bankSelect = document.getElementById('select-bank');
      const selectedBankVal = bankSelect ? bankSelect.value : '';
      if (allPaymentMethods[selectedBankVal]) {
        const m = allPaymentMethods[selectedBankVal];
        if (m.type === 'qris') {
          return m.name;
        }
        return `${m.name} (${m.account_number || 'Transfer'})`;
      }
      return 'Transfer Online';
    }

    function validateCurrentBookingStep() {
      if (currentBookingStep === 0) {
        const nama = document.getElementById('booking-contact-name')?.textContent.trim() || '';
        const phone = document.getElementById('booking-contact-phone')?.textContent.trim() || '';
        const email = document.getElementById('booking-contact-email')?.textContent.trim() || '';

        if (!nama || !phone || phone === 'Belum diisi' || !email) {
          alert('Lengkapi nama, nomor WhatsApp, dan email pada informasi akun sebelum melanjutkan.');
          return false;
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
          alert('Format email pada akun Anda belum valid. Perbarui data akun sebelum melanjutkan.');
          return false;
        }

        return true;
      }

      if (currentBookingStep === 1) {
        const durationInput = document.getElementById('durasi-bulan');
        const dateInput = document.getElementById('input-tanggal');
        const timeInput = document.getElementById('input-jam');

        if (!durationInput || !durationInput.value) {
          alert('Pilih paket sewa terlebih dahulu.');
          durationInput?.focus();
          return false;
        }

        if (!dateInput || !dateInput.value.trim()) {
          alert('Pilih tanggal mulai masuk terlebih dahulu.');
          dateInput?.focus();
          if (fpInstance) fpInstance.open();
          return false;
        }

        if (!timeInput || !timeInput.value || !timeInput.checkValidity()) {
          alert('Pilih perkiraan jam check-in terlebih dahulu.');
          timeInput?.reportValidity();
          return false;
        }

        return true;
      }

      const paymentMethod = document.getElementById('input-payment-method')?.value;
      if (!paymentMethod) {
        alert('Pilih metode pembayaran terlebih dahulu.');
        return false;
      }

      if (currentPaymentType === 'transfer') {
        const fileBukti = document.getElementById('file-bukti');
        if (!fileBukti || !fileBukti.files || fileBukti.files.length === 0) {
          alert('Unggah bukti transfer atau resi pembayaran terlebih dahulu.');
          document.getElementById('upload-placeholder')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
          return false;
        }
      }

      @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
        const turnstileInput = document.querySelector('#booking-form [name="cf-turnstile-response"]');
        if (turnstileInput && !turnstileInput.value) {
          alert('Selesaikan verifikasi keamanan sebelum melanjutkan.');
          return false;
        }
      @endif

      return true;
    }

    function triggerBookingReview() {
      const namaVal = document.getElementById('booking-contact-name')?.textContent.trim() || '-';
      const waVal = document.getElementById('booking-contact-phone')?.textContent.trim() || '-';
      const emailVal = document.getElementById('booking-contact-email')?.textContent.trim() || '-';
      const tanggalVal = document.getElementById('input-tanggal')?.value.trim() || '';
      const durasiText = document.getElementById('summary-durasi-text')?.textContent.trim() || '1 Bulan';
      const grandTotalText = document.getElementById('summary-grand-total')?.textContent.trim() || 'Rp 0';

      document.getElementById('review-modal-nama').textContent = namaVal;
      document.getElementById('review-modal-wa').textContent = waVal;
      document.getElementById('review-modal-email').textContent = emailVal;
      document.getElementById('review-modal-tanggal').textContent = formatReviewIndonesianDate(tanggalVal);
      document.getElementById('review-modal-durasi').textContent = durasiText;
      document.getElementById('review-modal-metode').textContent = getReviewPaymentMethodLabel();
      document.getElementById('review-modal-total').textContent = grandTotalText;

      const modal = document.getElementById('modal-review-booking');
      if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
      }
    }

    function closeReviewModal() {
      const modal = document.getElementById('modal-review-booking');
      if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
      }
    }

    function cancelReviewAndEdit() {
      closeReviewModal();
      setBookingStep(2);
    }

    function executeFinalBookingSubmit() {
      if (isFinalBookingSubmitting) return;
      isFinalBookingSubmitting = true;

      const modalSubmitBtn = document.getElementById('btn-modal-confirm-submit');
      const sidebarSubmitBtn = document.getElementById('btn-submit-booking');

      if (modalSubmitBtn) {
        modalSubmitBtn.disabled = true;
        modalSubmitBtn.classList.add('opacity-75', 'cursor-not-allowed');
        modalSubmitBtn.innerHTML = `
          <svg class="animate-spin mr-2 h-4 w-4 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <span>Memproses Reservasi...</span>
        `;
      }

      if (sidebarSubmitBtn) {
        sidebarSubmitBtn.disabled = true;
        sidebarSubmitBtn.classList.add('opacity-75', 'cursor-not-allowed');
      }

      const bookingForm = document.getElementById('booking-form');
      if (bookingForm) {
        bookingForm.submit();
      }
    }

    const bookingForm = document.getElementById('booking-form');
    if (bookingForm) {
      bookingForm.addEventListener('submit', function(e) {
        if (!isFinalBookingSubmitting) {
          e.preventDefault();
          handleBookingAction();
        }
      });
    }

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeReviewModal();
      }
    });

    window.addEventListener('scroll', revealOnScroll, { passive: true });
    window.addEventListener('load', revealOnScroll);
  </script>
</body>
</html>

