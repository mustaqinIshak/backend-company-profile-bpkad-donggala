<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TahapanAnggaran;
use App\Services\KerangkaKinerjaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
        // Authorization check with specific error message
        if (!auth()->user()->hasAnyRole(['admin', 'super_admin'])) {
            return $this->error('Anda tidak memiliki izin untuk membuat tahapan anggaran. Hanya admin dan super admin yang dapat membuat tahapan anggaran.', 403);
        }

        $validated = $request->validate([
            'tahun_anggaran' => 'required|integer|min:2020|max:2099',
            'nama_tahapan' => 'required|string|max:255',
            'urutan' => 'required|integer|min:1|max:5',
            'berlaku_mulai_triwulan' => [
            'required',
            'integer',
            'min:1',
            'max:4',
                Rule::unique('tahapan_anggarans', 'berlaku_mulai_triwulan')
                ->where('tahun_anggaran', $request->input('tahun_anggaran'))
                ->where('urutan', $request->input('urutan'))
                ->whereNull('deleted_at'),
            ],
            'is_active' => 'required|boolean'
        ]);

        $tahapan = DB::transaction(function () use ($validated) {
            $trashed = TahapanAnggaran::onlyTrashed()
                ->where('urutan', $validated['urutan'])
                ->where('tahun_anggaran', $validated['tahun_anggaran'])
                ->where('berlaku_mulai_triwulan', $validated['berlaku_mulai_triwulan'])
                ->first();

            if ($trashed) {
                $trashed->restore();
                $trashed->update($validated);
                $record = $trashed->fresh();
            } else {
                $record = TahapanAnggaran::create($validated);
            }

            if ($validated['is_active']) {
                TahapanAnggaran::where('tahun_anggaran', $record->tahun_anggaran)
                    ->where('id', '!=', $record->id)
                    ->update(['is_active' => false]);
            }

            return $record;
        });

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
        // Authorization check with specific error message
        if (!auth()->user()->hasAnyRole(['admin', 'super_admin'])) {
            return $this->error('Anda tidak memiliki izin untuk mengubah tahapan anggaran. Hanya admin dan super admin yang dapat mengubah tahapan anggaran.', 403);
        }

        $tahapan = TahapanAnggaran::find($id);

        if (!$tahapan) {
            return $this->error('Tahapan anggaran not found', 404);
        }

        $validated = $request->validate([
            'nama_tahapan' => 'sometimes|string|max:255',
            'urutan' => 'sometimes|integer|min:1|max:5',
            'berlaku_mulai_triwulan' => [
                'sometimes',
                'integer',
                'min:1',
                'max:4',
                Rule::unique('tahapan_anggarans', 'berlaku_mulai_triwulan')
                    ->where('tahun_anggaran', $tahapan->tahun_anggaran)
                    ->where('urutan', $request->input('urutan', $tahapan->urutan))
                    ->whereNull('deleted_at')
                    ->ignore($tahapan->id, 'id'),
            ],
            'is_active' => 'sometimes|boolean',
        ]);

        // Jika mengaktifkan tahapan ini, nonaktifkan tahapan lain di tahun yang sama
        $tahunAnggaran = $tahapan->tahun_anggaran;
        DB::transaction(function () use ($tahapan, $validated, $tahunAnggaran) {
        // 1. Hapus permanen arsip soft delete yang bentrok jika database memakai strict UNIQUE index
            if (isset($validated['berlaku_mulai_triwulan']) || isset($validated['tahun_anggaran']) || isset($validated['urutan'])) {
                $triwulan = $validated['berlaku_mulai_triwulan'] ?? $tahapan->berlaku_mulai_triwulan;
                $urutan = $validated['urutan'] ?? $tahapan->urutan;

                TahapanAnggaran::onlyTrashed()
                    ->where('tahun_anggaran', $tahunAnggaran)
                    ->where('berlaku_mulai_triwulan', $triwulan)
                    ->where('urutan', $urutan)
                    ->forceDelete();
            }

            // 2. Jika mengaktifkan tahapan ini, nonaktifkan tahapan lain di tahun target ($tahunAnggaran)
            if ($validated['is_active'] ?? false) {
                TahapanAnggaran::where('tahun_anggaran', $tahunAnggaran)
                    ->where('id', '!=', $tahapan->id)
                    ->update(['is_active' => false]);
            }

            // 3. Simpan perubahan tahapan saat ini
            $tahapan->update($validated);
        });

        return $this->success($tahapan, 'Tahapan anggaran updated successfully');
    }

    public function destroy($id): JsonResponse
    {
        // Authorization check with specific error message
        if (!auth()->user()->hasAnyRole(['admin', 'super_admin'])) {
            return $this->error('Anda tidak memiliki izin untuk menghapus tahapan anggaran. Hanya admin dan super admin yang dapat menghapus tahapan anggaran.', 403);
        }

        $tahapan = TahapanAnggaran::find($id);

        if (!$tahapan) {
            return $this->error('Tahapan anggaran not found', 404);
        }

        $tahapan->delete();

        return $this->success(null, 'Tahapan anggaran deleted successfully');
    }

    public function cloneFromPrevious($targetTahapanId, $sourceTahapanId): JsonResponse
    {
        // Authorization check with specific error message
        if (!auth()->user()->hasAnyRole(['admin', 'super_admin'])) {
            return $this->error('Anda tidak memiliki izin untuk menduplikasi tahapan anggaran. Hanya admin dan super admin yang dapat menduplikasi tahapan anggaran.', 403);
        }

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
