<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    /**
     * Menampilkan daftar mata pelajaran dengan dukungan pencarian dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Subject::query()
            ->withCount(['materials', 'quizzes'])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->boolean('all')) {
            $subjects = $query->get();

            return response()->json([
                'message' => 'Daftar mata pelajaran berhasil diambil.',
                'data' => $subjects,
            ]);
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $subjects = $query->paginate($perPage);

        return response()->json([
            'message' => 'Daftar mata pelajaran berhasil diambil.',
            'data' => $subjects->items(),
            'meta' => [
                'current_page' => $subjects->currentPage(),
                'last_page' => $subjects->lastPage(),
                'per_page' => $subjects->perPage(),
                'total' => $subjects->total(),
            ],
        ]);
    }

    /**
     * Menambahkan mata pelajaran (khusus admin).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:subjects,name'],
        ]);

        $subject = Subject::create($validated);

        return response()->json([
            'message' => 'Mata pelajaran berhasil ditambahkan.',
            'data' => $subject,
        ], 201);
    }

    /**
     * Menampilkan detail mata pelajaran.
     */
    public function show(Subject $subject): JsonResponse
    {
        $subject->loadCount(['materials', 'quizzes']);

        return response()->json([
            'message' => 'Detail mata pelajaran berhasil diambil.',
            'data' => $subject,
        ]);
    }

    /**
     * Mengubah mata pelajaran (khusus admin).
     */
    public function update(Request $request, Subject $subject): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('subjects', 'name')->ignore($subject->id),
            ],
        ]);

        $subject->update($validated);

        return response()->json([
            'message' => 'Mata pelajaran berhasil diperbarui.',
            'data' => $subject,
        ]);
    }

    /**
     * Menghapus mata pelajaran (khusus admin).
     */
    public function destroy(Subject $subject): JsonResponse
    {
        if ($subject->materials()->exists() || $subject->quizzes()->exists()) {
            return response()->json([
                'message' => 'Mata pelajaran tidak dapat dihapus karena masih digunakan oleh materi atau kuis.',
            ], 422);
        }

        $subject->delete();

        return response()->json([
            'message' => 'Mata pelajaran berhasil dihapus.',
        ]);
    }
}
