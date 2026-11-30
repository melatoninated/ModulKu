<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    /**
     * Menampilkan daftar pengguna (khusus admin) dengan pagination & filter.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = User::query()
            ->withCount([
                'quizAttempts',
                'materialProgress as completed_materials_count' => fn ($q) => $q->where('is_completed', true),
            ])
            ->latest();

        if ($request->filled('role')) {
            $query->where('role', $request->string('role')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate($perPage);

        return response()->json([
            'message' => 'Daftar pengguna berhasil diambil.',
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    /**
     * Menampilkan detail satu pengguna (khusus admin).
     */
    public function show(User $user): JsonResponse
    {
        $user->loadCount([
            'quizAttempts',
            'materialProgress as completed_materials_count' => fn ($q) => $q->where('is_completed', true),
            'materialBookmarks as bookmarks_count',
        ]);

        return response()->json([
            'message' => 'Detail pengguna berhasil diambil.',
            'data' => $user,
        ]);
    }

    /**
     * Menghapus pengguna (khusus admin).
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ], 422);
        }

        $avatar = $user->avatar;

        $user->tokens()->delete();
        $user->delete();

        if ($avatar) {
            Storage::disk('public')->delete($avatar);
        }

        return response()->json([
            'message' => 'Pengguna berhasil dihapus.',
        ]);
    }
}
