<?php

namespace App\Services;

use App\Models\KerangkaKinerja;
use App\Models\RealisasiKinerja;
use Illuminate\Support\Collection;

class ForecastingService
{
    /**
     * Calculate forecast for TW3 and TW4 based on existing realisasi data
     * 
     * @param int $kerangkaKinerjaId
     * @param int $tahunAnggaran
     * @return array Forecast data with status
     */
    public function calculateForecast(int $kerangkaKinerjaId, int $tahunAnggaran): array
    {
        $kerangka = KerangkaKinerja::findOrFail($kerangkaKinerjaId);
        
        // Fetch existing realisasi data
        $realisasiData = RealisasiKinerja::where('kerangka_kinerja_id', $kerangkaKinerjaId)
            ->orderBy('triwulan')
            ->get();

        // Extract current realisasi by triwulan
        $realisasiByTw = $realisasiData->keyBy('triwulan');
        
        $currentTahun = now()->year;
        $currentMonth = now()->month;
        $currentTw = $this->getCurrentTriwulan();

        // Calculate kinerja forecast
        $kinerjaForecast = $this->forecastKinerja(
            $kerangka,
            $realisasiByTw,
            $currentTw
        );

        // Calculate anggaran forecast
        $anggaranForecast = $this->forecastAnggaran(
            $kerangka,
            $realisasiByTw,
            $currentTw
        );

        // Determine risk status
        $riskStatus = $this->calculateRiskStatus(
            $kerangka->target_capaian,
            $kinerjaForecast['tw4_projection'],
            $kerangka->pagu_akhir ?: $kerangka->pagu_indikatif,
            $anggaranForecast['tw4_projection']
        );

        return [
            'kerangka_kinerja_id' => $kerangkaKinerjaId,
            'tahun_anggaran' => $tahunAnggaran,
            'kinerja' => $kinerjaForecast,
            'anggaran' => $anggaranForecast,
            'risk_status' => $riskStatus,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Forecast kinerja capaian untuk TW 3 & 4
     */
    private function forecastKinerja(KerangkaKinerja $kerangka, Collection $realisasiByTw, int $currentTw): array
    {
        $target = (float) $kerangka->target_capaian;
        $sifat = $kerangka->sifat_indikator; // 'kumulatif' or 'non_kumulatif'

        // Collect realized values for completed TW
        $realizedByTw = [
            1 => $realisasiByTw->get(1)?->realisasi_capaian,
            2 => $realisasiByTw->get(2)?->realisasi_capaian,
            3 => $realisasiByTw->get(3)?->realisasi_capaian,
            4 => $realisasiByTw->get(4)?->realisasi_capaian,
        ];

        $tw3Projection = null;
        $tw4Projection = null;

        if ($sifat === 'kumulatif') {
            // For cumulative indicators: average progress per TW
            $completedTws = collect($realizedByTw)->filter(fn($v) => $v !== null);
            
            if ($completedTws->count() > 0) {
                // Average capaian per triwulan yang sudah berjalan
                $avgPerTw = $completedTws->sum() / $completedTws->count();
                
                // Project remaining TW
                $remainingTws = 4 - $completedTws->count();
                $tw4Projection = min(
                    (float)$completedTws->last() + ($avgPerTw * $remainingTws),
                    $target * 1.1  // Cap at 110% of target
                );

                // TW3 projection (if not yet completed)
                if ($realizedByTw[3] === null && $realizedByTw[2] !== null) {
                    $tw3Projection = min(
                        (float)$realizedByTw[2] + $avgPerTw,
                        $target * 1.1
                    );
                }
            }
        } else {
            // For non-cumulative indicators: average delta between TW
            $completedTws = collect($realizedByTw)
                ->filter(fn($v) => $v !== null)
                ->values();

            if ($completedTws->count() >= 2) {
                // Calculate deltas
                $deltas = [];
                for ($i = 1; $i < $completedTws->count(); $i++) {
                    $deltas[] = (float)$completedTws[$i] - (float)$completedTws[$i - 1];
                }

                $avgDelta = count($deltas) > 0 ? array_sum($deltas) / count($deltas) : 0;
                $lastRealized = (float)$completedTws->last();

                // Project TW3 & TW4
                if ($realizedByTw[3] === null && $realizedByTw[2] !== null) {
                    $tw3Projection = min(
                        $lastRealized + $avgDelta,
                        100  // Max 100% for non-cumulative
                    );
                }

                $tw4Projection = min(
                    $lastRealized + ($avgDelta * (4 - $completedTws->count())),
                    100
                );
            } elseif ($completedTws->count() === 1) {
                // Only one TW data: estimate remaining based on comparison to target
                $lastRealized = (float)$completedTws->first();
                $remainingTargetPercentage = ($target - $lastRealized) / (4 - 1);

                if ($realizedByTw[3] === null) {
                    $tw3Projection = min($lastRealized + $remainingTargetPercentage, 100);
                }
                $tw4Projection = min($lastRealized + ($remainingTargetPercentage * (4 - 1)), 100);
            }
        }

        // Build result
        $result = [
            'target_tahunan' => $target,
            'sifat' => $sifat,
            'tw1_realisasi' => $realizedByTw[1],
            'tw2_realisasi' => $realizedByTw[2],
            'tw3_realisasi' => $realizedByTw[3],
            'tw3_projection' => $tw3Projection,
            'tw4_realisasi' => $realizedByTw[4],
            'tw4_projection' => $tw4Projection,
        ];

        return $result;
    }

    /**
     * Forecast anggaran serapan untuk TW 3 & 4
     */
    private function forecastAnggaran(KerangkaKinerja $kerangka, Collection $realisasiByTw, int $currentTw): array
    {
        $paguAkhir = (float) ($kerangka->pagu_akhir ?: $kerangka->pagu_indikatif);

        // Collect realized anggaran values
        $realizedByTw = [
            1 => $realisasiByTw->get(1)?->realisasi_anggaran,
            2 => $realisasiByTw->get(2)?->realisasi_anggaran,
            3 => $realisasiByTw->get(3)?->realisasi_anggaran,
            4 => $realisasiByTw->get(4)?->realisasi_anggaran,
        ];

        $tw3Projection = null;
        $tw4Projection = null;

        $completedTws = collect($realizedByTw)->filter(fn($v) => $v !== null);

        if ($completedTws->count() > 0) {
            // Calculate average burn rate per TW
            $totalRealized = $completedTws->sum();
            $avgBurnPerTw = $totalRealized / $completedTws->count();

            // Project remaining TW
            $remainingTws = 4 - $completedTws->count();
            $tw4Projection = min(
                $totalRealized + ($avgBurnPerTw * $remainingTws),
                $paguAkhir * 1.2  // Allow up to 120% (over-budget scenario)
            );

            // TW3 projection
            if ($realizedByTw[3] === null && $realizedByTw[2] !== null) {
                $tw3Projection = min(
                    $totalRealized + $avgBurnPerTw,
                    $paguAkhir * 1.2
                );
            }
        }

        // Calculate burn rate percentage
        $burnRatePercentage = $paguAkhir > 0 ? (($tw4Projection ?? 0) / $paguAkhir) * 100 : 0;

        return [
            'pagu_akhir' => $paguAkhir,
            'tw1_realisasi' => $realizedByTw[1],
            'tw2_realisasi' => $realizedByTw[2],
            'tw3_realisasi' => $realizedByTw[3],
            'tw3_projection' => $tw3Projection,
            'tw4_realisasi' => $realizedByTw[4],
            'tw4_projection' => $tw4Projection,
            'tw4_burn_rate_percentage' => round($burnRatePercentage, 2),
        ];
    }

    /**
     * Calculate risk status based on target vs projection
     */
    private function calculateRiskStatus(
        string|float $target,
        ?float $kinerjaProjection,
        string|float $pagu,
        ?float $anggaranProjection
    ): array
    {
        $target = (float)$target;
        $pagu = (float)$pagu;
        $kinerjaProjection = $kinerjaProjection ?? 0;
        $anggaranProjection = $anggaranProjection ?? 0;

        // Kinerja risk status
        $kinerjaPercentage = $target > 0 ? ($kinerjaProjection / $target) * 100 : 0;
        $kinerjaStatus = match (true) {
            $kinerjaPercentage >= 90 => 'On Track',
            $kinerjaPercentage >= 70 => 'Perlu Perhatian',
            default => 'Berisiko Tidak Tercapai',
        };

        // Anggaran risk status
        $anggaranPercentage = $pagu > 0 ? ($anggaranProjection / $pagu) * 100 : 0;
        $anggaranStatus = match (true) {
            $anggaranPercentage >= 100 => 'Berisiko Over Budget',
            $anggaranPercentage >= 80 => 'On Track',
            default => 'Under Budget',
        };

        return [
            'overall_status' => $kinerjaStatus === 'On Track' && $anggaranStatus === 'On Track' ? 'On Track' : 'Perlu Perhatian',
            'kinerja' => [
                'status' => $kinerjaStatus,
                'projection_percentage' => round($kinerjaPercentage, 2),
            ],
            'anggaran' => [
                'status' => $anggaranStatus,
                'projection_percentage' => round($anggaranPercentage, 2),
            ],
        ];
    }

    /**
     * Get current triwulan based on current month
     */
    private function getCurrentTriwulan(): int
    {
        $month = now()->month;
        return match (true) {
            $month <= 3 => 1,
            $month <= 6 => 2,
            $month <= 9 => 3,
            default => 4,
        };
    }

    /**
     * Generate forecast for all kerangka in a tahun/bidang
     */
    public function generateForecastReport(int $tahun, ?int $bidangId = null): array
    {
        $query = KerangkaKinerja::where('tahun_anggaran', $tahun);
        
        if ($bidangId) {
            $query->where('bidang_id', $bidangId);
        }

        $kerangkas = $query->get();
        $forecasts = [];

        foreach ($kerangkas as $kerangka) {
            try {
                $forecasts[] = $this->calculateForecast($kerangka->id, $tahun);
            } catch (\Exception $e) {
                \Log::warning("Forecast calculation failed for kerangka {$kerangka->id}: {$e->getMessage()}");
            }
        }

        // Calculate aggregate statistics
        $stats = $this->calculateAggregateStats($forecasts);

        return [
            'tahun_anggaran' => $tahun,
            'bidang_id' => $bidangId,
            'forecasts' => $forecasts,
            'summary_statistics' => $stats,
        ];
    }

    /**
     * Calculate aggregate statistics from multiple forecasts
     */
    private function calculateAggregateStats(array $forecasts): array
    {
        if (empty($forecasts)) {
            return [];
        }

        $kinerjaProjections = collect($forecasts)
            ->pluck('kinerja.tw4_projection')
            ->filter(fn($v) => $v !== null);

        $anggaranProjections = collect($forecasts)
            ->pluck('anggaran.tw4_projection')
            ->filter(fn($v) => $v !== null);

        $onTrackCount = collect($forecasts)
            ->where('risk_status.overall_status', 'On Track')
            ->count();

        return [
            'total_kerangka' => count($forecasts),
            'on_track_count' => $onTrackCount,
            'on_track_percentage' => round(($onTrackCount / max(count($forecasts), 1)) * 100, 2),
            'avg_kinerja_projection' => $kinerjaProjections->avg(),
            'avg_anggaran_projection_percentage' => round(
                $anggaranProjections->avg(),
                2
            ),
        ];
    }
}
