<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Indikator;
use Illuminate\Http\Request;

class IndikatorController extends Controller
{
    /**
     * Display a listing of the resource with pagination and search
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $search = $request->get('search', '');
        
        $indikator = Indikator::when($search, function ($query) use ($search) {
                                return $query->where('nama', 'like', "%{$search}%");
                            })
                            ->orderBy('id', 'desc')
                            ->paginate($perPage);

        return $this->success($indikator);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string',
        ]);

        $indikator = Indikator::create($validated);

        return $this->success($indikator, 'Indikator berhasil ditambahkan.', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Indikator $indikator)
    {
        return $this->success($indikator);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Indikator $indikator)
    {
        $validated = $request->validate([
            'nama' => 'required|string',
        ]);

        $indikator->update($validated);

        return $this->success($indikator, 'Indikator berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Indikator $indikator)
    {
        $indikator->delete();

        return $this->success(null, 'Indikator berhasil dihapus.');
    }
}
