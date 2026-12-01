<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RealisasiKinerja;
use App\Services\RealisasiKinerjaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RealisasiKinerjaController extends Controller
{
    protected $realisasiService;

    public function __construct(RealisasiKinerjaService $realisasiService)
    {
        $this->realisasiService = $realisasiService;
    }

    public function index(Request $request): JsonResponse
    {
        $kerangkaKinerjaId = $request->query('kerangka_kinerja_id');
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 50);

        if (!$kerangkaKinerjaId) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter kerangka_kinerja_id is required'
            ], 400);
        }

        $realisasis = RealisasiKinerja::where('kerangka_kinerja_id', $kerangkaKinerjaId)
            ->orderBy('triwulan')
            ->paginate($perPage, ['*'], 'page', $page);

        $realisasis->getCollection()->transform(function ($realisasi) {
            return $this->realisasiService->formatRealisasiResponse($realisasi);
        });

        return response()->json([
            'success' => true,
            'data' => $realisasis->items(),
            'pagination' => [
                'current_page' => $realisasis->currentPage(),
                'per_page' => $realisasis->perPage(),
                'total' => $realisasis->total(),
                'last_page' => $realisasis->lastPage()
            ]
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kerangka_kinerja_id' => 'required|exists:kerangka_kinerjas,id',
            'triwulan' => 'required|integer|min:1|max:4',
            'realisasi_capaian' => 'required|numeric|min:0',
            'realisasi_anggaran' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $realisasi = $this->realisasiService->saveRealisasi($validated);

        return response()->json([
            'success' => true,
            'message' => 'Realisasi Kinerja berhasil disimpan',
            'data' => $this->realisasiService->formatRealisasiResponse($realisasi)
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $realisasi = RealisasiKinerja::with(['kerangkaKinerja', 'creator'])->find($id);

        if (!$realisasi) {
            return response()->json([
                'success' => false,
                'message' => 'Realisasi Kinerja tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->realisasiService->formatDetailResponse($realisasi)
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $realisasi = RealisasiKinerja::find($id);

        if (!$realisasi) {
            return response()->json([
                'success' => false,
                'message' => 'Realisasi Kinerja tidak ditemukan'
            ], 404);
        }

        // Blok update jika status = approved (akan ditambah di PHASE 2)
        // if ($realisasi->status === 'approved') {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Tidak dapat mengubah realisasi yang sudah disetujui'
        //     ], 403);
        // }

        $validated = $request->validate([
            'realisasi_capaian' => 'sometimes|numeric|min:0',
            'realisasi_anggaran' => 'sometimes|numeric|min:0',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $realisasi = $this->realisasiService->updateRealisasi($realisasi, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Realisasi Kinerja berhasil diperbarui',
            'data' => $this->realisasiService->formatDetailResponse($realisasi)
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $realisasi = RealisasiKinerja::find($id);

        if (!$realisasi) {
            return response()->json([
                'success' => false,
                'message' => 'Realisasi Kinerja tidak ditemukan'
            ], 404);
        }

        // Block delete jika status = approved atau submitted (akan ditambah di PHASE 2)
        // if (in_array($realisasi->status, ['approved', 'submitted'])) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Tidak dapat menghapus realisasi yang sudah disubmit/disetujui'
        //     ], 403);
        // }

        $realisasi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Realisasi Kinerja berhasil dihapus'
        ]);
    }

    public function getByKerangka($kerangkaKinerjaId): JsonResponse
    {
        $realisasis = RealisasiKinerja::where('kerangka_kinerja_id', $kerangkaKinerjaId)
            ->orderBy('triwulan')
            ->get();

        $realisasis = $realisasis->map(fn($r) => $this->realisasiService->formatRealisasiResponse($r));

        return response()->json([
            'success' => true,
            'data' => $realisasis
        ]);
    }
}

