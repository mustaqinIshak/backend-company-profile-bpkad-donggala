<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Realisasi;
use App\Models\Subkegiatan;
use App\Models\Indikator;
use App\Models\Satuan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RealisasiController extends Controller
{
    public function index(): JsonResponse
    {
        $realisasis = Realisasi::with(['subkegiatan', 'indikator', 'satuan'])
            ->paginate(15);

        return response()->json([
            'message' => 'Realisasi retrieved successfully',
            'data' => $realisasis->items(),
            'pagination' => [
                'total' => $realisasis->total(),
                'per_page' => $realisasis->perPage(),
                'current_page' => $realisasis->currentPage(),
                'last_page' => $realisasis->lastPage(),
            ]
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subkegiatan_id' => 'required|exists:subkegiatans,id',
            'indikator_id' => 'required|exists:indikators,id',
            'satuan_id' => 'required|exists:satuans,id',
            'target' => 'required|numeric|min:0',
            'realisasi' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        $realisasi = Realisasi::create($validated);

        return response()->json([
            'message' => 'Realisasi created successfully',
            'data' => $realisasi->load(['subkegiatan', 'indikator', 'satuan'])
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $realisasi = Realisasi::with(['subkegiatan', 'indikator', 'satuan'])->find($id);

        if (!$realisasi) {
            return response()->json(['message' => 'Realisasi not found'], 404);
        }

        return response()->json([
            'message' => 'Realisasi retrieved successfully',
            'data' => $realisasi
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $realisasi = Realisasi::find($id);

        if (!$realisasi) {
            return response()->json(['message' => 'Realisasi not found'], 404);
        }

        $validated = $request->validate([
            'target' => 'sometimes|numeric|min:0',
            'realisasi' => 'sometimes|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        $realisasi->update($validated);

        return response()->json([
            'message' => 'Realisasi updated successfully',
            'data' => $realisasi->load(['subkegiatan', 'indikator', 'satuan'])
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $realisasi = Realisasi::find($id);

        if (!$realisasi) {
            return response()->json(['message' => 'Realisasi not found'], 404);
        }

        $realisasi->delete();

        return response()->json(['message' => 'Realisasi deleted successfully']);
    }

    public function getBySubkegiatan($subkegiatanId): JsonResponse
    {
        $subkegiatan = Subkegiatan::with(['indikators', 'realisasis.satuan'])->find($subkegiatanId);

        if (!$subkegiatan) {
            return response()->json(['message' => 'Subkegiatan not found'], 404);
        }

        return response()->json([
            'message' => 'Realisasi for subkegiatan retrieved successfully',
            'data' => $subkegiatan
        ]);
    }

    public function getHierarchy($bidangId): JsonResponse
    {
        $bidang = \App\Models\Bidang::with([
            'programs.kegiatans.subkegiatans.indikators',
            'programs.kegiatans.subkegiatans.realisasis.satuan'
        ])->find($bidangId);

        if (!$bidang) {
            return response()->json(['message' => 'Bidang not found'], 404);
        }

        return response()->json([
            'message' => 'Hierarchy retrieved successfully',
            'data' => $bidang
        ]);
    }
}
