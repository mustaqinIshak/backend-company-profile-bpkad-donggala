<?php

namespace App\Services;

use App\Models\RealisasiKinerja;
use App\Models\KerangkaKinerja;
use Illuminate\Support\Facades\DB;

class RealisasiKinerjaService
{
    /**
     * Save atau update realisasi kinerja dengan validasi bisnis
     */
    public function saveRealisasi(array $data): RealisasiKinerja
    {
        return DB::transaction(function () use ($data) {
            $kerangka = KerangkaKinerja::findOrFail($data['kerangka_kinerja_id']);

            // Validasi: realisasi_capaian tidak melebihi target_capaian (warning saja)
            if ($data['realisasi_capaian'] > $kerangka->target_capaian) {
                // Bisa di-log sebagai warning, tapi tetap simpan
            }

            // Cari juga data yang sudah di-soft-delete agar input ulang
            // untuk kerangka & triwulan yang sama me-restore data lama,
            // bukan mencoba insert baru yang melanggar unique constraint.
            $realisasi = RealisasiKinerja::withTrashed()->firstOrNew([
                'kerangka_kinerja_id' => $data['kerangka_kinerja_id'],
                'triwulan' => $data['triwulan'],
            ]);

            $wasTrashed = $realisasi->exists && $realisasi->trashed();

            if ($wasTrashed) {
                $realisasi->deleted_at = null;
            }

            $createdBy = $data['created_by_id'] ?? auth()->id();
            unset($data['created_by_id']);

            $realisasi->fill($data);

            if (! $realisasi->exists || $realisasi->created_by_id === null || $wasTrashed) {
                $realisasi->created_by_id = $createdBy;
            }

            $realisasi->save();

            return $realisasi->fresh()->load('kerangkaKinerja.riwayatPaguKinerjas.tahapanAnggaran');
        });
    }

    /**
     * Update realisasi kinerja dengan validasi
     */
    public function updateRealisasi(RealisasiKinerja $realisasi, array $data): RealisasiKinerja
    {
        return DB::transaction(function () use ($realisasi, $data) {
            $kerangka = $realisasi->kerangkaKinerja;

            if (isset($data['realisasi_capaian']) && $data['realisasi_capaian'] > $kerangka->target_capaian) {
                // Warning: realisasi melebihi target
            }

            unset($data['created_by_id']);

            $realisasi->update($data);

            return $realisasi->fresh()->load('kerangkaKinerja.riwayatPaguKinerjas.tahapanAnggaran');
        });
    }

    /**
     * Format response realisasi dengan perhitungan persentase
     */
    public function formatRealisasiResponse(RealisasiKinerja $realisasi): array
    {
        $kerangka = $realisasi->kerangkaKinerja;

        $persentaseCapaian = $kerangka->target_capaian > 0
            ? ($realisasi->realisasi_capaian / $kerangka->target_capaian) * 100
            : 0;

        return [
            'id' => $realisasi->id,
            'kerangka_kinerja_id' => $realisasi->kerangka_kinerja_id,
            'triwulan' => $realisasi->triwulan,
            'realisasi_capaian' => (string) $realisasi->realisasi_capaian,
            'realisasi_anggaran' => (string) $realisasi->realisasi_anggaran,
            'keterangan' => $realisasi->keterangan,
            'persentase_capaian' => number_format($persentaseCapaian, 2),
            'kerangka_kinerja' => [
                'id' => $kerangka->id,
                'target_capaian' => (string) $kerangka->target_capaian,
                'pagu_indikatif' => (string) $kerangka->pagu_indikatif,
                'satuan' => $kerangka->satuan,
                'sifat_indikator' => $kerangka->sifat_indikator,
                'sub_kegiatan_nama' => $kerangka->subKegiatan?->nama,
            ],
            'created_at' => $realisasi->created_at,
            'updated_at' => $realisasi->updated_at,
        ];
    }

