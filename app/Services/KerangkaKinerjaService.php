<?php

namespace App\Services;

use App\Models\KerangkaKinerja;
use App\Models\RiwayatPaguKinerja;
use App\Models\TahapanAnggaran;
use Illuminate\Support\Facades\DB;

class KerangkaKinerjaService
{
    /**
     * Simpan atau update kerangka kinerja dan trigger aggregasi parent
     */
    public function saveOrUpdateKerangka(array $data): KerangkaKinerja
    {
        return DB::transaction(function () use ($data) {
            $kerangka = KerangkaKinerja::updateOrCreate(
                [
                    'tahun_anggaran' => $data['tahun_anggaran'],
                    'bidang_id' => $data['bidang_id'],
                    'program_id' => $data['program_id'],
                    'kegiatan_id' => $data['kegiatan_id'] ?? null,
                    'sub_kegiatan_id' => $data['sub_kegiatan_id'] ?? null,
                    'indikator_id' => $data['indikator_id'] ?? null,
                ],
                $data
            );

            $this->syncRiwayatAndParentPagu($kerangka, $data);

            return $kerangka->fresh();
        });
    }

    /**
     * Update kerangka kinerja berdasarkan instance yang sudah ditemukan dan trigger aggregasi parent
     */
    public function updateKerangka(KerangkaKinerja $kerangka, array $data): KerangkaKinerja
    {
        return DB::transaction(function () use ($kerangka, $data) {
            $oldSnapshot = $kerangka->replicate(['id']);

            $kerangka->update($data);

            // Jika sebelumnya sub_kegiatan dan parent/tahun/level berubah, hitung ulang pagu parent lama
            if (
                $oldSnapshot->jenis_level === 'sub_kegiatan' &&
                (
                    $oldSnapshot->tahun_anggaran !== $kerangka->tahun_anggaran ||
                    $oldSnapshot->kegiatan_id !== $kerangka->kegiatan_id ||
                    $oldSnapshot->program_id !== $kerangka->program_id ||
                    $oldSnapshot->jenis_level !== $kerangka->jenis_level
                )
            ) {
                $this->aggregateParentPagu($oldSnapshot);
            }

            $this->syncRiwayatAndParentPagu($kerangka, $data);

            return $kerangka->fresh();
        });
    }

    /**
     * Sinkronisasi riwayat pagu pada tahapan aktif dan agregasi pagu parent untuk level sub_kegiatan
     */
    private function syncRiwayatAndParentPagu(KerangkaKinerja $kerangka, array $data): void
    {
        if ($kerangka->jenis_level !== 'sub_kegiatan') {
            return;
        }

        if (
            isset($data['pagu_indikatif']) ||
            isset($data['target_capaian']) ||
            array_key_exists('dasar_perubahan', $data)
        ) {
            $activeTahapan = TahapanAnggaran::where('tahun_anggaran', $kerangka->tahun_anggaran)
                ->where('is_active', true)
                ->first();

            if ($activeTahapan) {
                RiwayatPaguKinerja::updateOrCreate(
                    [
                        'kerangka_kinerja_id' => $kerangka->id,
                        'tahapan_anggaran_id' => $activeTahapan->id,
                    ],
                    [
                        'target_capaian' => $data['target_capaian'] ?? $kerangka->target_capaian ?? 0,
                        'pagu_anggaran' => $data['pagu_indikatif'] ?? $kerangka->pagu_indikatif ?? 0,
                        'dasar_perubahan' => $data['dasar_perubahan'] ?? null,
                    ]
                );
            }
        }

        $this->aggregateParentPagu($kerangka);
    }

    /**
     * Agregasi pagu dari Sub Kegiatan ke Kegiatan ke Program (bottom-up)
     */
    public function aggregateParentPagu(KerangkaKinerja $subKegiatan): void
    {
        $tahunAnggaran = $subKegiatan->tahun_anggaran;

        // Aggregate ke Kegiatan jika ada
        if ($subKegiatan->kegiatan_id) {
            $kegiatanKerangka = KerangkaKinerja::where('tahun_anggaran', $tahunAnggaran)
                ->where('kegiatan_id', $subKegiatan->kegiatan_id)
                ->where('jenis_level', 'kegiatan')
                ->first();

            if ($kegiatanKerangka) {
                $totalSubKegiatan = KerangkaKinerja::where('tahun_anggaran', $tahunAnggaran)
                    ->where('kegiatan_id', $subKegiatan->kegiatan_id)
                    ->where('jenis_level', 'sub_kegiatan')
                    ->sum('pagu_indikatif');

                $kegiatanKerangka->update(['pagu_indikatif' => $totalSubKegiatan]);
            }
        }

        // Aggregate ke Program jika ada
        if ($subKegiatan->program_id) {
            $programKerangka = KerangkaKinerja::where('tahun_anggaran', $tahunAnggaran)
                ->where('program_id', $subKegiatan->program_id)
                ->where('jenis_level', 'program')
                ->first();

            if ($programKerangka) {
                $totalKegiatan = KerangkaKinerja::where('tahun_anggaran', $tahunAnggaran)
                    ->where('program_id', $subKegiatan->program_id)
                    ->where('jenis_level', 'kegiatan')
                    ->sum('pagu_indikatif');

                $programKerangka->update(['pagu_indikatif' => $totalKegiatan]);
            }
        }
    }

