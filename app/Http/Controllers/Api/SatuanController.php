<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Satuan;
use Illuminate\Http\Request;

class SatuanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return $this->success(Satuan::all());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|unique:satuans,nama',
        ]);

        $satuan = Satuan::create($validated);

        return $this->success($satuan, 'Satuan berhasil ditambahkan.', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Satuan $satuan)
    {
        return $this->success($satuan);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Satuan $satuan)
    {
        $validated = $request->validate([
            'nama' => 'required|string|unique:satuans,nama,'.$satuan->id,
        ]);

        $satuan->update($validated);

        return $this->success($satuan, 'Satuan berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Satuan $satuan)
    {
        $satuan->delete();

        return $this->success(null, 'Satuan berhasil dihapus.');
    }
}
