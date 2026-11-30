<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    /**
     * Menampilkan daftar kuis dengan filter, pencarian, jumlah soal, dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = Quiz::query()
            ->with(['subject', 'creator:id,name'])
            ->withCount('questions')
            ->latest();

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $quizzes = $query->paginate($perPage);

        return response()->json([
            'message' => 'Daftar kuis berhasil diambil.',
            'data' => $quizzes->items(),
            'meta' => [
                'current_page' => $quizzes->currentPage(),
                'last_page' => $quizzes->lastPage(),
                'per_page' => $quizzes->perPage(),
                'total' => $quizzes->total(),
            ],
        ]);
    }

    /**
     * Membuat kuis baru (khusus admin).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'duration' => ['nullable', 'integer', 'min:1'],
            'passing_score' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $quiz = Quiz::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Kuis berhasil dibuat.',
            'data' => $quiz->load(['subject', 'creator:id,name'])->loadCount('questions'),
        ], 201);
    }

    /**
     * Menampilkan detail kuis.
     * Soal dan kunci jawaban hanya dikirimkan kepada admin agar siswa tidak dapat mengintip soal sebelum memulai kuis.
     */
    public function show(Request $request, Quiz $quiz): JsonResponse
    {
        $quiz->load(['subject', 'creator:id,name'])->loadCount('questions');

        if ($request->user()->isAdmin()) {
            $quiz->load([
                'questions' => fn ($q) => $q->orderBy('order'),
                'questions.options' => fn ($q) => $q->orderBy('order'),
            ]);
        } else {
            $userId = $request->user()->id;

            $activeAttempt = $quiz->attempts()
                ->where('user_id', $userId)
                ->where('status', 'in_progress')
                ->latest()
                ->first();

            if ($activeAttempt && $quiz->duration !== null && $activeAttempt->started_at !== null) {
                $deadline = $activeAttempt->started_at->copy()->addMinutes($quiz->duration);
                if (now()->greaterThan($deadline)) {
                    $activeAttempt = null;
                }
            }

            $latestCompletedAttempt = $quiz->attempts()
                ->with('quiz:id,title,passing_score,duration')
                ->where('user_id', $userId)
                ->where('status', 'completed')
                ->latest()
                ->first();

            $quiz->setAttribute('active_attempt', $activeAttempt);
            $quiz->setAttribute('latest_attempt', $latestCompletedAttempt);
        }

        return response()->json([
            'message' => 'Detail kuis berhasil diambil.',
            'data' => $quiz,
        ]);
    }

    /**
     * Mengubah informasi kuis (khusus admin).
     */
    public function update(Request $request, Quiz $quiz): JsonResponse
    {
        $validated = $request->validate([
            'subject_id' => ['sometimes', 'required', 'exists:subjects,id'],
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'duration' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'passing_score' => ['sometimes', 'integer', 'min:0', 'max:100'],
        ]);

        if ($quiz->attempts()->exists()) {
            $protectedFields = ['subject_id', 'duration', 'passing_score'];
            $changedProtectedFields = array_intersect(array_keys($validated), $protectedFields);

            if (! empty($changedProtectedFields)) {
                return response()->json([
                    'message' => 'Mata pelajaran, durasi, dan nilai kelulusan tidak dapat diubah karena kuis sudah memiliki riwayat pengerjaan.',
                ], 422);
            }
        }

        $quiz->update($validated);

        return response()->json([
            'message' => 'Kuis berhasil diperbarui.',
            'data' => $quiz->load(['subject', 'creator:id,name'])->loadCount('questions'),
        ]);
    }

    /**
     * Menghapus kuis (khusus admin).
     */
    public function destroy(Quiz $quiz): JsonResponse
    {
        if ($quiz->attempts()->exists()) {
            return response()->json([
                'message' => 'Kuis tidak dapat dihapus karena sudah memiliki riwayat pengerjaan siswa.',
            ], 422);
        }

        $quiz->delete();

        return response()->json([
            'message' => 'Kuis berhasil dihapus.',
        ]);
    }
}
