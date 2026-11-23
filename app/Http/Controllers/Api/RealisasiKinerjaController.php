<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RealisasiKinerja;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RealisasiKinerjaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kerangka_kinerja_id' => 'required|exists:kerangka_kinerjas,id',
            'triwulan' => 'required|integer|min:1|max:4',
            'realisasi_capaian' => 'required|numeric|min:0',
            'realisasi_anggaran' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        $realisasi = RealisasiKinerja::updateOrCreate(
            [
                'kerangka_kinerja_id' => $validated['kerangka_kinerja_id'],
                'triwulan' => $validated['triwulan'],
            ],
            $validated
        );

        return response()->json([
            'message' => 'Realisasi kinerja saved successfully',
            'data' => $realisasi->load('kerangkaKinerja')
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $realisasi = RealisasiKinerja::with('kerangkaKinerja')->find($id);

        if (!$realisasi) {
            return response()->json(['message' => 'Realisasi kinerja not found'], 404);
        }

        return response()->json([
            'message' => 'Realisasi kinerja retrieved successfully',
            'data' => $realisasi
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $realisasi = RealisasiKinerja::find($id);

        if (!$realisasi) {
            return response()->json(['message' => 'Realisasi kinerja not found'], 404);
        }

        $validated = $request->validate([
            'realisasi_capaian' => 'sometimes|numeric|min:0',
            'realisasi_anggaran' => 'sometimes|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        $realisasi->update($validated);

        return response()->json([
            'message' => 'Realisasi kinerja updated successfully',
            'data' => $realisasi->load('kerangkaKinerja')
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $realisasi = RealisasiKinerja::find($id);

        if (!$realisasi) {
            return response()->json(['message' => 'Realisasi kinerja not found'], 404);
        }

        $realisasi->delete();

        return response()->json(['message' => 'Realisasi kinerja deleted successfully']);
    }

    public function getByKerangka($kerangkaKinerjaId): JsonResponse
    {
        $realisasis = RealisasiKinerja::where('kerangka_kinerja_id', $kerangkaKinerjaId)
            ->orderBy('triwulan')
            ->get();

        return response()->json([
            'message' => 'Realisasi kinerja retrieved successfully',
            'data' => $realisasis
        ]);
    }
}
