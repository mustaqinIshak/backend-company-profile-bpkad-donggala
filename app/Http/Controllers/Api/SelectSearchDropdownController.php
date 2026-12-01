<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Program;
use App\Models\Kegiatan;
use App\Models\Subkegiatan;
use App\Models\Indikator;
use App\Models\Satuan;
use Illuminate\Http\Request;

class SelectSearchDropdownController extends Controller
{
    /**
     * Get Bidang dropdown data
     * For non-super_admin: only show assigned bidangs
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function bidang(Request $request)
    {
        $user = auth()->user();
        $search = $request->get('search', '');
        
        $query = Bidang::query();
        
        // ✓ Authorization: Filter by user's bidangs if not super_admin
        if (!$user->hasRole('super_admin')) {
            $bidangIds = $user->getBidangIds();
            $query->whereIn('id', $bidangIds);
        }
        
        if (!empty($search)) {
            $query->where('nama', 'like', "%{$search}%");
        }
        
        $data = $query->select(['id', 'nama'])
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => $item->nama,
                     ]);
        
        return $this->success($data, 'Data Bidang berhasil dimuat');
    }

    /**
     * Get Program dropdown data
     * For non-super_admin: only show programs from their assigned bidangs
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function program(Request $request)
    {
        $user = auth()->user();
        $search = $request->get('search', '');
        $bidangId = $request->get('bidang_id');
        
        $query = Program::query();
        
        // ✓ Authorization: Filter by user's bidangs if not super_admin
        if (!$user->hasRole('super_admin')) {
            $bidangIds = $user->getBidangIds();
            $query->whereIn('bidang_id', $bidangIds);
        } elseif (!empty($bidangId)) {
            // Super admin can filter by specific bidang
            $query->where('bidang_id', $bidangId);
        }
        
        if (!empty($search)) {
            $query->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%");
        }
        
        $data = $query->select(['id', 'kode', 'nama'])
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => "{$item->kode} - {$item->nama}",
                     ]);
        
        return $this->success($data, 'Data Program berhasil dimuat');
    }

    /**
     * Get Kegiatan dropdown data
     * Filtered by program_id (which is already filtered by user's bidangs in program endpoint)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function kegiatan(Request $request)
    {
        $search = $request->get('search', '');
        $programId = $request->get('program_id');
        
        $query = Kegiatan::query();
        
        if (!empty($search)) {
            $query->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%");
        }
        
        if (!empty($programId)) {
            $query->where('program_id', $programId);
        }
        
        $data = $query->select(['id', 'kode', 'nama'])
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => "{$item->kode} - {$item->nama}",
                     ]);
        
        return $this->success($data, 'Data Kegiatan berhasil dimuat');
    }

    /**
     * Get Subkegiatan dropdown data
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function subkegiatan(Request $request)
    {
        $search = $request->get('search', '');
        $kegiatanId = $request->get('kegiatan_id');
        
        $query = Subkegiatan::query();
        
        if (!empty($search)) {
            $query->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%");
        }
        
        if (!empty($kegiatanId)) {
            $query->where('kegiatan_id', $kegiatanId);
        }
        
        $data = $query->select(['id', 'kode', 'nama'])
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => "{$item->kode} - {$item->nama}",
                     ]);
        
        return $this->success($data, 'Data Subkegiatan berhasil dimuat');
    }

    /**
     * Get Indikator dropdown data
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function indikator(Request $request)
    {
        $search = $request->get('search', '');
        
        $query = Indikator::query();
        
        if (!empty($search)) {
            $query->where('nama', 'like', "%{$search}%");
        }
        
        $data = $query->select(['id', 'nama'])
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => $item->nama,
                     ]);
        
        return $this->success($data, 'Data Indikator berhasil dimuat');
    }

    /**
     * Get Satuan dropdown data
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function satuan(Request $request)
    {
        $search = $request->get('search', '');
        
        $query = Satuan::query();
        
        if (!empty($search)) {
            $query->where('nama', 'like', "%{$search}%");
        }
        
        $data = $query->select(['id', 'nama'])
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => $item->nama,
                     ]);
        
        return $this->success($data, 'Data Satuan berhasil dimuat');
    }

    // ══════════════════════════════════════════════════════════════
    // KERANGKA KINERJA SPECIFIC ENDPOINTS
    // ══════════════════════════════════════════════════════════════

    /**
     * Get Bidangs for Kerangka Kinerja creation
     * Returns user's assigned bidangs with metadata
     * - Single bidang user: bidang read-only (can_select: false)
     * - Multi bidang user: can select (can_select: true)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function kerangkaKinerjaBidangs(Request $request)
    {
        $user = auth()->user();
        
        // Eager load bidangs to avoid N+1 queries
        if (!$user->relationLoaded('bidangs')) {
            $user->load('bidangs');
        }
        
        // Get user's assigned bidangs only
        $userBidangIds = $user->getBidangIds();
        $bidangs = Bidang::whereIn('id', $userBidangIds)
                         ->select('id', 'nama')
                         ->get();
        
        $totalBidangs = $bidangs->count();
        $primaryBidangId = $user->getPrimaryBidangId();
        
        $data = $bidangs->map(fn ($bidang) => [
            'id'         => $bidang->id,
            'name'       => $bidang->nama,
            'is_primary' => $primaryBidangId === $bidang->id,
            'can_select' => $totalBidangs > 1,
        ]);
        
        return $this->success($data, 'Data Bidang untuk Kerangka Kinerja berhasil dimuat');
    }

    /**
     * Get Programs for Kerangka Kinerja (filtered by bidang_id)
     * Only returns programs associated with the specified bidang via pivot table
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function kerangkaKinerjaProgram(Request $request)
    {
        $user = auth()->user();
        $search = $request->get('search', '');
        $bidangId = $request->integer('bidang_id');
        
        // ✓ Validate: User dapat access bidang ini?
        if (!$user->canAccessBidang($bidangId)) {
            return $this->error('Anda tidak memiliki akses ke bidang ini', 403);
        }
        
        // Get programs associated with this bidang via pivot table
        $query = Program::whereHas('bidangs', function ($q) use ($bidangId) {
            $q->where('bidang_id', $bidangId);
        });
        
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%");
            });
        }
        
        $data = $query->select(['id', 'kode', 'nama'])
                     ->orderBy('kode')
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => "{$item->kode} - {$item->nama}",
                     ]);
        
        return $this->success($data, 'Data Program untuk Kerangka Kinerja berhasil dimuat');
    }

    /**
     * Get Kegiatan for Kerangka Kinerja (filtered by program_id)
     * Returns kegiatan belonging to the selected program
     * Validates that program belongs to user's authorized bidang
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function kerangkaKinerjaKegiatan(Request $request)
    {
        $user = auth()->user();
        $search = $request->get('search', '');
        $programId = $request->integer('program_id');
        
        // ✓ Validate: Program belongs to user's authorized bidang
        $program = Program::with('bidangs')->find($programId);
        if (!$program) {
            return $this->error('Program tidak ditemukan', 404);
        }
        
        // Check if user has access to any bidang associated with this program
        $hasAccess = false;
        foreach ($program->bidangs as $bidang) {
            if ($user->canAccessBidang($bidang->id)) {
                $hasAccess = true;
                break;
            }
        }
        
        if (!$hasAccess) {
            return $this->error('Anda tidak memiliki akses ke program ini', 403);
        }
        
        $query = Kegiatan::where('program_id', $programId);
        
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%");
            });
        }
        
        $data = $query->select(['id', 'kode', 'nama', 'program_id'])
                     ->orderBy('kode')
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => "{$item->kode} - {$item->nama}",
                     ]);
        
        return $this->success($data, 'Data Kegiatan untuk Kerangka Kinerja berhasil dimuat');
    }

    /**
     * Get Subkegiatan for Kerangka Kinerja (filtered by kegiatan_id)
     * Returns subkegiatan belonging to the selected kegiatan
     * Validates that kegiatan belongs to program authorized for user
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function kerangkaKinerjaSubkegiatan(Request $request)
    {
        $user = auth()->user();
        $search = $request->get('search', '');
        $kegiatanId = $request->integer('kegiatan_id');
        
        // ✓ Validate: Kegiatan exists and belongs to authorized program/bidang
        $kegiatan = Kegiatan::with('program.bidangs')->find($kegiatanId);
        if (!$kegiatan) {
            return $this->error('Kegiatan tidak ditemukan', 404);
        }
        
        // Check if user has access to the program's bidang
        $hasAccess = false;
        foreach ($kegiatan->program->bidangs as $bidang) {
            if ($user->canAccessBidang($bidang->id)) {
                $hasAccess = true;
                break;
            }
        }
        
        if (!$hasAccess) {
            return $this->error('Anda tidak memiliki akses ke kegiatan ini', 403);
        }
        
        $query = Subkegiatan::where('kegiatan_id', $kegiatanId);
        
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%");
            });
        }
        
        $data = $query->select(['id', 'kode', 'nama', 'kegiatan_id'])
                     ->orderBy('kode')
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => "{$item->kode} - {$item->nama}",
                     ]);
        
        return $this->success($data, 'Data Subkegiatan untuk Kerangka Kinerja berhasil dimuat');
    }

    /**
     * Get Indikator for Kerangka Kinerja (no filter)
     * Indikator bersifat universal, digunakan untuk semua kerangka
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function kerangkaKinerjaIndikator(Request $request)
    {
        $search = $request->get('search', '');
        
        $query = Indikator::query();
        
        if (!empty($search)) {
            $query->where('nama', 'like', "%{$search}%");
        }
        
        $data = $query->select(['id', 'nama'])
                     ->orderBy('nama')
                     ->limit(50)
                     ->get()
                     ->map(fn ($item) => [
                         'value' => $item->id,
                         'label' => $item->nama,
                     ]);
        
        return $this->success($data, 'Data Indikator untuk Kerangka Kinerja berhasil dimuat');
    }
}
