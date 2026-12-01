<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ForecastingService;
use App\Services\DashboardMonitoringService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    protected ForecastingService $forecastingService;
    protected DashboardMonitoringService $dashboardService;

    public function __construct(
        ForecastingService $forecastingService,
        DashboardMonitoringService $dashboardService
    ) {
        $this->forecastingService = $forecastingService;
        $this->dashboardService = $dashboardService;
    }

    /**
     * Get ringkasan kinerja & anggaran untuk dashboard
     * GET /api/dashboard/ringkasan-kinerja?tahun={tahun}&bidang_id={bidang_id}
     */
    public function ringkasanKinerja(Request $request): JsonResponse
    {
        $tahun = $request->query('tahun', now()->year);
        $bidangId = $request->query('bidang_id');

        try {
            $data = $this->dashboardService->getRingkasanKinerja($tahun, $bidangId);

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get forecast/projection untuk TW3-4
     * GET /api/dashboard/forecast?tahun={tahun}&bidang_id={bidang_id}
     */
    public function forecast(Request $request): JsonResponse
    {
        $tahun = $request->query('tahun', now()->year);
        $bidangId = $request->query('bidang_id');

        try {
            $data = $this->forecastingService->generateForecastReport($tahun, $bidangId);

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get forecast untuk single kerangka
     * GET /api/dashboard/forecast/{kerangkaKinerjaId}
     */
    public function forecastSingle($kerangkaKinerjaId): JsonResponse
    {
        try {
            $tahun = now()->year;
            $data = $this->forecastingService->calculateForecast($kerangkaKinerjaId, $tahun);

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Get dashboard lengkap dengan forecast
     * GET /api/dashboard/complete?tahun={tahun}&bidang_id={bidang_id}
     */
    public function dashboardComplete(Request $request): JsonResponse
    {
        $tahun = $request->query('tahun', now()->year);
        $bidangId = $request->query('bidang_id');

        try {
            $data = $this->dashboardService->getDashboardWithForecast($tahun, $bidangId);

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
