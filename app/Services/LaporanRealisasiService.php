<?php

namespace App\Services;

use App\Models\Bidang;
use App\Models\KerangkaKinerja;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanRealisasiService
{
    protected $kerangkaService;

    public function __construct(KerangkaKinerjaService $kerangkaService)
    {
        $this->kerangkaService = $kerangkaService;
    }

    /**
     * Generate laporan tahunan dengan struktur hierarki
     */
    public function generateLaporanTahunan(int $tahun, ?int $bidangId = null): array
    {
        try {
            $kerangkas = KerangkaKinerja::where('tahun_anggaran', $tahun)
                ->with(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas', 'realisasiKinerjas'])
                ->when($bidangId, fn($q) => $q->where('bidang_id', $bidangId))
                ->orderBy('jenis_level')
                ->orderBy('id')
                ->get();

            $items = $kerangkas->map(fn($k) => $this->formatLaporanItem($k))->toArray();

            $summary = $this->generateSummary($kerangkas, $tahun, $bidangId);

            return [
                'items' => $items,
                'summary' => $summary
            ];
        } catch (\Exception $e) {
            \Log::error('Generate Laporan Tahunan Error: ' . $e->getMessage(), [
                'exception' => $e,
                'tahun' => $tahun,
                'bidang_id' => $bidangId
            ]);
            throw $e;
        }
    }

    /**
     * Format setiap item untuk laporan dengan kalkulasi lengkap
     */
    private function formatLaporanItem(KerangkaKinerja $kerangka): array
    {
        $riwayatPagu = $kerangka->riwayatPaguKinerjas;
        $realisasi = $kerangka->realisasiKinerjas;

        $paguMurni = $riwayatPagu->first(fn($r) => $r->tahapanAnggaran?->urutan === 1);
        $paguAkhir = $riwayatPagu->sortBy(fn($r) => $r->tahapanAnggaran?->urutan)->last();

        $totalCapaian = $kerangka->sifat_indikator === 'kumulatif'
            ? $realisasi->sum('realisasi_capaian')
            : $realisasi->sortByDesc('triwulan')->first()?->realisasi_capaian ?? 0;

        $totalAnggaran = $realisasi->sum('realisasi_anggaran');
        $paguAkhirAmount = $paguAkhir?->pagu_anggaran ?? 0;

        $persentaseCapaian = $kerangka->target_capaian > 0
            ? ($totalCapaian / $kerangka->target_capaian) * 100
            : 0;

        $persentaseSerapan = $paguAkhirAmount > 0
            ? ($totalAnggaran / $paguAkhirAmount) * 100
            : 0;

        // Map kode & nama based on jenis_level
        $kode = '';
        $nama = '';
        switch ($kerangka->jenis_level) {
            case 'program':
                $kode = $kerangka->program?->kode ?? '';
                $nama = $kerangka->program?->nama ?? '';
                break;
            case 'kegiatan':
                $kode = $kerangka->kegiatan?->kode ?? '';
                $nama = $kerangka->kegiatan?->nama ?? '';
                break;
            case 'sub_kegiatan':
                $kode = $kerangka->subKegiatan?->kode ?? '';
                $nama = $kerangka->subKegiatan?->nama ?? '';
                break;
        }

        return [
            'id' => $kerangka->id,
            'tahun_anggaran' => $kerangka->tahun_anggaran,
            'jenis_level' => $kerangka->jenis_level,
            'kode' => $kode,
            'nama' => $nama,
            'indikator' => $kerangka->indikator?->nama ?? '',
            'bidang_nama' => $kerangka->bidang?->nama ?? '',
            'program_kode' => $kerangka->program?->kode ?? '',
            'program_nama' => $kerangka->program?->nama ?? '',
            'kegiatan_kode' => $kerangka->kegiatan?->kode ?? '',
            'kegiatan_nama' => $kerangka->kegiatan?->nama ?? '',
            'sub_kegiatan_kode' => $kerangka->subKegiatan?->kode ?? '',
            'sub_kegiatan_nama' => $kerangka->subKegiatan?->nama ?? '',
            'indikator_nama' => $kerangka->indikator?->nama ?? '',
            'satuan' => $kerangka->satuan ?? '',
            'sifat_indikator' => $kerangka->sifat_indikator ?? 'reguler',
            'target_capaian' => (string) ($kerangka->target_capaian ?? 0),
            'pagu_murni' => (string) ($paguMurni?->pagu_anggaran ?? 0),
            'pagu_akhir' => (string) $paguAkhirAmount,
            'realisasi_tw1_kinerja' => (string) ($realisasi->where('triwulan', 1)->first()?->realisasi_capaian ?? 0),
            'realisasi_tw1_anggaran' => (string) ($realisasi->where('triwulan', 1)->first()?->realisasi_anggaran ?? 0),
            'realisasi_tw2_kinerja' => (string) ($realisasi->where('triwulan', 2)->first()?->realisasi_capaian ?? 0),
            'realisasi_tw2_anggaran' => (string) ($realisasi->where('triwulan', 2)->first()?->realisasi_anggaran ?? 0),
            'realisasi_tw3_kinerja' => (string) ($realisasi->where('triwulan', 3)->first()?->realisasi_capaian ?? 0),
            'realisasi_tw3_anggaran' => (string) ($realisasi->where('triwulan', 3)->first()?->realisasi_anggaran ?? 0),
            'realisasi_tw4_kinerja' => (string) ($realisasi->where('triwulan', 4)->first()?->realisasi_capaian ?? 0),
            'realisasi_tw4_anggaran' => (string) ($realisasi->where('triwulan', 4)->first()?->realisasi_anggaran ?? 0),
            'total_realisasi_kinerja' => (string) $totalCapaian,
            'total_realisasi_anggaran' => (string) $totalAnggaran,
            'persentase_capaian_kinerja' => number_format($persentaseCapaian, 2),
            'persentase_serapan_anggaran' => number_format($persentaseSerapan, 2),
        ];
    }

    /**
     * Generate summary laporan
     */
    private function generateSummary(Collection $kerangkas, int $tahun, ?int $bidangId): array
    {
        $totalPaguMurni = 0;
        $totalPaguAkhir = 0;
        $totalRealisasiAnggaran = 0;
        $kerangkaCount = 0;
        $kerangkadenganRealisasi = 0;

        foreach ($kerangkas as $kerangka) {
            $riwayatPagu = $kerangka->riwayatPaguKinerjas;
            $realisasi = $kerangka->realisasiKinerjas;

            if ($realisasi->count() > 0) {
                $kerangkadenganRealisasi++;
                $totalRealisasiAnggaran += $realisasi->sum('realisasi_anggaran');
            }

            $paguMurni = $riwayatPagu->first(fn($r) => $r->tahapanAnggaran?->urutan === 1);
            $paguAkhir = $riwayatPagu->sortBy(fn($r) => $r->tahapanAnggaran?->urutan)->last();

            if ($paguMurni) {
                $totalPaguMurni += $paguMurni->pagu_anggaran;
            }
            if ($paguAkhir) {
                $totalPaguAkhir += $paguAkhir->pagu_anggaran;
            }

            $kerangkaCount++;
        }

        $persentaseSerapan = $totalPaguAkhir > 0 ? ($totalRealisasiAnggaran / $totalPaguAkhir) * 100 : 0;
        $persentaseInput = $kerangkaCount > 0 ? ($kerangkadenganRealisasi / $kerangkaCount) * 100 : 0;

        $bidangNama = '';
        if ($bidangId) {
            $bidang = Bidang::find($bidangId);
            $bidangNama = $bidang?->nama ?? 'Semua Bidang';
        }

        return [
            'tahun_anggaran' => $tahun,
            'bidang_nama' => $bidangNama ?: 'Semua Bidang',
            'total_pagu_murni' => (string) $totalPaguMurni,
            'total_pagu_akhir' => (string) $totalPaguAkhir,
            'total_realisasi_anggaran' => (string) $totalRealisasiAnggaran,
            'persentase_serapan_total' => number_format($persentaseSerapan, 2),
            'data_completeness' => [
                'total_kerangka' => $kerangkaCount,
                'kerangka_dengan_realisasi' => $kerangkadenganRealisasi,
                'persentase_input' => number_format($persentaseInput, 2)
            ]
        ];
    }

    /**
     * Export laporan ke Excel dengan styling
     */
    public function exportToExcel(array $laporanData, int $tahun, ?int $bidangId): StreamedResponse
    {
        try {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Laporan Realisasi');

            $this->setupSheet($sheet, $laporanData, $tahun, $bidangId);

            $response = new StreamedResponse(function () use ($spreadsheet) {
                try {
                    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                    $writer->save('php://output');
                } catch (\Exception $e) {
                    \Log::error('Excel Writer Error: ' . $e->getMessage(), ['exception' => $e]);
                    throw $e;
                }
            });

            $bidangNama = $this->sanitizeFilename($laporanData['summary']['bidang_nama'] ?? 'All');
            $filename = sprintf(
                'Laporan_Realisasi_Kinerja_%s_%d.xlsx',
                $bidangNama,
                $tahun
            );

            $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

            return $response;
        } catch (\Exception $e) {
            \Log::error('Export to Excel Failed: ' . $e->getMessage(), [
                'exception' => $e,
                'tahun' => $tahun,
                'bidang_id' => $bidangId
            ]);
            throw $e;
        }
    }

    /**
     * Setup spreadsheet dengan data dan styling
     */
    private function setupSheet(Worksheet $sheet, array $laporanData, int $tahun, ?int $bidangId): void
    {
        $summary = $laporanData['summary'];
        $items = $laporanData['items'];

        // Header
        $sheet->mergeCells('A1:S1');
        $sheet->setCellValue('A1', 'LAPORAN EVALUASI HASIL REALISASI KINERJA DAN ANGGARAN (RKPD / RENJA)');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:S2');
        $sheet->setCellValue('A2', "BIDANG: {$summary['bidang_nama']} — TAHUN ANGGARAN {$tahun}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Tabel Headers (Baris 5-6)
        $headers = [
            'A' => 'Kode',
            'B' => 'Nama',
            'C' => 'Indikator',
            'D' => 'Target',
            'E' => 'Satuan',
            'F' => 'Pagu Murni',
            'G' => 'Pagu Akhir',
            'H' => 'TW1 Kinerja',
            'I' => 'TW1 Anggaran',
            'J' => 'TW2 Kinerja',
            'K' => 'TW2 Anggaran',
            'L' => 'TW3 Kinerja',
            'M' => 'TW3 Anggaran',
            'N' => 'TW4 Kinerja',
            'O' => 'TW4 Anggaran',
            'P' => 'Total Kinerja',
            'Q' => 'Total Anggaran',
            'R' => '% Capaian',
            'S' => '% Serapan'
        ];

        $col = 1;
        foreach ($headers as $cell => $header) {
            $sheet->setCellValue($cell . '5', $header);
            $style = $sheet->getStyle($cell . '5');
            $style->getFont()->setBold(true);
            $style->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color('D9E1F2'));
        }

        // Data Rows
        $row = 6;
        foreach ($items as $item) {
            $kode = match ($item['jenis_level']) {
                'program' => $item['program_kode'],
                'kegiatan' => $item['kegiatan_kode'],
                'sub_kegiatan' => $item['sub_kegiatan_kode'],
                default => ''
            };

            $nama = match ($item['jenis_level']) {
                'program' => $item['program_nama'],
                'kegiatan' => $item['kegiatan_nama'],
                'sub_kegiatan' => $item['sub_kegiatan_nama'],
                default => ''
            };

            $data = [
                $kode,
                $nama,
                $item['indikator_nama'],
                $item['target_capaian'],
                $item['satuan'],
                $item['pagu_murni'],
                $item['pagu_akhir'],
                $item['realisasi_tw1_kinerja'],
                $item['realisasi_tw1_anggaran'],
                $item['realisasi_tw2_kinerja'],
                $item['realisasi_tw2_anggaran'],
                $item['realisasi_tw3_kinerja'],
                $item['realisasi_tw3_anggaran'],
                $item['realisasi_tw4_kinerja'],
                $item['realisasi_tw4_anggaran'],
                $item['total_realisasi_kinerja'],
                $item['total_realisasi_anggaran'],
                $item['persentase_capaian_kinerja'],
                $item['persentase_serapan_anggaran']
            ];

            foreach ($data as $colIdx => $value) {
                $colLetter = chr(65 + $colIdx);
                $sheet->setCellValue($colLetter . $row, $value);

                // Apply style berdasarkan jenis_level
                $fillColor = match ($item['jenis_level']) {
                    'program' => 'D9E1F2',
                    'kegiatan' => 'F2F2F2',
                    default => 'FFFFFF'
                };

                $sheet->getStyle($colLetter . $row)
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->setStartColor(new Color($fillColor));

                if (in_array($item['jenis_level'], ['program', 'kegiatan'])) {
                    $sheet->getStyle($colLetter . $row)->getFont()->setBold(true);
                }

                // Format number columns (Pagu Murni to % Serapan)
                if (in_array($colIdx, [5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18])) {
                    $sheet->getStyle($colLetter . $row)->getNumberFormat()->setFormatCode('#,##0');
                }
            }

            $row++;
        }

        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(15);
        $sheet->getColumnDimension('B')->setWidth(25);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(12);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(15);

        for ($i = 7; $i <= 19; $i++) {
            $sheet->getColumnDimension(chr(64 + $i))->setWidth(12);
        }
    }

    /**
     * Sanitize filename untuk mencegah karakter ilegal
     */
    private function sanitizeFilename(string $filename): string
    {
        // Replace spaces with underscore
        $filename = str_replace(' ', '_', $filename);
        
        // Remove special characters except underscore and hyphen
        $filename = preg_replace('/[^a-zA-Z0-9_\-]/', '', $filename);
        
        // Remove multiple underscores
        $filename = preg_replace('/_+/', '_', $filename);
        
        // Trim underscores from start/end
        $filename = trim($filename, '_-');
        
        return empty($filename) ? 'Laporan' : $filename;
    }
}