    /**
     * Format detail response dengan info lengkap untuk modal
     */
    public function formatDetailResponse(RealisasiKinerja $realisasi): array
    {
        $kerangka = $realisasi->kerangkaKinerja;

        $persentaseCapaian = $kerangka->target_capaian > 0
            ? ($realisasi->realisasi_capaian / $kerangka->target_capaian) * 100
            : 0;

        $paguAkhir = $kerangka->latestRiwayatPagu()?->pagu_anggaran ?? $kerangka->pagu_indikatif;
        $persentaseSerapan = $paguAkhir > 0
            ? ($realisasi->realisasi_anggaran / $paguAkhir) * 100
            : 0;

        return [
            'id' => $realisasi->id,
            'kerangka_kinerja_id' => $realisasi->kerangka_kinerja_id,
            'triwulan' => $realisasi->triwulan,
            'realisasi_capaian' => (string) $realisasi->realisasi_capaian,
            'realisasi_anggaran' => (string) $realisasi->realisasi_anggaran,
            'keterangan' => $realisasi->keterangan,
            'persentase_capaian' => number_format($persentaseCapaian, 2),
            'persentase_serapan' => number_format($persentaseSerapan, 2),
            'kerangka_kinerja' => [
                'id' => $kerangka->id,
                'tahun_anggaran' => $kerangka->tahun_anggaran,
                'bidang_id' => $kerangka->bidang_id,
                'program_id' => $kerangka->program_id,
                'kegiatan_id' => $kerangka->kegiatan_id,
                'sub_kegiatan_id' => $kerangka->sub_kegiatan_id,
                'indikator_id' => $kerangka->indikator_id,
                'target_capaian' => (string) $kerangka->target_capaian,
                'pagu_indikatif' => (string) $kerangka->pagu_indikatif,
                'pagu_akhir' => (string) $paguAkhir,
                'satuan' => $kerangka->satuan,
                'sifat_indikator' => $kerangka->sifat_indikator,
                'program_nama' => $kerangka->program?->nama,
                'kegiatan_nama' => $kerangka->kegiatan?->nama,
                'sub_kegiatan_nama' => $kerangka->subKegiatan?->nama,
                'indikator_nama' => $kerangka->indikator?->nama,
                'bidang' => [
                    'id' => $kerangka->bidang?->id,
                    'nama' => $kerangka->bidang?->nama,
                ],
            ],
            'created_at' => $realisasi->created_at,
            'updated_at' => $realisasi->updated_at,
            'created_by' => $realisasi->creator ? [
                'id' => $realisasi->creator->id,
                'name' => $realisasi->creator->name,
            ] : null,
            'deleted_at' => $realisasi->deleted_at,
        ];
    }

    /**
     * Get total realisasi untuk tahun tertentu (kumulatif atau non-kumulatif)
     */
    public function getTotalRealisasi(KerangkaKinerja $kerangka): array
    {
        $realisasis = $kerangka->realisasiKinerjas;

        $totalCapaian = $kerangka->sifat_indikator === 'kumulatif'
            ? $realisasis->sum('realisasi_capaian')
            : $realisasis->sortByDesc('triwulan')->first()?->realisasi_capaian ?? 0;

        $totalAnggaran = $realisasis->sum('realisasi_anggaran');

        $persentaseCapaian = $kerangka->target_capaian > 0
            ? ($totalCapaian / $kerangka->target_capaian) * 100
            : 0;

        return [
            'total_realisasi_capaian' => number_format($totalCapaian, 2),
            'total_realisasi_anggaran' => number_format($totalAnggaran, 2),
            'persentase_capaian' => number_format($persentaseCapaian, 2),
            'sifat_indikator' => $kerangka->sifat_indikator,
        ];
    }

    /**
     * Validasi apakah TW sudah bisa diinput (berdasarkan tanggal sekarang)
     */
    public function isTWAvailable(int $triwulan): bool
    {
        $bulanSekarang = now()->month;

        return match ($triwulan) {
            1 => $bulanSekarang >= 1,   // TW1: Jan-Mar
            2 => $bulanSekarang >= 4,   // TW2: Apr-Jun
            3 => $bulanSekarang >= 7,   // TW3: Jul-Sep
            4 => $bulanSekarang >= 10,  // TW4: Oct-Dec
            default => false,
        };
    }

    /**
     * Get warning messages untuk validasi bisnis
     */
    public function getValidationWarnings(RealisasiKinerja $realisasi): array
    {
        $warnings = [];
        $kerangka = $realisasi->kerangkaKinerja;

        if ($realisasi->realisasi_capaian > $kerangka->target_capaian) {
            $persentase = ($realisasi->realisasi_capaian / $kerangka->target_capaian) * 100;
            $warnings[] = [
                'type' => 'over_target',
                'message' => "Realisasi capaian ({$realisasi->realisasi_capaian}) melebihi target ({$kerangka->target_capaian}). Persentase: " . number_format($persentase, 2) . "%"
            ];
        }

        $paguAkhir = $kerangka->latestRiwayatPagu()?->pagu_anggaran ?? $kerangka->pagu_indikatif;
        if ($realisasi->realisasi_anggaran > $paguAkhir) {
            $persentase = ($realisasi->realisasi_anggaran / $paguAkhir) * 100;
            $warnings[] = [
                'type' => 'over_budget',
                'message' => "Realisasi anggaran (Rp " . number_format($realisasi->realisasi_anggaran, 0, ',', '.') . ") melebihi pagu akhir (Rp " . number_format($paguAkhir, 0, ',', '.') . "). Serapan: " . number_format($persentase, 2) . "%"
            ];
        }

        return $warnings;
    }
}
