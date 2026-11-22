<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use Illuminate\Http\Request;

class KegiatanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return $this->success(Kegiatan::all());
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
     * Display the specified resource.
     */
    public function show(Kegiatan $kegiatan)
    {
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
