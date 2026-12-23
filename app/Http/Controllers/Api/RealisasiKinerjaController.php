<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KerangkaKinerja;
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
        $user = auth()->user();
        $kerangkaKinerjaId = $request->query('kerangka_kinerja_id');
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 50);

        if (!$kerangkaKinerjaId) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter kerangka_kinerja_id is required'
            ], 400);
        }

        // Authorization check for staff: validate bidang
        if ($user->hasRole('staff')) {
            $kerangka = KerangkaKinerja::find($kerangkaKinerjaId);
            
            if (!$kerangka) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kerangka kinerja tidak ditemukan'
                ], 404);
            }

            // Check if user's primary bidang matches kerangka's bidang
            $userPrimaryBidang = $user->userBidangs()->where('is_primary', true)->first();
            
            if (!$userPrimaryBidang || $userPrimaryBidang->bidang_id !== $kerangka->bidang_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya dapat melihat realisasi kinerja untuk bidang Anda sendiri'
                ], 403);
            }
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
        $user = auth()->user();
        
        // Ensure bidangs relationship is loaded for authorization checks
        if (!$user->relationLoaded('bidangs')) {
            $user->load('bidangs');
        }
        
        $validated = $request->validate([
            'kerangka_kinerja_id' => 'required|exists:kerangka_kinerjas,id',
            'triwulan' => 'required|integer|min:1|max:4',
            'realisasi_capaian' => 'required|numeric|min:0',
            'realisasi_anggaran' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        // Authorization check for staff: validate bidang
        if ($user->hasRole('staff')) {
            $kerangka = KerangkaKinerja::find($validated['kerangka_kinerja_id']);
            
            if (!$kerangka) {
                return $this->error('Kerangka kinerja tidak ditemukan', 404);
            }

            // Check if user's primary bidang matches kerangka's bidang
            $userPrimaryBidang = $user->userBidangs()->where('is_primary', true)->first();
            
            if (!$userPrimaryBidang || $userPrimaryBidang->bidang_id !== $kerangka->bidang_id) {
                return $this->error('Anda hanya dapat menginput realisasi kinerja untuk bidang Anda sendiri', 403);
            }
        }

        $validated['created_by_id'] = $user->id;

        $realisasi = $this->realisasiService->saveRealisasi($validated);

        return response()->json([
            'success' => true,
            'message' => 'Realisasi Kinerja berhasil disimpan',
            'data' => $this->realisasiService->formatRealisasiResponse($realisasi)
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $realisasi = RealisasiKinerja::with(['kerangkaKinerja.riwayatPaguKinerjas.tahapanAnggaran', 'creator'])->find($id);

        if (!$realisasi) {
            return response()->json([
                'success' => false,
                'message' => 'Realisasi Kinerja tidak ditemukan'
            ], 404);
        }

        $user = auth()->user();
        
        // Authorization check for staff: validate bidang
        if ($user->hasRole('staff')) {
            $kerangka = $realisasi->kerangkaKinerja;
            $userPrimaryBidang = $user->userBidangs()->where('is_primary', true)->first();
            
            if (!$userPrimaryBidang || $userPrimaryBidang->bidang_id !== $kerangka->bidang_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya dapat melihat realisasi kinerja untuk bidang Anda sendiri'
                ], 403);
            }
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

        $user = auth()->user();
        
        // Authorization check for staff: validate bidang
        if ($user->hasRole('staff')) {
            $kerangka = $realisasi->kerangkaKinerja;
            $userPrimaryBidang = $user->userBidangs()->where('is_primary', true)->first();
            
            if (!$userPrimaryBidang || $userPrimaryBidang->bidang_id !== $kerangka->bidang_id) {
                return $this->error('Anda hanya dapat mengubah realisasi kinerja untuk bidang Anda sendiri', 403);
            }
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

        $user = auth()->user();
        
        // Authorization check for staff: validate bidang
        if ($user->hasRole('staff')) {
            $kerangka = $realisasi->kerangkaKinerja;
            $userPrimaryBidang = $user->userBidangs()->where('is_primary', true)->first();
            
            if (!$userPrimaryBidang || $userPrimaryBidang->bidang_id !== $kerangka->bidang_id) {
                return $this->error('Anda hanya dapat menghapus realisasi kinerja untuk bidang Anda sendiri', 403);
            }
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
        $user = auth()->user();
        
        // Authorization check for staff: validate bidang
        if ($user->hasRole('staff')) {
            $kerangka = KerangkaKinerja::find($kerangkaKinerjaId);
            
            if (!$kerangka) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kerangka kinerja tidak ditemukan'
                ], 404);
            }

            // Check if user's primary bidang matches kerangka's bidang
            $userPrimaryBidang = $user->userBidangs()->where('is_primary', true)->first();
            
            if (!$userPrimaryBidang || $userPrimaryBidang->bidang_id !== $kerangka->bidang_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya dapat melihat realisasi kinerja untuk bidang Anda sendiri'
                ], 403);
            }
        }

        $realisasis = RealisasiKinerja::where('kerangka_kinerja_id', $kerangkaKinerjaId)
            ->orderBy('triwulan')
            ->get();

        $realisasis = $realisasis->map(fn($r) => $this->realisasiService->formatRealisasiResponse($r));

        return response()->json([
            'success' => true,
            'data' => $realisasis
        ]);
    }

    /**
     * Get realisasi kinerja untuk user yang di-filter berdasarkan bidang user
     * Digunakan untuk staff yang hanya bisa melihat realisasi kinerja bidang mereka.
     * Untuk super_admin, dapat memfilter bidang tertentu melalui query `bidang_id`
     * (jika tidak dikirim, akan menampilkan seluruh bidang).
     */
    public function getByMyBidang(Request $request): JsonResponse
    {
        $user = auth()->user();
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 50);
        $tahun = $request->query('tahun_anggaran');
        $bidangId = $request->query('bidang_id');

        if ($user->hasRole('super_admin')) {
            // super_admin bebas memilih bidang; tanpa bidang_id berarti semua bidang
            $targetBidangId = $bidangId ? (int) $bidangId : null;
        } else {
            // Get user's primary bidang
            $userPrimaryBidang = $user->userBidangs()->where('is_primary', true)->first();

            if (!$userPrimaryBidang) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak memiliki bidang yang terikat'
                ], 403);
            }

            // Non super_admin selalu dibatasi ke bidang utamanya sendiri
            $targetBidangId = (int) $userPrimaryBidang->bidang_id;
        }

        // Build query: get realisasi kinerja through kerangka kinerja that belongs to target bidang
        $query = RealisasiKinerja::query()
            ->whereHas('kerangkaKinerja', function ($q) use ($targetBidangId, $tahun) {
                if ($targetBidangId !== null) {
                    $q->where('bidang_id', $targetBidangId);
                }

                if ($tahun) {
                    $q->where('tahun_anggaran', $tahun);
                }
            })
            ->with(['kerangkaKinerja.subKegiatan']);

        $realisasis = $query->orderBy('created_at', 'desc')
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
}

