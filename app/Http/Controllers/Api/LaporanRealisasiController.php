<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\KerangkaKinerjaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class LaporanRealisasiController extends Controller
{
    protected $kerangkaService;

    public function __construct(KerangkaKinerjaService $kerangkaService)
    {
        $this->kerangkaService = $kerangkaService;
    }

    public function getLaporanTahunan(Request $request): JsonResponse
    {
        $tahun = $request->query('tahun', date('Y'));
        $bidangId = $request->query('bidang_id');

        try {
            $laporan = $this->kerangkaService->getLaporanTahunan((int) $tahun, $bidangId ? (int) $bidangId : null);

            return response()->json([
                'message' => 'Laporan tahunan retrieved successfully',
                'data' => $laporan
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate report: ' . $e->getMessage()
            ], 500);
        }
    }
}