    /**
     * Clone seluruh kerangka dari tahapan sumber ke tahapan target
     */
    public function cloneTahapan(TahapanAnggaran $sourceTahapan, TahapanAnggaran $targetTahapan): void
    {
        DB::transaction(function () use ($sourceTahapan, $targetTahapan) {
            $sourceRecords = RiwayatPaguKinerja::where('tahapan_anggaran_id', $sourceTahapan->id)->get();

            foreach ($sourceRecords as $record) {
                RiwayatPaguKinerja::updateOrCreate(
                    [
                        'kerangka_kinerja_id' => $record->kerangka_kinerja_id,
                        'tahapan_anggaran_id' => $targetTahapan->id,
                    ],
                    [
                        'target_capaian' => $record->target_capaian,
                        'pagu_anggaran' => $record->pagu_anggaran,
                        'dasar_perubahan' => null,
                    ]
                );
            }
        });
    }

    /**
     * Konsolidasi laporan akhir tahun
     */
    public function getLaporanTahunan(int $tahunAnggaran, ?int $bidangId = null): array
    {
        $query = KerangkaKinerja::where('tahun_anggaran', $tahunAnggaran)
            ->with(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas.tahapanAnggaran', 'realisasiKinerjas']);

        if ($bidangId) {
            $query->where('bidang_id', $bidangId);
        }

        $kerangkas = $query->orderBy('jenis_level')->get();

        return $kerangkas->map(function (KerangkaKinerja $kerangka) {
            $riwayatPagu = $kerangka->riwayatPaguKinerjas;
            $realisasi = $kerangka->realisasiKinerjas;

            $paguMurni = $riwayatPagu->first(fn ($r) => $r->tahapanAnggaran?->urutan === 1);
            $paguAkhir = $kerangka->latestRiwayatPagu();
            $targetAkhir = $paguAkhir?->target_capaian ?? 0;

            $totalRealisasiCapaian = $kerangka->sifat_indikator === 'kumulatif'
                ? $realisasi->sum('realisasi_capaian')
                : $realisasi->sortByDesc('triwulan')->first()?->realisasi_capaian ?? 0;

            $totalRealisasiAnggaran = $realisasi->sum('realisasi_anggaran');
            $paguAkhirAmount = $paguAkhir?->pagu_anggaran ?? 0;
            $persentaseSerapan = $paguAkhirAmount > 0 ? ($totalRealisasiAnggaran / $paguAkhirAmount) * 100 : 0;

            return [
                'kerangka_id' => $kerangka->id,
                'tahun_anggaran' => $kerangka->tahun_anggaran,
                'bidang' => $kerangka->bidang?->nama,
                'program' => $kerangka->program?->nama,
                'kegiatan' => $kerangka->kegiatan?->nama,
                'sub_kegiatan' => $kerangka->subKegiatan?->nama,
                'indikator' => $kerangka->indikator?->nama,
                'sifat_indikator' => $kerangka->sifat_indikator,
                'jenis_level' => $kerangka->jenis_level,
                'pagu_murni' => $paguMurni?->pagu_anggaran ?? 0,
                'target_murni' => $paguMurni?->target_capaian ?? 0,
                'pagu_akhir' => $paguAkhir?->pagu_anggaran ?? 0,
                'target_akhir' => $targetAkhir,
                'realisasi_tw1' => $realisasi->where('triwulan', 1)->first()?->realisasi_capaian ?? 0,
                'realisasi_tw2' => $realisasi->where('triwulan', 2)->first()?->realisasi_capaian ?? 0,
                'realisasi_tw3' => $realisasi->where('triwulan', 3)->first()?->realisasi_capaian ?? 0,
                'realisasi_tw4' => $realisasi->where('triwulan', 4)->first()?->realisasi_capaian ?? 0,
                'total_realisasi_capaian' => $totalRealisasiCapaian,
                'anggaran_tw1' => $realisasi->where('triwulan', 1)->first()?->realisasi_anggaran ?? 0,
                'anggaran_tw2' => $realisasi->where('triwulan', 2)->first()?->realisasi_anggaran ?? 0,
                'anggaran_tw3' => $realisasi->where('triwulan', 3)->first()?->realisasi_anggaran ?? 0,
                'anggaran_tw4' => $realisasi->where('triwulan', 4)->first()?->realisasi_anggaran ?? 0,
                'total_realisasi_anggaran' => $totalRealisasiAnggaran,
                'persentase_capaian' => $targetAkhir > 0
                    ? ($totalRealisasiCapaian / $targetAkhir) * 100
                    : 0,
                'persentase_serapan_anggaran' => $persentaseSerapan,
            ];
        })->toArray();
    }
}
