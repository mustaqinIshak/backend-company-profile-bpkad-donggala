<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return $this->success(Program::all());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'required|string|unique:programs,kode',
            'nama' => 'required|string',
        ]);

        $program = Program::create($validated);

        return $this->success($program, 'Program berhasil ditambahkan.', 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Program $program)
    {
        return $this->success($program);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Program $program)
    {
        $validated = $request->validate([
            'kode' => 'sometimes|string|unique:programs,kode,'.$program->id,
            'nama' => 'sometimes|string',
        ]);

        $program->update($validated);

        return $this->success($program, 'Program berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Program $program)
    {
        $program->delete();

        return $this->success(null, 'Program berhasil dihapus.');
    }

    /**
     * Attach bidang(s) to program
     */
    public function attachBidang(Request $request, Program $program)
    {
        $validated = $request->validate([
            'bidang_id' => 'required|exists:bidangs,id',
        ]);

        $program->bidangs()->attach($validated['bidang_id']);

        return $this->success($program->load('bidangs'), 'Bidang berhasil ditambahkan ke Program.');
    }

    /**
     * Detach bidang from program
     */
    public function detachBidang(Request $request, Program $program)
    {
        $validated = $request->validate([
            'bidang_id' => 'required|exists:bidangs,id',
        ]);

        $program->bidangs()->detach($validated['bidang_id']);

        return $this->success($program->load('bidangs'), 'Bidang berhasil dihapus dari Program.');
    }
}
