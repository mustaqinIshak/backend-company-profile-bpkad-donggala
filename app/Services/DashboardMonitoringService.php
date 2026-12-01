<?php

namespace App\Services;

use App\Models\KerangkaKinerja;
use App\Models\RealisasiKinerja;
use App\Models\Bidang;
use Illuminate\Support\Collection;

class DashboardMonitoringService
{
    /**
     * Get ringkasan kinerja & anggaran for dashboard
     */
    public function getRingkasanKinerja(int $tahun, ?int $bidangId = null): array
    {
        // Fetch all kerangka
        $query = KerangkaKinerja::where('tahun_anggaran', $tahun);
        
        if ($bidangId) {
            $query->where('bidang_id', $bidangId);
        }

        $kerangkas = $query->with(['realisasiKinerjas', 'bidang'])->get();

        // Calculate KPI Cards
        $kpiCards = $this->calculateKpiCards($kerangkas);

        // Calculate trend per triwulan
        $trendPerTriwulan = $this->calculateTrendPerTriwulan($kerangkas);

        // Calculate perbandingan antar bidang
        $perbandinganBidang = $this->calculatePerbandinganBidang($tahun);

        // Get daftar realisasi butuh verifikasi (placeholder untuk Phase 2)
        $realisasiMenungguVerifikasi = $this->getRealisasiMenunggu($tahun, $bidangId);

        return [
            'tahun_anggaran' => $tahun,
            'bidang_id' => $bidangId,
            'kpi_cards' => $kpiCards,
            'trend_per_triwulan' => $trendPerTriwulan,
            'perbandingan_bidang' => $perbandinganBidang,
            'realisasi_menunggu_verifikasi' => $realisasiMenungguVerifikasi,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Calculate KPI summary cards
     */
    private function calculateKpiCards(Collection $kerangkas): array
    {
        $totalPaguMurni = $kerangkas->sum(fn($k) => (float)$k->pagu_indikatif);
        
        $totalRealisasiAnggaran = $kerangkas->flatMap(fn($k) => $k->realisasiKinerjas)
            ->sum(fn($r) => (float)$r->realisasi_anggaran);

        $persentaseSerapan = $totalPaguMurni > 0 
            ? round(($totalRealisasiAnggaran / $totalPaguMurni) * 100, 2)
            : 0;

        // Calculate rata-rata capaian kinerja
        $allRealisasi = $kerangkas->flatMap(fn($k) => $k->realisasiKinerjas);
        $totalPersentaseCapaian = $allRealisasi->sum(fn($r) => (float)($r->persentase_capaian ?? 0));
        $countRealisasi = $allRealisasi->count();
        $rataRataCapaian = $countRealisasi > 0 
            ? round($totalPersentaseCapaian / $countRealisasi, 2)
            : 0;

        // Count realisasi menunggu verifikasi (Phase 2 placeholder)
        $realisasiMenunggu = 0; // Will be: count where status = 'submitted'

        return [
            'total_pagu_murni' => [
                'label' => 'Total Pagu Murni',
                'value' => round($totalPaguMurni),
                'formatted' => 'Rp ' . number_format($totalPaguMurni, 0, ',', '.'),
                'color' => 'blue',
            ],
            'total_realisasi_anggaran' => [
                'label' => 'Total Realisasi Anggaran',
                'value' => round($totalRealisasiAnggaran),
                'formatted' => 'Rp ' . number_format($totalRealisasiAnggaran, 0, ',', '.'),
                'color' => 'green',
            ],
            'persentase_serapan' => [
                'label' => 'Persentase Serapan Anggaran',
                'value' => $persentaseSerapan,
                'formatted' => $persentaseSerapan . '%',
                'color' => $persentaseSerapan >= 80 ? 'green' : ($persentaseSerapan >= 50 ? 'yellow' : 'red'),
                'target' => 80,
            ],
            'rata_rata_capaian_kinerja' => [
                'label' => 'Rata-rata Capaian Kinerja',
                'value' => $rataRataCapaian,
                'formatted' => $rataRataCapaian . '%',
                'color' => $rataRataCapaian >= 90 ? 'green' : ($rataRataCapaian >= 70 ? 'yellow' : 'red'),
                'target' => 90,
            ],
            'realisasi_menunggu_verifikasi' => [
                'label' => 'Realisasi Menunggu Verifikasi',
                'value' => $realisasiMenunggu,
                'formatted' => (string)$realisasiMenunggu,
                'color' => $realisasiMenunggu > 0 ? 'orange' : 'gray',
            ],
        ];
    }

    /**
     * Calculate trend per triwulan (TW1-TW4)
     */
    private function calculateTrendPerTriwulan(Collection $kerangkas): array
    {
        $trend = [
            'tw1' => ['triwulan' => 1, 'target_kinerja_total' => 0, 'realisasi_kinerja_total' => 0, 'target_anggaran_total' => 0, 'realisasi_anggaran_total' => 0, 'count_realisasi' => 0],
            'tw2' => ['triwulan' => 2, 'target_kinerja_total' => 0, 'realisasi_kinerja_total' => 0, 'target_anggaran_total' => 0, 'realisasi_anggaran_total' => 0, 'count_realisasi' => 0],
            'tw3' => ['triwulan' => 3, 'target_kinerja_total' => 0, 'realisasi_kinerja_total' => 0, 'target_anggaran_total' => 0, 'realisasi_anggaran_total' => 0, 'count_realisasi' => 0],
            'tw4' => ['triwulan' => 4, 'target_kinerja_total' => 0, 'realisasi_kinerja_total' => 0, 'target_anggaran_total' => 0, 'realisasi_anggaran_total' => 0, 'count_realisasi' => 0],
        ];

        foreach ($kerangkas as $kerangka) {
            $target = (float)$kerangka->target_capaian;
            $pagu = (float)($kerangka->pagu_akhir ?: $kerangka->pagu_indikatif);

            foreach ($kerangka->realisasiKinerjas as $realisasi) {
                $tw = $realisasi->triwulan;
                $twKey = 'tw' . $tw;

                if (isset($trend[$twKey])) {
                    $trend[$twKey]['target_kinerja_total'] += $target;
                    $trend[$twKey]['realisasi_kinerja_total'] += (float)$realisasi->realisasi_capaian;
                    $trend[$twKey]['target_anggaran_total'] += $pagu;
                    $trend[$twKey]['realisasi_anggaran_total'] += (float)$realisasi->realisasi_anggaran;
                    $trend[$twKey]['count_realisasi']++;
                }
            }
        }

        // Calculate percentages
        foreach ($trend as &$tw) {
            $tw['persentase_capaian'] = $tw['target_kinerja_total'] > 0
                ? round(($tw['realisasi_kinerja_total'] / $tw['target_kinerja_total']) * 100, 2)
                : 0;

            $tw['persentase_serapan'] = $tw['target_anggaran_total'] > 0
                ? round(($tw['realisasi_anggaran_total'] / $tw['target_anggaran_total']) * 100, 2)
                : 0;
        }

        return array_values($trend);
    }

    /**
     * Calculate perbandingan antar bidang
     */
    private function calculatePerbandinganBidang(int $tahun): array
    {
        $bidangs = Bidang::with(['kerangkaKinerjas' => function ($q) use ($tahun) {
            $q->where('tahun_anggaran', $tahun)->with('realisasiKinerjas');
        }])->get();

        $comparison = [];

        foreach ($bidangs as $bidang) {
            $kerangkas = $bidang->kerangkaKinerjas;

            if ($kerangkas->isEmpty()) {
                continue;
            }

            $totalTarget = $kerangkas->sum(fn($k) => (float)$k->target_capaian);
            $totalRealisasi = $kerangkas->flatMap(fn($k) => $k->realisasiKinerjas)
                ->sum(fn($r) => (float)$r->realisasi_capaian);

            $totalPagu = $kerangkas->sum(fn($k) => (float)($k->pagu_akhir ?: $k->pagu_indikatif));
            $totalRealisasiAnggaran = $kerangkas->flatMap(fn($k) => $k->realisasiKinerjas)
                ->sum(fn($r) => (float)$r->realisasi_anggaran);

            $comparison[] = [
                'bidang_id' => $bidang->id,
                'bidang_nama' => $bidang->nama,
                'jumlah_kerangka' => $kerangkas->count(),
                'jumlah_realisasi' => $kerangkas->flatMap(fn($k) => $k->realisasiKinerjas)->count(),
                'persentase_capaian_kinerja' => $totalTarget > 0 
                    ? round(($totalRealisasi / $totalTarget) * 100, 2)
                    : 0,
                'persentase_serapan_anggaran' => $totalPagu > 0
                    ? round(($totalRealisasiAnggaran / $totalPagu) * 100, 2)
                    : 0,
                'total_pagu' => round($totalPagu),
                'total_realisasi_anggaran' => round($totalRealisasiAnggaran),
            ];
        }

        // Sort by serapan descending
        usort($comparison, fn($a, $b) => $b['persentase_serapan_anggaran'] <=> $a['persentase_serapan_anggaran']);

        return $comparison;
    }

    /**
     * Get daftar realisasi yang menunggu verifikasi
     * (Placeholder untuk Phase 2 - ketika status column ditambahkan)
     */
    private function getRealisasiMenunggu(int $tahun, ?int $bidangId = null): array
    {
        // Phase 2: WHERE status = 'submitted'
        // For now, return empty array as placeholder
        
        return [];
    }

    /**
     * Get dashboard data with forecast integration
     */
    public function getDashboardWithForecast(int $tahun, ?int $bidangId = null): array
    {
        $monitoring = $this->getRingkasanKinerja($tahun, $bidangId);
        
        // Add forecast service
        $forecastingService = new ForecastingService();
        $forecast = $forecastingService->generateForecastReport($tahun, $bidangId);

        return array_merge($monitoring, [
            'forecast' => $forecast,
        ]);
    }
}
