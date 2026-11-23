<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KerangkaKinerja;
use App\Services\KerangkaKinerjaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class KerangkaKinerjaController extends Controller
{
    protected $kerangkaService;

    public function __construct(KerangkaKinerjaService $kerangkaService)
    {
        $this->kerangkaService = $kerangkaService;
    }

    public function index(Request $request): JsonResponse
    {
        $tahun = $request->query('tahun', date('Y'));
        $bidangId = $request->query('bidang_id');

        $query = KerangkaKinerja::where('tahun_anggaran', $tahun)
            ->with(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas', 'realisasiKinerjas']);

        if ($bidangId) {
            $query->where('bidang_id', $bidangId);
        }

        $kerangkas = $query->orderBy('jenis_level')->paginate(50);

        return response()->json([
            'message' => 'Kerangka kinerja retrieved successfully',
            'data' => $kerangkas->items(),
            'pagination' => [
                'total' => $kerangkas->total(),
                'per_page' => $kerangkas->perPage(),
                'current_page' => $kerangkas->currentPage(),
                'last_page' => $kerangkas->lastPage(),
            ]
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun_anggaran' => 'required|integer',
            'bidang_id' => 'required|exists:bidangs,id',
            'program_id' => 'required|exists:programs,id',
            'kegiatan_id' => 'nullable|exists:kegiatans,id',
            'sub_kegiatan_id' => 'nullable|exists:subkegiatans,id',
            'jenis_level' => 'required|in:program,kegiatan,sub_kegiatan',
            'indikator_id' => 'nullable|exists:indikators,id',
            'sifat_indikator' => 'sometimes|in:kumulatif,non_kumulatif',
            'target_capaian' => 'sometimes|numeric|min:0',
            'satuan' => 'nullable|string|max:50',
            'pagu_anggaran' => 'sometimes|numeric|min:0',
            'dasar_perubahan' => 'nullable|string',
        ]);

        try {
            $kerangka = $this->kerangkaService->saveOrUpdateKerangka($validated);

            return response()->json([
                'message' => 'Kerangka kinerja saved successfully',
                'data' => $kerangka->load(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas', 'realisasiKinerjas'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Save failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        $kerangka = KerangkaKinerja::with(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas', 'realisasiKinerjas'])->find($id);

        if (!$kerangka) {
            return response()->json(['message' => 'Kerangka kinerja not found'], 404);
        }

        return response()->json([
            'message' => 'Kerangka kinerja retrieved successfully',
            'data' => $kerangka
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $kerangka = KerangkaKinerja::find($id);

        if (!$kerangka) {
            return response()->json(['message' => 'Kerangka kinerja not found'], 404);
        }

        $validated = $request->validate([
            'sifat_indikator' => 'sometimes|in:kumulatif,non_kumulatif',
            'target_capaian' => 'sometimes|numeric|min:0',
            'satuan' => 'nullable|string|max:50',
            'pagu_anggaran' => 'sometimes|numeric|min:0',
            'dasar_perubahan' => 'nullable|string',
        ]);

        $validated['tahun_anggaran'] = $kerangka->tahun_anggaran;
        $validated['bidang_id'] = $kerangka->bidang_id;
        $validated['program_id'] = $kerangka->program_id;
        $validated['kegiatan_id'] = $kerangka->kegiatan_id;
        $validated['sub_kegiatan_id'] = $kerangka->sub_kegiatan_id;
        $validated['jenis_level'] = $kerangka->jenis_level;
        $validated['indikator_id'] = $kerangka->indikator_id;

        try {
            $kerangka = $this->kerangkaService->saveOrUpdateKerangka($validated);

            return response()->json([
                'message' => 'Kerangka kinerja updated successfully',
                'data' => $kerangka->load(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas', 'realisasiKinerjas'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Update failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        $kerangka = KerangkaKinerja::find($id);

        if (!$kerangka) {
            return response()->json(['message' => 'Kerangka kinerja not found'], 404);
        }

        $kerangka->delete();

        return response()->json(['message' => 'Kerangka kinerja deleted successfully']);
    }
}
