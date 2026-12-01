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
        $user = auth()->user();
        $tahun = $request->query('tahun', date('Y'));
        $bidangId = $request->query('bidang_id');

        $query = KerangkaKinerja::where('tahun_anggaran', $tahun)
            ->with(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas', 'realisasiKinerjas']);

        // ✓ Authorization: Filter by user's bidangs if not super_admin
        if (!$user->hasRole('super_admin')) {
            $bidangIds = $user->getBidangIds();
            $query->whereIn('bidang_id', $bidangIds);
        } elseif ($bidangId) {
            // Super admin can filter by specific bidang
            $query->where('bidang_id', $bidangId);
        }

        // If non-super-admin provide bidang_id, verify they have access
        if (!$user->hasRole('super_admin') && $bidangId) {
            if (!$user->canAccessBidang($bidangId)) {
                return $this->error('Anda tidak memiliki akses ke bidang ini', 403);
            }
            $query->where('bidang_id', $bidangId);
        }

        $kerangkas = $query->orderBy('jenis_level')->paginate(50);

        return $this->success([
            'current_page' => $kerangkas->currentPage(),
            'last_page' => $kerangkas->lastPage(),
            'total' => $kerangkas->total(),
            'per_page' => $kerangkas->perPage(),
            'data' => $kerangkas->items(),
            'next_page_url' => $kerangkas->nextPageUrl(),
            'prev_page_url' => $kerangkas->previousPageUrl(),
        ], 'Kerangka kinerja retrieved successfully', 200);
    }

    public function store(Request $request): JsonResponse
    {
        $user = auth()->user();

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
            'pagu_indikatif' => 'sometimes|numeric|min:0',
            'dasar_perubahan' => 'nullable|string',
        ]);

        // ✓ Authorization check
        if (!$user->hasRole('super_admin')) {
            if (!$user->canAccessBidang($validated['bidang_id'])) {
                return $this->error('Anda tidak memiliki akses ke bidang ini', 403);
            }
        }

        try {
            $kerangka = $this->kerangkaService->saveOrUpdateKerangka($validated);

            return $this->success(
                $kerangka->load(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas', 'realisasiKinerjas']),
                'Kerangka kinerja saved successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->error('Save failed: ' . $e->getMessage(), 500);
        }
    }

    public function show($id): JsonResponse
    {
        $user = auth()->user();
        $kerangka = KerangkaKinerja::with(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas', 'realisasiKinerjas'])->find($id);

        if (!$kerangka) {
            return $this->error('Kerangka kinerja not found', 404);
        }

        // ✓ Authorization check
        if (!$user->hasRole('super_admin')) {
            if (!$user->canAccessBidang($kerangka->bidang_id)) {
                return $this->error('Anda tidak memiliki akses ke kerangka kinerja ini', 403);
            }
        }

        return $this->success(
            $kerangka,
            'Kerangka kinerja retrieved successfully'
        );
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = auth()->user();
        $kerangka = KerangkaKinerja::find($id);

        if (!$kerangka) {
            return $this->error('Kerangka kinerja not found', 404);
        }

        // ✓ Authorization check
        if (!$user->hasRole('super_admin')) {
            if (!$user->canAccessBidang($kerangka->bidang_id)) {
                return $this->error('Anda tidak memiliki akses ke kerangka kinerja ini', 403);
            }
        }

        $validated = $request->validate([
            'sifat_indikator' => 'sometimes|in:kumulatif,non_kumulatif',
            'target_capaian' => 'sometimes|numeric|min:0',
            'satuan' => 'nullable|string|max:50',
            'pagu_indikatif' => 'sometimes|numeric|min:0',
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

            return $this->success(
                $kerangka->load(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas', 'realisasiKinerjas']),
                'Kerangka kinerja updated successfully'
            );
        } catch (\Exception $e) {
            return $this->error('Update failed: ' . $e->getMessage(), 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        $user = auth()->user();
        $kerangka = KerangkaKinerja::find($id);

        if (!$kerangka) {
            return $this->error('Kerangka kinerja not found', 404);
        }

        // ✓ Authorization check
        if (!$user->hasRole('super_admin')) {
            if (!$user->canAccessBidang($kerangka->bidang_id)) {
                return $this->error('Anda tidak memiliki akses ke kerangka kinerja ini', 403);
            }
        }

        $kerangka->delete();

        return $this->success(
            null,
            'Kerangka kinerja deleted successfully'
        );
    }
}
