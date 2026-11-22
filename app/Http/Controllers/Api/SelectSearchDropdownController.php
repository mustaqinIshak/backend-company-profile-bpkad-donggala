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
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function bidang(Request $request)
    {
        $search = $request->get('search', '');
        
        $query = Bidang::query();
        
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
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function program(Request $request)
    {
        $search = $request->get('search', '');
        $bidangId = $request->get('bidang_id');
        
        $query = Program::query();
        
        if (!empty($search)) {
            $query->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%");
        }
        
        if (!empty($bidangId)) {
            $query->where('bidang_id', $bidangId);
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
}
