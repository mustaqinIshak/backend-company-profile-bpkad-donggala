<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use Illuminate\Http\Request;

class BidangController extends Controller
{
    /**
     * Display a listing of the resource with pagination and search.
     */
    public function index()
    {
        $perPage = request('per_page', 10);
        $search = request('search', '');
        
        $bidangs = Bidang::when($search, function ($query) use ($search) {
                            return $query->where('nama', 'like', "%{$search}%");
                        })
                        ->orderBy('id', 'desc')
                        ->paginate($perPage);

        return $this->success([
            'current_page' => $bidangs->currentPage(),
            'last_page' => $bidangs->lastPage(),
            'total' => $bidangs->total(),
            'per_page' => $bidangs->perPage(),
            'data' => $bidangs->items(),
            'next_page_url' => $bidangs->nextPageUrl(),
            'prev_page_url' => $bidangs->previousPageUrl(),
            'links' => $bidangs->linkCollection(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|unique:bidangs,nama',
        ]);

        $bidang = Bidang::create($validated);

        return $this->success($bidang, 'Bidang berhasil ditambahkan.', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Bidang $bidang)
    {
        return $this->success($bidang);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Bidang $bidang)
    {
        $validated = $request->validate([
            'nama' => 'required|string|unique:bidangs,nama,'.$bidang->id,
        ]);

        $bidang->update($validated);

        return $this->success($bidang, 'Bidang berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Bidang $bidang)
    {
        $bidang->delete();

        return $this->success(null, 'Bidang berhasil dihapus.');
    }
}
