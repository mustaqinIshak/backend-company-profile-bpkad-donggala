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
        
        // Ensure bidangs relationship is loaded for getBidangIds() calls
        if (!$user->relationLoaded('bidangs')) {
            $user->load('bidangs');
        }
        
        $tahun = $request->query('tahun', date('Y'));
        $bidangId = $request->query('bidang_id');
        $search = trim((string) $request->query('search', ''));
        $page = (int)$request->query('page', 1);

        $query = KerangkaKinerja::where('tahun_anggaran', $tahun)
            ->with(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas.tahapanAnggaran', 'realisasiKinerjas']);

        // ✓ Authorization: Filter by user's bidangs if not super_admin
        if (!$user->hasRole('super_admin')) {
            $bidangIds = $user->getBidangIds();
            
            // If user has no bidang access, return empty result with clear message
            if (empty($bidangIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda belum memiliki akses ke bidang manapun. Hubungi administrator untuk mendapat akses.'
                ], 403);
            }
            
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

        // Search by kode or nama on related program, kegiatan, sub kegiatan, and indikator
        if ($search !== '') {
            $like = "%{$search}%";

            $query->where(function ($q) use ($like) {
                $q->whereHas('program', function ($relation) use ($like) {
                    $relation->where('kode', 'like', $like)
                        ->orWhere('nama', 'like', $like);
                })
                ->orWhereHas('kegiatan', function ($relation) use ($like) {
                    $relation->where('kode', 'like', $like)
                        ->orWhere('nama', 'like', $like);
                })
                ->orWhereHas('subKegiatan', function ($relation) use ($like) {
                    $relation->where('kode', 'like', $like)
                        ->orWhere('nama', 'like', $like);
                })
                ->orWhereHas('indikator', function ($relation) use ($like) {
                    $relation->where('nama', 'like', $like);
                });
            });
        }

        $perPage = 50;
        $kerangkas = $query->orderBy('jenis_level')->paginate($perPage, ['*'], 'page', $page);

        // Build query string for pagination URLs
        $queryParams = array_filter([
            'tahun' => $tahun,
            'bidang_id' => $bidangId,
            'search' => $search,
        ]);
        
        $queryString = !empty($queryParams) ? '?' . http_build_query($queryParams) : '?';
        $apiPath = '/api/kerangka-kinerja';

        return $this->success([
            'current_page' => $kerangkas->currentPage(),
            'last_page' => $kerangkas->lastPage(),
            'total' => $kerangkas->total(),
            'total_pages' => $kerangkas->lastPage(),
            'per_page' => $kerangkas->perPage(),
            'data' => $kerangkas->items(),
            'next_page_url' => $kerangkas->currentPage() < $kerangkas->lastPage() 
                ? $apiPath . $queryString . (strpos($queryString, '&') === false && strpos($queryString, 'page=') === false ? '&' : '') . 'page=' . ($kerangkas->currentPage() + 1)
                : null,
            'prev_page_url' => $kerangkas->currentPage() > 1 
                ? $apiPath . $queryString . (strpos($queryString, '&') === false && strpos($queryString, 'page=') === false ? '&' : '') . 'page=' . ($kerangkas->currentPage() - 1)
                : null,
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
                $kerangka->load(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas.tahapanAnggaran', 'realisasiKinerjas']),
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
        $kerangka = KerangkaKinerja::with(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas.tahapanAnggaran', 'realisasiKinerjas'])->find($id);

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
            'tahun_anggaran' => 'sometimes|integer',
            'bidang_id' => 'sometimes|exists:bidangs,id',
            'program_id' => 'sometimes|exists:programs,id',
            'kegiatan_id' => 'nullable|exists:kegiatans,id',
            'sub_kegiatan_id' => 'nullable|exists:subkegiatans,id',
            'jenis_level' => 'sometimes|in:program,kegiatan,sub_kegiatan',
            'indikator_id' => 'nullable|exists:indikators,id',
            'sifat_indikator' => 'sometimes|in:kumulatif,non_kumulatif',
            'target_capaian' => 'sometimes|numeric|min:0',
            'satuan' => 'nullable|string|max:50',
            'pagu_indikatif' => 'sometimes|numeric|min:0',
            'dasar_perubahan' => 'nullable|string',
        ]);

        // ✓ Authorization check jika bidang_id diubah
        if (!$user->hasRole('super_admin') && isset($validated['bidang_id']) && $validated['bidang_id'] != $kerangka->bidang_id) {
            if (!$user->canAccessBidang($validated['bidang_id'])) {
                return $this->error('Anda tidak memiliki akses ke bidang tujuan ini', 403);
            }
        }

        try {
            $kerangka = $this->kerangkaService->updateKerangka($kerangka, $validated);

            return $this->success(
                $kerangka->load(['bidang', 'program', 'kegiatan', 'subKegiatan', 'indikator', 'riwayatPaguKinerjas.tahapanAnggaran', 'realisasiKinerjas']),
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
