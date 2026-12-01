<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use Illuminate\Http\Request;

class KegiatanController extends Controller
{
    /**
     * Display a listing of the resource with relationships, pagination, and search
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        
        $kegiatan = Kegiatan::with('program', 'subkegiatans', 'indikators')
            ->when($search, function ($query) use ($search) {
                return $query->where('kode', 'like', "%{$search}%")
                             ->orWhere('nama', 'like', "%{$search}%");
            })
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return $this->success($kegiatan);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'program_id' => 'required|exists:programs,id',
            'kode' => 'required|string|unique:kegiatans,kode',
            'nama' => 'required|string',
        ]);

        $kegiatan = Kegiatan::create($validated);

        return $this->success($kegiatan, 'Kegiatan berhasil ditambahkan.', 201);
    }

    /**
     * Display the specified resource with relationships
     */
    public function show(Kegiatan $kegiatan)
    {
        $kegiatan->load('program', 'subkegiatans', 'indikators');
        return $this->success($kegiatan);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Kegiatan $kegiatan)
    {
        $validated = $request->validate([
            'program_id' => 'sometimes|exists:programs,id',
            'kode' => 'sometimes|string|unique:kegiatans,kode,'.$kegiatan->id,
            'nama' => 'sometimes|string',
        ]);

        $kegiatan->update($validated);

        return $this->success($kegiatan, 'Kegiatan berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Kegiatan $kegiatan)
    {
        $kegiatan->delete();

        return $this->success(null, 'Kegiatan berhasil dihapus.');
    }
}
