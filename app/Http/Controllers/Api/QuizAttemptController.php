<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttemptAnswer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QuizAttemptController extends Controller
{
    /**
     * Menghitung batas waktu (deadline) untuk sebuah attempt.
     */
    private function resolveDeadline(Quiz $quiz, QuizAttempt $attempt): ?Carbon
    {
        if ($quiz->duration === null || $attempt->started_at === null) {
            return null;
        }

        return $attempt->started_at->copy()->addMinutes($quiz->duration);
    }

    /**
     * Memfinalisasi pengerjaan kuis dan menghitung nilai secara otomatis.
     *
     * @param  Collection<int, Question>  $questions
     * @param  array<int, array{question_id: int, selected_option_id?: int|null}>  $submittedAnswers
     */
    private function finalizeAttempt(
        QuizAttempt $lockedAttempt,
        Quiz $quiz,
        Collection $questions,
        array $submittedAnswers,
        bool $timeExpired,
        ?Carbon $completedAt = null
    ): QuizAttempt {
        $existingAnswers = $lockedAttempt->answers()
            ->get()
            ->keyBy('question_id');

        $submittedByQuestion = collect($submittedAnswers)->keyBy('question_id');

        $correctAnswers = 0;
        $earnedPoints = 0;
        $totalPoints = $questions->sum('points');

        foreach ($questions as $question) {
            $existing = $existingAnswers->get($question->id);

            if ($timeExpired) {
                // Jawaban baru setelah waktu habis tidak diterima; gunakan jawaban yang sudah tersimpan sebelumnya.
                $selectedOptionId = $existing?->selected_option_id;
            } elseif ($submittedByQuestion->has($question->id)) {
                $selectedOptionId = $submittedByQuestion->get($question->id)['selected_option_id'] ?? null;
            } else {
                $selectedOptionId = $existing?->selected_option_id;
            }

            $selectedOption = $selectedOptionId
                ? $question->options->firstWhere('id', $selectedOptionId)
                : null;

            $isCorrect = $selectedOption ? (bool) $selectedOption->is_correct : false;
            $pointsEarned = $isCorrect ? $question->points : 0;

            if ($isCorrect) {
                $correctAnswers++;
            }

            $earnedPoints += $pointsEarned;

            $lockedAttempt->answers()->updateOrCreate(
                ['question_id' => $question->id],
                [
                    'selected_option_id' => $selectedOption?->id,
                    'answer_text' => $selectedOption?->option_text,
                    'is_correct' => $isCorrect,
                    'points_earned' => $pointsEarned,
                ]
            );
        }

        $totalQuestions = $questions->count();
        $score = $totalPoints > 0 ? ($earnedPoints / $totalPoints) * 100 : 0;

        $lockedAttempt->update([
            'score' => round($score, 2),
            'correct_answers' => $correctAnswers,
            'total_questions' => $totalQuestions,
            'completed_at' => $completedAt ?? now(),
            'status' => 'completed',
        ]);

        return $lockedAttempt->fresh();
    }

    /**
     * Menampilkan riwayat pengerjaan kuis dengan filter dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $user = $request->user();

        $relations = ['quiz:id,title,passing_score,duration'];
        if ($user->isAdmin()) {
            $relations[] = 'user:id,name,email';
        }

        $query = QuizAttempt::query()
            ->with($relations)
            ->latest();

        if ($user->isSiswa()) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('quiz_id')) {
            $query->where('quiz_id', $request->integer('quiz_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $attempts = $query->paginate($perPage);

        return response()->json([
            'message' => 'Riwayat pengerjaan kuis berhasil diambil.',
            'data' => $attempts->items(),
            'meta' => [
                'current_page' => $attempts->currentPage(),
                'last_page' => $attempts->lastPage(),
                'per_page' => $attempts->perPage(),
                'total' => $attempts->total(),
            ],
        ]);
    }

    /**
     * Memulai pengerjaan kuis (khusus siswa).
     * Jika ada pengerjaan aktif yang belum kedaluwarsa, siswa melanjutkannya;
     * jika sudah melewati batas waktu, attempt lama ditutup otomatis dan attempt baru dibuat.
     */
    public function start(Request $request, Quiz $quiz): JsonResponse
    {
        $questions = $quiz->questions()
            ->with(['options' => fn ($q) => $q->orderBy('order')])
            ->orderBy('order')
            ->get()
            ->keyBy('id');

        if ($questions->isEmpty()) {
            return response()->json([
                'message' => 'Kuis belum memiliki pertanyaan.',
            ], 422);
        }

        $attemptData = DB::transaction(function () use ($request, $quiz, $questions): array {
            $activeAttempt = QuizAttempt::where('user_id', $request->user()->id)
                ->where('quiz_id', $quiz->id)
                ->where('status', 'in_progress')
                ->latest()
                ->lockForUpdate()
                ->first();

            if ($activeAttempt) {
                $deadline = $this->resolveDeadline($quiz, $activeAttempt);

                if ($deadline !== null && now()->greaterThan($deadline)) {
                    $this->finalizeAttempt($activeAttempt, $quiz, $questions, [], true, $deadline);
                    $activeAttempt = null;
                }
            }

            if ($activeAttempt) {
                return [
                    'attempt' => $activeAttempt,
                    'message' => 'Anda melanjutkan pengerjaan kuis yang masih aktif.',
                    'status_code' => 200,
                ];
            }

            $attempt = QuizAttempt::create([
                'user_id' => $request->user()->id,
                'quiz_id' => $quiz->id,
                'score' => 0,
                'correct_answers' => 0,
                'total_questions' => $questions->count(),
                'started_at' => now(),
                'status' => 'in_progress',
            ]);

            return [
                'attempt' => $attempt,
                'message' => 'Kuis berhasil dimulai.',
                'status_code' => 201,
            ];
        });

        /** @var QuizAttempt $attempt */
        $attempt = $attemptData['attempt'];
        $deadline = $this->resolveDeadline($quiz, $attempt);
        $remainingSeconds = $deadline !== null
            ? max(0, (int) now()->diffInSeconds($deadline, false))
            : null;

        $savedAnswers = $attempt->answers()
            ->get(['question_id', 'selected_option_id'])
            ->map(fn (AttemptAnswer $answer): array => [
                'question_id' => $answer->question_id,
                'selected_option_id' => $answer->selected_option_id,
            ])
            ->values();

        // Jangan kirim kunci jawaban kepada siswa.
        $orderedQuestions = $questions->values();
        foreach ($orderedQuestions as $question) {
            foreach ($question->options as $option) {
                $option->makeHidden('is_correct');
            }
        }

        return response()->json([
            'message' => $attemptData['message'],
            'data' => [
                'attempt' => $attempt,
                'expires_at' => $deadline?->toIso8601String(),
                'remaining_seconds' => $remainingSeconds,
                'saved_answers' => $savedAnswers,
                'quiz' => [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'duration' => $quiz->duration,
                    'passing_score' => $quiz->passing_score,
                    'questions' => $orderedQuestions,
                ],
            ],
        ], $attemptData['status_code']);
    }

    /**
     * Menyimpan jawaban sementara (autosave) selama kuis masih berlangsung.
     */
    public function saveAnswer(Request $request, QuizAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke pengerjaan ini.',
            ], 403);
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'message' => 'Kuis ini sudah dikumpulkan sebelumnya.',
            ], 422);
        }

        $quiz = Quiz::findOrFail($attempt->quiz_id);
        $deadline = $this->resolveDeadline($quiz, $attempt);

        if ($deadline !== null && now()->greaterThan($deadline)) {
            return response()->json([
                'message' => 'Waktu pengerjaan telah habis.',
            ], 422);
        }

        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'selected_option_id' => ['nullable', 'integer', 'exists:question_options,id'],
        ]);

        $question = Question::where('quiz_id', $attempt->quiz_id)
            ->with('options')
            ->find($validated['question_id']);

        if (! $question) {
            return response()->json([
                'message' => 'Pertanyaan tidak termasuk dalam kuis ini.',
            ], 422);
        }

        $selectedOptionId = $validated['selected_option_id'] ?? null;
        $selectedOption = null;

        if ($selectedOptionId !== null) {
            $selectedOption = $question->options->firstWhere('id', $selectedOptionId);

            if (! $selectedOption) {
                return response()->json([
                    'message' => 'Pilihan jawaban tidak sesuai dengan pertanyaan.',
                ], 422);
            }
        }

        $attempt->answers()->updateOrCreate(
            ['question_id' => $question->id],
            [
                'selected_option_id' => $selectedOption?->id,
                'answer_text' => $selectedOption?->option_text,
                'is_correct' => $selectedOption ? (bool) $selectedOption->is_correct : false,
                'points_earned' => ($selectedOption && $selectedOption->is_correct) ? $question->points : 0,
            ]
        );

        return response()->json([
            'message' => 'Jawaban sementara berhasil disimpan.',
            'data' => [
                'question_id' => $question->id,
                'selected_option_id' => $selectedOption?->id,
            ],
        ]);
    }

    /**
     * Mengumpulkan jawaban dan menghitung nilai secara otomatis.
     */
    public function submit(Request $request, QuizAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke pengerjaan ini.',
            ], 403);
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'message' => 'Kuis ini sudah dikumpulkan sebelumnya.',
            ], 422);
        }

        $validated = $request->validate([
            'answers' => ['sometimes', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'distinct', 'exists:questions,id'],
            'answers.*.selected_option_id' => ['nullable', 'integer', 'exists:question_options,id'],
        ]);

        $submittedAnswers = $validated['answers'] ?? [];

        $questions = Question::where('quiz_id', $attempt->quiz_id)
            ->with('options')
            ->orderBy('order')
            ->get()
            ->keyBy('id');

        foreach ($submittedAnswers as $answer) {
            $question = $questions->get($answer['question_id']);

            if (! $question) {
                return response()->json([
                    'message' => 'Pertanyaan tidak termasuk dalam kuis ini.',
                ], 422);
            }

            $selectedOptionId = $answer['selected_option_id'] ?? null;

            if ($selectedOptionId !== null && ! $question->options->contains('id', $selectedOptionId)) {
                return response()->json([
                    'message' => 'Pilihan jawaban tidak sesuai dengan pertanyaan.',
                ], 422);
            }
        }

        $result = DB::transaction(function () use ($submittedAnswers, $attempt, $questions, $request): array {
            $lockedAttempt = QuizAttempt::whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAttempt->user_id !== $request->user()->id) {
                return ['error' => 'unauthorized'];
            }

            if ($lockedAttempt->status !== 'in_progress') {
                return ['error' => 'already_submitted'];
            }

            $quiz = Quiz::findOrFail($lockedAttempt->quiz_id);
            $deadline = $this->resolveDeadline($quiz, $lockedAttempt);
            $timeExpired = $deadline !== null && now()->greaterThan($deadline);

            $finalized = $this->finalizeAttempt(
                $lockedAttempt,
                $quiz,
                $questions,
                $submittedAnswers,
                $timeExpired
            );

            return [
                'attempt' => $finalized->load([
                    'quiz:id,title,passing_score,duration',
                    'answers.selectedOption:id,option_text',
                ]),
                'time_expired' => $timeExpired,
            ];
        });

        if (isset($result['error'])) {
            if ($result['error'] === 'unauthorized') {
                return response()->json([
                    'message' => 'Anda tidak memiliki akses ke pengerjaan ini.',
                ], 403);
            }

            return response()->json([
                'message' => 'Kuis ini sudah dikumpulkan sebelumnya.',
            ], 422);
        }

        // Sembunyikan kunci penilaian per soal dari siswa.
        foreach ($result['attempt']->answers as $answer) {
            $answer->makeHidden(['is_correct', 'points_earned']);
        }

        if ($result['time_expired']) {
            return response()->json([
                'message' => 'Waktu pengerjaan telah habis. Kuis ditutup berdasarkan jawaban yang tersimpan sebelumnya.',
                'data' => $result['attempt'],
            ]);
        }

        return response()->json([
            'message' => 'Kuis berhasil dikumpulkan.',
            'data' => $result['attempt'],
        ]);
    }

    /**
     * Melihat detail satu pengerjaan.
     */
    public function show(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $user = $request->user();

        if ($user->isSiswa() && $attempt->user_id !== $user->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke riwayat ini.',
            ], 403);
        }

        $relations = [
            'quiz:id,title,passing_score,duration',
            'answers.question:id,question_text,points',
            'answers.selectedOption:id,option_text',
        ];

        if ($user->isAdmin()) {
            $relations[] = 'user:id,name,email';
        }

        $attempt->load($relations);

        if ($user->isSiswa()) {
            foreach ($attempt->answers as $answer) {
                $answer->makeHidden(['is_correct', 'points_earned']);
            }
        }

        return response()->json([
            'message' => 'Detail pengerjaan kuis berhasil diambil.',
            'data' => $attempt,
        ]);
    }
}
