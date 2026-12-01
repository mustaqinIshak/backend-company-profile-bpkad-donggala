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
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 10);

        $tahapans = TahapanAnggaran::where('tahun_anggaran', $tahun)
            ->orderBy('urutan')
            ->paginate($perPage, ['*'], 'page', $page);

        return $this->success([
            'current_page' => $tahapans->currentPage(),
            'last_page' => $tahapans->lastPage(),
            'total' => $tahapans->total(),
            'per_page' => $tahapans->perPage(),
            'data' => $tahapans->items(),
            'next_page_url' => $tahapans->nextPageUrl(),
            'prev_page_url' => $tahapans->previousPageUrl(),
        ], 'Tahapan anggaran retrieved successfully');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun_anggaran' => 'required|integer|min:2020|max:2099',
            'nama_tahapan' => 'required|string|max:255',
            'urutan' => 'required|integer|min:1|max:5',
            'berlaku_mulai_triwulan' => 'required|integer|min:1|max:4',
            'is_active' => 'required|boolean'
        ]);

        $tahapan = TahapanAnggaran::create($validated);

        return $this->success($tahapan, 'Tahapan anggaran created successfully', 201);
    }

    public function show($id): JsonResponse
    {
        $tahapan = TahapanAnggaran::find($id);

        if (!$tahapan) {
            return $this->error('Tahapan anggaran not found', 404);
        }

        return $this->success($tahapan, 'Tahapan anggaran retrieved successfully');
    }

    public function update(Request $request, $id): JsonResponse
    {
        $tahapan = TahapanAnggaran::find($id);

        if (!$tahapan) {
            return $this->error('Tahapan anggaran not found', 404);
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

        return $this->success($tahapan, 'Tahapan anggaran updated successfully');
    }

    public function destroy($id): JsonResponse
    {
        $tahapan = TahapanAnggaran::find($id);

        if (!$tahapan) {
            return $this->error('Tahapan anggaran not found', 404);
        }

        $tahapan->delete();

        return $this->success(null, 'Tahapan anggaran deleted successfully');
    }

    public function cloneFromPrevious($targetTahapanId, $sourceTahapanId): JsonResponse
    {
        $targetTahapan = TahapanAnggaran::find($targetTahapanId);
        $sourceTahapan = TahapanAnggaran::find($sourceTahapanId);

        if (!$targetTahapan || !$sourceTahapan) {
            return $this->error('Tahapan anggaran not found', 404);
        }

        try {
            $this->kerangkaService->cloneTahapan($sourceTahapan, $targetTahapan);
            return $this->success(['source_tahapan_id' => $sourceTahapan->id, 'target_tahapan_id' => $targetTahapan->id], 'Tahapan anggaran cloned successfully');
        } catch (\Exception $e) {
            return $this->error('Clone failed: ' . $e->getMessage(), 500);
        }
    }
}
