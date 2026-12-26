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

        $kerangkas = $query->with(['realisasiKinerjas', 'bidang', 'riwayatPaguKinerjas.tahapanAnggaran'])->get();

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
        // persentase_capaian tidak tersimpan di tabel realisasi_kinerjas,
        // jadi hitung per realisasi dari realisasi_capaian / target_capaian.
        $totalPersentaseCapaian = 0;
        $countRealisasi = 0;

        foreach ($kerangkas as $kerangka) {
            $target = (float) $kerangka->target_capaian;

            foreach ($kerangka->realisasiKinerjas as $realisasi) {
                $totalPersentaseCapaian += $target > 0
                    ? ((float) $realisasi->realisasi_capaian / $target) * 100
                    : 0;
                $countRealisasi++;
            }
        }

        $rataRataCapaian = $countRealisasi > 0
            ? round($totalPersentaseCapaian / $countRealisasi, 2)
            : 0;

        // Count realisasi menunggu verifikasi (Phase 2 placeholder)
        $realisasiMenunggu = 0; // Will be: count where status = 'submitted'

        // Return as indexed array (not associative) to match frontend expectations
        return [
            [
                'label' => 'Total Pagu Murni',
                'value' => round($totalPaguMurni),
                'formatted' => 'Rp ' . number_format($totalPaguMurni, 0, ',', '.'),
                'color' => 'bg-blue-50',
            ],
            [
                'label' => 'Total Realisasi Anggaran',
                'value' => round($totalRealisasiAnggaran),
                'formatted' => 'Rp ' . number_format($totalRealisasiAnggaran, 0, ',', '.'),
                'color' => 'bg-green-50',
            ],
            [
                'label' => 'Persentase Serapan Anggaran',
                'value' => $persentaseSerapan,
                'formatted' => $persentaseSerapan . '%',
                'color' => $persentaseSerapan >= 80 ? 'bg-green-50' : ($persentaseSerapan >= 50 ? 'bg-yellow-50' : 'bg-red-50'),
            ],
            [
                'label' => 'Rata-rata Capaian Kinerja',
                'value' => $rataRataCapaian,
                'formatted' => $rataRataCapaian . '%',
                'color' => $rataRataCapaian >= 90 ? 'bg-green-50' : ($rataRataCapaian >= 70 ? 'bg-yellow-50' : 'bg-red-50'),
            ],
            [
                'label' => 'Realisasi Menunggu Verifikasi',
                'value' => $realisasiMenunggu,
                'formatted' => (string)$realisasiMenunggu,
                'color' => $realisasiMenunggu > 0 ? 'bg-orange-50' : 'bg-gray-50',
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
            $q->where('tahun_anggaran', $tahun)
                ->with(['realisasiKinerjas', 'riwayatPaguKinerjas.tahapanAnggaran']);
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
        $ringkasan = $this->getRingkasanKinerja($tahun, $bidangId);
        
        // Add forecast service
        $forecastingService = new ForecastingService();
        $forecastReport = $forecastingService->generateForecastReport($tahun, $bidangId);

        // Preload kerangka for transform to avoid N+1 queries
        $kerangkaIds = collect($forecastReport['forecasts'])->pluck('kerangka_kinerja_id')->all();
        $kerangkaMap = KerangkaKinerja::with([
                'indikator',
                'program',
                'kegiatan',
                'subKegiatan',
                'bidang',
                'realisasiKinerjas',
                'riwayatPaguKinerjas.tahapanAnggaran',
            ])
            ->whereIn('id', $kerangkaIds)
            ->get()
            ->keyBy('id');

        // Transform forecast items to match frontend ForecastData interface
        $transformedForecasts = collect($forecastReport['forecasts'])
            ->map(function ($forecast) use ($kerangkaMap) {
                return $this->transformForecastData(
                    $forecast,
                    $kerangkaMap->get($forecast['kerangka_kinerja_id'])
                );
            })
            ->values()
            ->all();

        // Transform forecast report to match frontend expectations
        $forecast = [
            'tahun_anggaran' => $forecastReport['tahun_anggaran'],
            'bidang_id' => $forecastReport['bidang_id'],
            'data' => $transformedForecasts,
            'summary' => $forecastReport['summary_statistics'],
        ];

        return [
            'ringkasan' => $ringkasan,
            'forecast' => $forecast,
        ];
    }

    /**
     * Get paginated forecast list.
     * Supports filters: search, sifat_indikator.
     */
    public function getForecastPaginated(
        int $tahun,
        ?int $bidangId = null,
        int $page = 1,
        int $perPage = 10,
        array $filters = []
    ): array {
        $baseQuery = KerangkaKinerja::query()
            ->where('tahun_anggaran', $tahun)
            ->with([
                'indikator',
                'program',
                'kegiatan',
                'subKegiatan',
                'bidang',
                'realisasiKinerjas',
                'riwayatPaguKinerjas.tahapanAnggaran',
            ])
            ->orderBy('jenis_level')
            ->orderBy('id');

        if ($bidangId) {
            $baseQuery->where('bidang_id', $bidangId);
        }

        $sifat = $filters['sifat_indikator'] ?? null;
        if (in_array($sifat, ['kumulatif', 'non_kumulatif'], true)) {
            $baseQuery->where('sifat_indikator', $sifat);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = "%{$search}%";
            $baseQuery->where(function ($q) use ($like) {
                $q->whereHas('indikator', fn($relation) => $relation->where('nama', 'like', $like))
                    ->orWhereHas('program', fn($relation) => $relation->where('nama', 'like', $like))
                    ->orWhereHas('kegiatan', fn($relation) => $relation->where('nama', 'like', $like))
                    ->orWhereHas('subKegiatan', fn($relation) => $relation->where('nama', 'like', $like));
            });
        }

        $forecastingService = new ForecastingService();

        // Summary is calculated over all filtered rows, not only current page
        $allKerangkas = (clone $baseQuery)->get();
        $allForecasts = [];
        foreach ($allKerangkas as $kerangka) {
            try {
                $allForecasts[] = $forecastingService->calculateForecastForKerangka($kerangka, $tahun);
            } catch (\Throwable $e) {
                \Log::warning("Forecast calculation failed for kerangka {$kerangka->id}: {$e->getMessage()}");
            }
        }
        $summary = $forecastingService->calculateAggregateStats($allForecasts);

        $paginator = $baseQuery->paginate($perPage, ['*'], 'page', $page);

        $data = collect($paginator->items())
            ->map(function (KerangkaKinerja $kerangka) use ($forecastingService, $tahun) {
                try {
                    $forecast = $forecastingService->calculateForecastForKerangka($kerangka, $tahun);
                    return $this->transformForecastData($forecast, $kerangka);
                } catch (\Throwable $e) {
                    \Log::warning("Forecast calculation failed for kerangka {$kerangka->id}: {$e->getMessage()}");
                    return null;
                }
            })
            ->filter()
            ->values()
            ->all();

        return [
            'tahun_anggaran' => $tahun,
            'bidang_id' => $bidangId,
            'data' => $data,
            'summary' => $summary,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'has_more_pages' => $paginator->hasMorePages(),
            ],
        ];
    }

    /**
     * Transform backend forecast structure to frontend ForecastData format
     */
    private function transformForecastData(array $backendForecast, ?KerangkaKinerja $kerangka = null): array
    {
        if (! $kerangka) {
            $kerangka = KerangkaKinerja::with(['indikator', 'program', 'kegiatan', 'subKegiatan', 'bidang', 'realisasiKinerjas'])
                ->find($backendForecast['kerangka_kinerja_id']);
        }

        $sifat = $backendForecast['kinerja']['sifat'] ?? ($kerangka?->sifat_indikator ?? 'non_kumulatif');

        // Build kerangka_nama from hierarchy
        $kerangka_nama = 'Kerangka ' . $backendForecast['kerangka_kinerja_id'];
        if ($kerangka) {
            if ($kerangka->indikator) {
                $kerangka_nama = $kerangka->indikator->nama;
            } elseif ($kerangka->jenis_level === 'sub_kegiatan' && $kerangka->subKegiatan) {
                $kerangka_nama = $kerangka->subKegiatan->nama;
            } elseif ($kerangka->jenis_level === 'kegiatan' && $kerangka->kegiatan) {
                $kerangka_nama = $kerangka->kegiatan->nama;
            } elseif ($kerangka->jenis_level === 'program' && $kerangka->program) {
                $kerangka_nama = $kerangka->program->nama;
            }
        }
        
        // Calculate percentages for display
        $kinerjaPercentage = 0;
        if (isset($backendForecast['kinerja']['tw4_projection']) && isset($backendForecast['kinerja']['target_tahunan'])) {
            $target = (float)$backendForecast['kinerja']['target_tahunan'];
            $projection = (float)$backendForecast['kinerja']['tw4_projection'];
            $kinerjaPercentage = $target > 0 ? round(($projection / $target) * 100, 2) : 0;
        }

        $anggaranPercentage = 0;
        if (isset($backendForecast['anggaran']['tw4_projection']) && isset($backendForecast['anggaran']['pagu_akhir'])) {
            $pagu = (float)$backendForecast['anggaran']['pagu_akhir'];
            $projection = (float)$backendForecast['anggaran']['tw4_projection'];
            $anggaranPercentage = $pagu > 0 ? round(($projection / $pagu) * 100, 2) : 0;
        }

        // Get realisasi hingga TW2
        $realisasiKinerjaHinggaTw2 = 0;
        $realisasiAnggaranHinggaTw2 = 0;
        
        if ($kerangka) {
            $realisasiTw1 = $kerangka->realisasiKinerjas->firstWhere('triwulan', 1);
            $realisasiTw2 = $kerangka->realisasiKinerjas->firstWhere('triwulan', 2);

            if ($sifat === 'kumulatif') {
                // Kumulatif: jumlahkan realisasi TW1 + TW2
                if ($realisasiTw1) $realisasiKinerjaHinggaTw2 += (float)$realisasiTw1->realisasi_capaian;
                if ($realisasiTw2) $realisasiKinerjaHinggaTw2 += (float)$realisasiTw2->realisasi_capaian;
            } else {
                // Non-kumulatif: gunakan nilai TW terakhir yang tersedia (TW2 lalu TW1)
                if ($realisasiTw2) {
                    $realisasiKinerjaHinggaTw2 = (float)$realisasiTw2->realisasi_capaian;
                } elseif ($realisasiTw1) {
                    $realisasiKinerjaHinggaTw2 = (float)$realisasiTw1->realisasi_capaian;
                }
            }
            
            if ($realisasiTw1) $realisasiAnggaranHinggaTw2 += (float)$realisasiTw1->realisasi_anggaran;
            if ($realisasiTw2) $realisasiAnggaranHinggaTw2 += (float)$realisasiTw2->realisasi_anggaran;
        }

        return [
            'kerangka_id' => $backendForecast['kerangka_kinerja_id'],
            'kerangka_nama' => $kerangka_nama,
            'sifat_indikator' => $sifat === 'kumulatif' ? 'kumulatif' : 'non_kumulatif',
            'target_capaian' => (string)($backendForecast['kinerja']['target_tahunan'] ?? 0),
            'pagu_akhir' => (string)($backendForecast['anggaran']['pagu_akhir'] ?? 0),
            
            // Kinerja Forecast
            'realisasi_kinerja_hingga_tw2' => (string)$realisasiKinerjaHinggaTw2,
            'avg_capaian_per_tw' => (string)(($backendForecast['kinerja']['tw4_projection'] ?? 0) / 4),
            'proyeksi_capaian_tw3' => (string)($backendForecast['kinerja']['tw3_projection'] ?? 0),
            'proyeksi_capaian_tw4' => (string)($backendForecast['kinerja']['tw4_projection'] ?? 0),
            'capaian_projected_pct' => $kinerjaPercentage . '%',
            
            // Anggaran Forecast
            'realisasi_anggaran_hingga_tw2' => (string)$realisasiAnggaranHinggaTw2,
            'burn_rate' => (string)($anggaranPercentage ?? 0),
            'proyeksi_anggaran_tw3' => (string)($backendForecast['anggaran']['tw3_projection'] ?? 0),
            'proyeksi_anggaran_tw4' => (string)($backendForecast['anggaran']['tw4_projection'] ?? 0),
            'serapan_projected_pct' => $anggaranPercentage . '%',
            
            // Risk Status
            'risk_status' => $backendForecast['risk_status']['overall_status'] ?? 'On Track',
            'risk_color' => $this->getRiskColor($backendForecast['risk_status']['overall_status'] ?? 'On Track'),
            
            // Metadata
            'tahun_anggaran' => $backendForecast['tahun_anggaran'],
        ];
    }

    /**
     * Get risk color based on status
     */
    private function getRiskColor(string $status): string
    {
        return match ($status) {
            'On Track' => 'green',
            'Perlu Perhatian' => 'yellow',
            'Berisiko Tidak Tercapai' => 'red',
            default => 'gray',
        };
    }
}
