<?php

namespace App\Http\Controllers\Api;

use App\Models\Admin;
use App\Models\UserBidang;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserBidangController extends Controller
{
    /**
     * GET /api/users/{userId}/bidangs
     * List bidangs assigned to user
     */
    public function index(Admin $user, Request $request): JsonResponse
    {
        $authUser = auth()->user();
        
        // Authorization: Only super_admin can view other users' bidangs
        if (!$authUser->hasRole('super_admin') && $authUser->id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk melihat bidang user lain'
            ], 403);
        }

        $perPage = $request->get('per_page', 10);

        // Load UserBidang with bidang relationship (not just bidangs)
        $userBidangs = UserBidang::where('user_id', $user->id)
            ->with('bidang')
            ->whereNull('deleted_at')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $userBidangs->items(),
            'pagination' => [
                'current_page' => $userBidangs->currentPage(),
                'per_page' => $userBidangs->perPage(),
                'total' => $userBidangs->total(),
                'last_page' => $userBidangs->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/users/{userId}/bidangs
     * Assign bidang to user
     */
    public function store(Admin $user, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bidang_id' => 'required|exists:bidangs,id',
            'is_primary' => 'boolean',
        ]);

        // Check if already assigned
        $existing = UserBidang::where('user_id', $user->id)
            ->where('bidang_id', $validated['bidang_id'])
            ->withTrashed()
            ->first();

        if ($existing) {
            if ($existing->deleted_at) {
                $existing->restore();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Bidang sudah di-assign ke user ini',
                ], 409);
            }
        } else {
            $existing = UserBidang::create([
                'user_id' => $user->id,
                'bidang_id' => $validated['bidang_id'],
                'is_primary' => $validated['is_primary'] ?? false,
            ]);
        }

        // Set as primary if requested or if first assignment
        if (($validated['is_primary'] ?? false) || $user->bidangs()->count() === 1) {
            $existing->markAsPrimary();
        }

        return response()->json([
            'success' => true,
            'message' => 'Bidang berhasil di-assign',
            'data' => $existing->load('bidang'),
        ], 201);
    }

    /**
     * GET /api/users/{userId}/bidangs/{id}
     * Get specific bidang assignment
     */
    public function show(Admin $user, UserBidang $userBidang): JsonResponse
    {
        if ($userBidang->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $userBidang->load('bidang'),
        ]);
    }

    /**
     * PUT /api/users/{userId}/bidangs/{bidangId}
     * Update bidang assignment
     */
    public function update(Admin $user, int $bidangId, Request $request): JsonResponse
    {
        $bidang = UserBidang::where('user_id', $user->id)
            ->where('bidang_id', $bidangId)
            ->firstOrFail();

        $validated = $request->validate([
            'is_primary' => 'boolean',
        ]);

        if ($validated['is_primary'] ?? false) {
            $bidang->markAsPrimary();
        }

        return response()->json([
            'success' => true,
            'message' => 'Bidang berhasil diperbarui',
            'data' => $bidang->load('bidang'),
        ]);
    }

    /**
     * PATCH /api/users/{userId}/bidangs/{bidangId}/set-primary
     * Set bidang as primary
     */
    public function setPrimary(Admin $user, int $bidangId): JsonResponse
    {
        $bidang = UserBidang::where('user_id', $user->id)
            ->where('bidang_id', $bidangId)
            ->firstOrFail();

        $bidang->markAsPrimary();

        return response()->json([
            'success' => true,
            'message' => 'Bidang primary berhasil diubah',
            'data' => $bidang->load('bidang'),
        ]);
    }

    /**
     * DELETE /api/users/{userId}/bidangs/{bidangId}
     * Revoke bidang access from user
     */
    public function destroy(Admin $user, int $bidangId): JsonResponse
    {
        $bidang = UserBidang::where('user_id', $user->id)
            ->where('bidang_id', $bidangId)
            ->firstOrFail();

        // Don't delete if it's the last bidang
        if ($user->bidangs()->count() === 1) {
            return response()->json([
                'success' => false,
                'message' => 'User harus memiliki minimal 1 bidang',
            ], 422);
        }

        $bidang->delete();

        return response()->json([
            'success' => true,
            'message' => 'Akses bidang berhasil dicabut',
        ]);
    }
}
