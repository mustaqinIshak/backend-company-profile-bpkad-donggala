<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subkegiatan;
use Illuminate\Http\Request;

class SubkegiatanController extends Controller
{
    /**
     * Display a listing of the resource with relationships, pagination, and search
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        
        $subkegiatan = Subkegiatan::with('kegiatan', 'indikators')
            ->when($search, function ($query) use ($search) {
                return $query->where('kode', 'like', "%{$search}%")
                             ->orWhere('nama', 'like', "%{$search}%");
            })
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return $this->success($subkegiatan);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kegiatan_id' => 'required|exists:kegiatans,id',
            'kode' => 'required|string|unique:subkegiatans,kode',
            'nama' => 'required|string',
        ]);

        $subkegiatan = Subkegiatan::create($validated);

        return $this->success($subkegiatan, 'Subkegiatan berhasil ditambahkan.', 201);
    }

    /**
     * Display the specified resource with relationships
     */
    public function show(Subkegiatan $subkegiatan)
    {
        $subkegiatan->load('kegiatan', 'indikators');
        return $this->success($subkegiatan);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Subkegiatan $subkegiatan)
    {
        $validated = $request->validate([
            'kegiatan_id' => 'sometimes|exists:kegiatans,id',
            'kode' => 'sometimes|string|unique:subkegiatans,kode,'.$subkegiatan->id,
            'nama' => 'sometimes|string',
        ]);

        $subkegiatan->update($validated);

        return $this->success($subkegiatan, 'Subkegiatan berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Subkegiatan $subkegiatan)
    {
        $subkegiatan->delete();

        return $this->success(null, 'Subkegiatan berhasil dihapus.');
    }
}
