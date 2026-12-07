@extends('backend.dashboard.main')

@section('content')

@php
    $hour = (int)date('H');
    $greeting = $hour < 11 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 18 ? 'Selamat Sore' : 'Selamat Malam'));
    $sixMonthTotal = collect($revenueTrend ?? [])->sum('revenue');
@endphp

<div class="app-content-header">
  <div class="container-fluid">
    <div class="page-header-box dashboard-page-header">
      <div>
        <div class="d-flex align-items-center flex-wrap gap-2 mb-1.5">
          <span class="fs-8 text-muted d-inline-flex align-items-center gap-1.5">
            <i class="bi bi-calendar3 text-secondary"></i>
            <span>{{ \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y') }}</span>
          </span>
        </div>
        <h3 class="mb-0">{{ $greeting }}, {{ Auth::user()->name ?? 'Pengelola' }}</h3>
        <p class="text-muted">Pantau booking, okupansi, dan pendapatan operasional.</p>
      </div>
    </div>
  </div>
</div>

<div class="app-content">
  <div class="container-fluid">

    <!-- KPI OPERASIONAL -->
    <div class="kpi-stat-grid">
      <div class="kpi-stat-card dashboard-kpi-card dashboard-kpi-booking">
        <div class="kpi-stat-header">
          <span class="kpi-stat-label">Booking Perlu Ditindaklanjuti</span>
          <span class="kpi-stat-icon">
            <i class="bi bi-calendar-check"></i>
          </span>
        </div>
        <div class="kpi-stat-value">{{ $pendingBookingsCount }}</div>
        <div class="kpi-stat-meta">
          @if($pendingBookingsCount > 0)
            <span class="badge badge-subtle-warning">Menunggu tindakan</span>
          @else
            <span class="badge badge-subtle-success">Tidak ada antrean</span>
          @endif
          <a href="{{ route('admin.booking.index', ['status' => 'pending']) }}" class="ms-auto text-primary text-decoration-none fw-semibold">
            Tinjau booking <i class="bi bi-arrow-right-short"></i>
          </a>
        </div>
      </div>

      <div class="kpi-stat-card dashboard-kpi-card dashboard-kpi-occupancy">
        <div class="kpi-stat-header">
          <span class="kpi-stat-label">Tingkat Okupansi</span>
          <span class="kpi-stat-icon">
            <i class="bi bi-pie-chart"></i>
          </span>
        </div>
        <div class="kpi-stat-value">{{ $occupancyRate }}%</div>
        <div class="progress-thin mb-2">
          <div class="progress-bar-normal" style="width: {{ min(100, $occupancyRate) }}%;"></div>
        </div>
        <div class="kpi-stat-meta">
          <span><strong class="text-dark">{{ $occupiedKamar }}</strong> dari {{ $totalKamar }} kamar terisi</span>
        </div>
      </div>

      <div class="kpi-stat-card dashboard-kpi-card dashboard-kpi-revenue">
        <div class="kpi-stat-header">
          <span class="kpi-stat-label">Pendapatan Bulan Ini</span>
          <span class="kpi-stat-icon">
            <i class="bi bi-wallet2"></i>
          </span>
        </div>
        <div class="kpi-stat-value">Rp {{ number_format($currentMonthRevenue, 0, ',', '.') }}</div>
        <div class="kpi-stat-meta">
          <span>Periode {{ \Carbon\Carbon::now()->locale('id')->isoFormat('MMMM Y') }}</span>
        </div>
      </div>
    </div>

    <!-- GRAFIK PENDAPATAN & AKTIVITAS TERBARU -->
    <div class="row g-3 mb-4">
      <!-- Grafik Pendapatan 6 Bulan Terakhir -->
      <div class="col-12 col-lg-8">
        <div class="card h-100 dashboard-chart-card">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h5 class="card-title mb-0">Pendapatan 6 Bulan Terakhir</h5>
              <span class="fs-8 text-muted">Tren akumulasi penerimaan sewa kamar terkonfirmasi</span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge badge-subtle-secondary tabular-nums">
                Total 6 Bln: Rp {{ number_format($sixMonthTotal, 0, ',', '.') }}
              </span>
            </div>
          </div>
          <div class="card-body d-flex flex-column justify-content-center">
            <div style="min-height: 240px; position: relative; width: 100%;">
              <canvas id="revenueChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- Aktivitas Operasional Terbaru -->
      <div class="col-12 col-lg-4">
        <div class="card h-100 dashboard-activity-card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <div>
              <h5 class="card-title mb-0">Aktivitas Terbaru</h5>
              <span class="fs-8 text-muted">Log transaksi & pembaruan unit</span>
            </div>
          </div>
          <div class="card-body">
            <div class="dash-timeline">
              @forelse($recentActivities as $act)
                <div class="dash-timeline-item">
                  <div class="dash-timeline-dot"></div>
                  <div class="dash-timeline-time">{{ $act['time'] }}</div>
                  <div class="fs-8 fw-semibold text-dark">{{ $act['title'] }}</div>
                  <div class="fs-8 text-muted">{{ $act['property'] }}</div>
                </div>
              @empty
                <div class="text-center py-4 text-muted fs-8">
                  <i class="bi bi-clock-history fs-3 d-block mb-1.5 text-secondary opacity-50"></i>
                  Belum ada aktivitas operasional tercatat.
                </div>
              @endforelse
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- Chart.js for Minimalist Revenue Line Chart -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueChart');
    if (!ctx) return;

    const labels = {!! json_encode(array_column($revenueTrend, 'month')) !!};
    const values = {!! json_encode(array_column($revenueTrend, 'revenue')) !!};

    new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [{
          label: 'Pendapatan',
          data: values,
          borderColor: '#3157e7',
          borderWidth: 2,
          backgroundColor: 'rgba(49, 87, 231, 0.08)',
          fill: true,
          tension: 0.3,
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#3157e7',
          pointBorderWidth: 2,
          pointRadius: 3.5,
          pointHoverRadius: 5.5,
          pointHoverBackgroundColor: '#3157e7',
          pointHoverBorderColor: '#ffffff',
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#0f172a',
            titleFont: { family: 'Plus Jakarta Sans', size: 12, weight: 600 },
            bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
            padding: 10,
            cornerRadius: 6,
            displayColors: false,
            callbacks: {
              label: function(context) {
                return 'Rp ' + Number(context.raw).toLocaleString('id-ID');
              }
            }
          }
        },
        scales: {
          x: {
            grid: { display: false },
            border: { color: '#e2e8f0' },
            ticks: {
              color: '#64748b',
              font: { family: 'Plus Jakarta Sans', size: 11 }
            }
          },
          y: {
            beginAtZero: true,
            grid: {
              color: '#f1f5f9',
              drawBorder: false
            },
            border: { dash: [4, 4], color: 'transparent' },
            ticks: {
              color: '#64748b',
              font: { family: 'Plus Jakarta Sans', size: 11 },
              callback: function(value) {
                if (value >= 1000000) {
                  return 'Rp ' + (value / 1000000).toFixed(1) + ' jt';
                }
                if (value >= 1000) {
                  return 'Rp ' + (value / 1000).toFixed(0) + ' rb';
                }
                return 'Rp ' + value;
              }
            }
          }
        }
      }
    });
  });
</script>

@endsection
