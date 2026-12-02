<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\KerangkaKinerjaService;
use App\Services\LaporanRealisasiService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanRealisasiController extends Controller
{
    protected $kerangkaService;
    protected $laporanService;

    public function __construct(KerangkaKinerjaService $kerangkaService, LaporanRealisasiService $laporanService)
    {
        $this->kerangkaService = $kerangkaService;
        $this->laporanService = $laporanService;
    }

    public function getLaporanTahunan(Request $request): JsonResponse
    {
        $tahun = $request->query('tahun', date('Y'));
        $bidangId = $request->query('bidang_id');
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 50);

        try {
            $laporanData = $this->laporanService->generateLaporanTahunan((int) $tahun, $bidangId ? (int) $bidangId : null);

            // Pagination
            $items = array_slice($laporanData['items'], ($page - 1) * $perPage, $perPage);
            $total = count($laporanData['items']);

            return response()->json([
                'success' => true,
                'message' => 'Laporan tahunan retrieved successfully',
                'data' => $items,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => ceil($total / $perPage)
                ],
                'summary' => $laporanData['summary'] ?? []
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportExcel(Request $request)
    {
        $tahun = $request->query('tahun', date('Y'));
        $bidangId = $request->query('bidang_id');

        try {
            $laporanData = $this->laporanService->generateLaporanTahunan((int) $tahun, $bidangId ? (int) $bidangId : null);

            return $this->laporanService->exportToExcel($laporanData, (int) $tahun, $bidangId);
        } catch (\Exception $e) {
            \Log::error('Export Excel Error: ' . $e->getMessage(), [
                'exception' => $e,
                'tahun' => $tahun,
                'bidang_id' => $bidangId
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to export report: ' . $e->getMessage()
            ], 500);
        }
    }
}
