<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuestionController extends Controller
{
    /**
     * Memeriksa apakah kuis sudah pernah dikerjakan siswa.
     */
    private function hasAttempts(Quiz $quiz): bool
    {
        return $quiz->attempts()->exists();
    }

    /**
     * Memvalidasi kesesuaian jumlah pilihan jawaban berdasarkan tipe pertanyaan.
     *
     * @param  array<int, array{option_text: string, is_correct: bool}>  $options
     */
    private function validateOptionsForType(string $questionType, array $options): ?string
    {
        if ($questionType === 'true_false' && count($options) !== 2) {
            return 'Pertanyaan tipe benar/salah harus memiliki tepat 2 pilihan jawaban.';
        }

        $correctCount = collect($options)
            ->where('is_correct', true)
            ->count();

        if ($correctCount !== 1) {
            return 'Setiap pertanyaan harus memiliki tepat satu jawaban benar.';
        }

        return null;
    }

    /**
     * Menambahkan pertanyaan baru (khusus admin).
     */
    public function store(Request $request, Quiz $quiz): JsonResponse
    {
        if ($this->hasAttempts($quiz)) {
            return response()->json([
                'message' => 'Pertanyaan tidak dapat ditambahkan karena kuis sudah memiliki riwayat pengerjaan.',
            ], 422);
        }

        $validated = $request->validate([
            'question_text' => ['required', 'string'],
            'question_type' => ['required', 'in:multiple_choice,true_false'],
            'points' => ['nullable', 'integer', 'min:1'],
            'order' => ['nullable', 'integer', 'min:1'],
            'options' => ['required', 'array', 'min:2'],
            'options.*.option_text' => ['required', 'string', 'max:255'],
            'options.*.is_correct' => ['required', 'boolean'],
        ]);

        $optionError = $this->validateOptionsForType($validated['question_type'], $validated['options']);

        if ($optionError !== null) {
            return response()->json(['message' => $optionError], 422);
        }

        $question = DB::transaction(function () use ($validated, $quiz): Question {
            $nextOrder = $validated['order'] ?? (($quiz->questions()->max('order') ?? 0) + 1);

            $question = $quiz->questions()->create([
                'question_text' => $validated['question_text'],
                'question_type' => $validated['question_type'],
                'points' => $validated['points'] ?? 1,
                'order' => $nextOrder,
            ]);

            foreach ($validated['options'] as $index => $option) {
                $question->options()->create([
                    'option_text' => $option['option_text'],
                    'is_correct' => $option['is_correct'],
                    'order' => $index + 1,
                ]);
            }

            return $question;
        });

        return response()->json([
            'message' => 'Pertanyaan berhasil ditambahkan.',
            'data' => $question->load('options'),
        ], 201);
    }

    /**
     * Mengubah pertanyaan (khusus admin).
     */
    public function update(Request $request, Question $question): JsonResponse
    {
        if ($this->hasAttempts($question->quiz)) {
            return response()->json([
                'message' => 'Pertanyaan tidak dapat diubah karena kuis sudah memiliki riwayat pengerjaan.',
            ], 422);
        }

        $validated = $request->validate([
            'question_text' => ['sometimes', 'required', 'string'],
            'question_type' => ['sometimes', 'required', 'in:multiple_choice,true_false'],
            'points' => ['sometimes', 'integer', 'min:1'],
            'order' => ['sometimes', 'integer', 'min:1'],
            'options' => ['sometimes', 'required', 'array', 'min:2'],
            'options.*.option_text' => ['required', 'string', 'max:255'],
            'options.*.is_correct' => ['required', 'boolean'],
        ]);

        $targetType = $validated['question_type'] ?? $question->question_type;

        if (isset($validated['options'])) {
            $optionError = $this->validateOptionsForType($targetType, $validated['options']);

            if ($optionError !== null) {
                return response()->json(['message' => $optionError], 422);
            }
        } elseif ($targetType === 'true_false' && $question->options()->count() !== 2) {
            return response()->json([
                'message' => 'Pertanyaan tipe benar/salah harus memiliki tepat 2 pilihan jawaban.',
            ], 422);
        }

        DB::transaction(function () use ($validated, $question): void {
            $options = $validated['options'] ?? null;
            unset($validated['options']);

            $question->update($validated);

            if ($options !== null) {
                $question->options()->delete();

                foreach ($options as $index => $option) {
                    $question->options()->create([
                        'option_text' => $option['option_text'],
                        'is_correct' => $option['is_correct'],
                        'order' => $index + 1,
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'Pertanyaan berhasil diperbarui.',
            'data' => $question->fresh()->load('options'),
        ]);
    }

    /**
     * Menghapus pertanyaan (khusus admin).
     */
    public function destroy(Question $question): JsonResponse
    {
        if ($this->hasAttempts($question->quiz)) {
            return response()->json([
                'message' => 'Pertanyaan tidak dapat dihapus karena kuis sudah memiliki riwayat pengerjaan.',
            ], 422);
        }

        $question->delete();

        return response()->json([
            'message' => 'Pertanyaan berhasil dihapus.',
        ]);
    }
}
