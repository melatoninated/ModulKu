<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialBookmark;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    /**
     * Menampilkan daftar materi yang di-bookmark oleh pengguna.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $materials = Material::query()
            ->whereHas('bookmarks', fn ($q) => $q->where('user_id', $userId))
            ->with(['category', 'subject', 'creator:id,name'])
            ->withExists([
                'progress as is_completed' => fn ($q) => $q
                    ->where('user_id', $userId)
                    ->where('is_completed', true),
                'bookmarks as is_bookmarked' => fn ($q) => $q
                    ->where('user_id', $userId),
            ])
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'message' => 'Daftar bookmark berhasil diambil.',
            'data' => $materials->items(),
            'meta' => [
                'current_page' => $materials->currentPage(),
                'last_page' => $materials->lastPage(),
                'per_page' => $materials->perPage(),
                'total' => $materials->total(),
            ],
        ]);
    }

    /**
     * Menambahkan materi ke bookmark pengguna.
     */
    public function store(Request $request, Material $material): JsonResponse
    {
        $bookmark = MaterialBookmark::firstOrCreate([
            'user_id' => $request->user()->id,
            'material_id' => $material->id,
        ]);

        return response()->json([
            'message' => 'Materi berhasil ditambahkan ke bookmark.',
            'data' => $bookmark,
        ], $bookmark->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Menghapus materi dari bookmark pengguna.
     */
    public function destroy(Request $request, Material $material): JsonResponse
    {
        MaterialBookmark::where('user_id', $request->user()->id)
            ->where('material_id', $material->id)
            ->delete();

        return response()->json([
            'message' => 'Materi berhasil dihapus dari bookmark.',
        ]);
    }
}
