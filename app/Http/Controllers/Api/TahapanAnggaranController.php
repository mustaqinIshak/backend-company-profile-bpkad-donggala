<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TahapanAnggaran;
use App\Services\KerangkaKinerjaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TahapanAnggaranController extends Controller
{
    protected $kerangkaService;

    public function __construct(KerangkaKinerjaService $kerangkaService)
    {
        $this->kerangkaService = $kerangkaService;
    }

    public function index(Request $request): JsonResponse
    {
        $tahun = $request->query('tahun', date('Y'));
        $tahapans = TahapanAnggaran::where('tahun_anggaran', $tahun)
            ->orderBy('urutan')
            ->get();

        return response()->json([
            'message' => 'Tahapan anggaran retrieved successfully',
            'data' => $tahapans
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun_anggaran' => 'required|integer|min:2020|max:2099',
            'nama_tahapan' => 'required|string|max:255',
            'urutan' => 'required|integer|min:1|max:5',
            'berlaku_mulai_triwulan' => 'required|integer|min:1|max:4',
        ]);

        $tahapan = TahapanAnggaran::create($validated);

        return response()->json([
            'message' => 'Tahapan anggaran created successfully',
            'data' => $tahapan
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $tahapan = TahapanAnggaran::find($id);

        if (!$tahapan) {
            return response()->json(['message' => 'Tahapan anggaran not found'], 404);
        }

        return response()->json([
            'message' => 'Tahapan anggaran retrieved successfully',
            'data' => $tahapan
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $tahapan = TahapanAnggaran::find($id);

        if (!$tahapan) {
            return response()->json(['message' => 'Tahapan anggaran not found'], 404);
        }

        $validated = $request->validate([
            'nama_tahapan' => 'sometimes|string|max:255',
            'urutan' => 'sometimes|integer|min:1|max:5',
            'berlaku_mulai_triwulan' => 'sometimes|integer|min:1|max:4',
            'is_active' => 'sometimes|boolean',
        ]);

        // Jika mengaktifkan tahapan ini, nonaktifkan tahapan lain di tahun yang sama
        if ($validated['is_active'] ?? false) {
            TahapanAnggaran::where('tahun_anggaran', $tahapan->tahun_anggaran)
                ->where('id', '!=', $tahapan->id)
                ->update(['is_active' => false]);
        }

        $tahapan->update($validated);

        return response()->json([
            'message' => 'Tahapan anggaran updated successfully',
            'data' => $tahapan
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $tahapan = TahapanAnggaran::find($id);

        if (!$tahapan) {
            return response()->json(['message' => 'Tahapan anggaran not found'], 404);
        }

        $tahapan->delete();

        return response()->json(['message' => 'Tahapan anggaran deleted successfully']);
    }

    public function cloneFromPrevious($targetTahapanId, $sourceTahapanId): JsonResponse
    {
        $targetTahapan = TahapanAnggaran::find($targetTahapanId);
        $sourceTahapan = TahapanAnggaran::find($sourceTahapanId);

        if (!$targetTahapan || !$sourceTahapan) {
            return response()->json(['message' => 'Tahapan anggaran not found'], 404);
        }

        try {
            $this->kerangkaService->cloneTahapan($sourceTahapan, $targetTahapan);
            return response()->json(['message' => 'Tahapan anggaran cloned successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Clone failed: ' . $e->getMessage()], 500);
        }
    }
}
