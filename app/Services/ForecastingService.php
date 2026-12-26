<?php

namespace App\Services;

use App\Models\KerangkaKinerja;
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
        $kerangka = KerangkaKinerja::with(['realisasiKinerjas', 'riwayatPaguKinerjas.tahapanAnggaran'])
            ->findOrFail($kerangkaKinerjaId);

        return $this->calculateForecastForKerangka($kerangka, $tahunAnggaran);
    }

    /**
     * Calculate forecast for a kerangka whose relations are already loaded.
     * Avoids repeated queries when generating list/paginated forecasts.
     */
    public function calculateForecastForKerangka(KerangkaKinerja $kerangka, ?int $tahunAnggaran = null): array
    {
        $tahunAnggaran = $tahunAnggaran ?? (int) $kerangka->tahun_anggaran;

        $realisasiData = $kerangka->relationLoaded('realisasiKinerjas')
            ? $kerangka->realisasiKinerjas
            : $kerangka->realisasiKinerjas()->orderBy('triwulan')->get();

        // Extract current realisasi by triwulan
        $realisasiByTw = $realisasiData->keyBy('triwulan');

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
            'kerangka_kinerja_id' => $kerangka->id,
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
        $realizedByTw = [];
        foreach ([1, 2, 3, 4] as $tw) {
            $realisasi = $realisasiByTw->get($tw);
            $realizedByTw[$tw] = $realisasi !== null ? (float) $realisasi->realisasi_capaian : null;
        }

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
            // Non-kumulatif: capaian tahunan = nilai TW terakhir (bukan penjumlahan).
            // Jika belum ada realisasi bernilai > 0, gunakan proyeksi linear berbasis target
            // agar dashboard tidak selalu menampilkan 0% tanpa informasi apa pun.
            $observed = collect($realizedByTw)->filter(fn($v) => $v !== null);
            $hasMeaningfulData = $observed->contains(fn($v) => $v > 0);

            if (! $hasMeaningfulData) {
                $tw3Projection = round($target * 3 / 4, 2);
                $tw4Projection = round($target, 2);
            } else {
                // TW yang sudah terisi memakai nilai aktual; TW yang belum dihitung proyeksinya
                $tw3Projection = $realizedByTw[3] !== null
                    ? $realizedByTw[3]
                    : $this->projectNonKumulatif($realizedByTw, 3, $target);

                $tw4Projection = $realizedByTw[4] !== null
                    ? $realizedByTw[4]
                    : $this->projectNonKumulatif($realizedByTw, 4, $target);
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
     * Project a non-cumulative indicator for a given TW using observed values.
     */
    private function projectNonKumulatif(array $realizedByTw, int $targetTw, float $target): float
    {
        $pairs = [];
        foreach ([1, 2, 3, 4] as $tw) {
            if ($tw < $targetTw && $realizedByTw[$tw] !== null) {
                $pairs[$tw] = $realizedByTw[$tw];
            }
        }

        // Jika data sebelum targetTw tidak ada, fallback ke seluruh data yang tersedia
        if (empty($pairs)) {
            foreach ([1, 2, 3, 4] as $tw) {
                if ($realizedByTw[$tw] !== null && $tw !== $targetTw) {
                    $pairs[$tw] = $realizedByTw[$tw];
                }
            }
        }

        if (empty($pairs)) {
            return round($target * $targetTw / 4, 2);
        }

        $lastTw = array_key_last($pairs);
        $lastValue = $pairs[$lastTw];
        $projected = $lastValue;

        if (count($pairs) >= 2) {
            $keys = array_keys($pairs);
            $deltas = [];

            for ($i = 1; $i < count($keys); $i++) {
                $gap = $keys[$i] - $keys[$i - 1];
                if ($gap > 0) {
                    $deltas[] = ($pairs[$keys[$i]] - $pairs[$keys[$i - 1]]) / $gap;
                }
            }

            $avgDelta = count($deltas) > 0 ? array_sum($deltas) / count($deltas) : 0;
            $projected = $lastValue + ($avgDelta * ($targetTw - $lastTw));
        } else {
            // Satu data: asumsikan bergerak linear menuju target hingga TW4
            $remainingQuarters = 4 - $lastTw;
            $gapToTarget = max($target - $lastValue, 0);
            $perTw = $remainingQuarters > 0 ? $gapToTarget / $remainingQuarters : 0;
            $projected = $lastValue + ($perTw * max($targetTw - $lastTw, 0));
        }

        $cap = $target > 0 ? max($target, 100.0) : 100.0;

        return round(max(0, min($projected, $cap)), 2);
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
        $query = KerangkaKinerja::where('tahun_anggaran', $tahun)
            ->with(['realisasiKinerjas', 'riwayatPaguKinerjas.tahapanAnggaran']);

        if ($bidangId) {
            $query->where('bidang_id', $bidangId);
        }

        $kerangkas = $query->get();
        $forecasts = [];

        foreach ($kerangkas as $kerangka) {
            try {
                $forecasts[] = $this->calculateForecastForKerangka($kerangka, $tahun);
            } catch (\Throwable $e) {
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
    public function calculateAggregateStats(array $forecasts): array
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
        $perluPerhatianCount = collect($forecasts)
            ->where('risk_status.overall_status', 'Perlu Perhatian')
            ->count();
        $berisikoCount = collect($forecasts)
            ->where('risk_status.overall_status', 'Berisiko Tidak Tercapai')
            ->count();

        return [
            'total_kerangka' => count($forecasts),
            'on_track_count' => $onTrackCount,
            'on_track_percentage' => round(($onTrackCount / max(count($forecasts), 1)) * 100, 2),
            'perlu_perhatian_count' => $perluPerhatianCount,
            'berisiko_count' => $berisikoCount,
            'avg_kinerja_projection' => $kinerjaProjections->avg(),
            'avg_anggaran_projection_percentage' => round(
                $anggaranProjections->avg(),
                2
            ),
        ];
    }
}
