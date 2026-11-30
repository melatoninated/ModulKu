<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_true_false_validation_and_auto_order(): void
    {
        $admin = User::factory()->admin()->create();
        $subject = Subject::create(['name' => 'Matematika']);

        $quiz = Quiz::create([
            'subject_id' => $subject->id,
            'created_by' => $admin->id,
            'title' => 'Kuis Logika',
            'duration' => 10,
            'passing_score' => 70,
        ]);

        // Tipe true_false dengan 3 opsi harus ditolak
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/quizzes/{$quiz->id}/questions", [
                'question_text' => '2 + 2 = 4',
                'question_type' => 'true_false',
                'options' => [
                    ['option_text' => 'Benar', 'is_correct' => true],
                    ['option_text' => 'Salah', 'is_correct' => false],
                    ['option_text' => 'Ragu', 'is_correct' => false],
                ],
            ])
            ->assertStatus(422);

        // Pertanyaan pertama -> order otomatis 1
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/quizzes/{$quiz->id}/questions", [
                'question_text' => '2 + 2 = 4',
                'question_type' => 'true_false',
                'points' => 50,
                'options' => [
                    ['option_text' => 'Benar', 'is_correct' => true],
                    ['option_text' => 'Salah', 'is_correct' => false],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.order', 1);

        // Pertanyaan kedua tanpa order -> order otomatis 2
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/quizzes/{$quiz->id}/questions", [
                'question_text' => '3 + 3 = ?',
                'question_type' => 'multiple_choice',
                'points' => 50,
                'options' => [
                    ['option_text' => '5', 'is_correct' => false],
                    ['option_text' => '6', 'is_correct' => true],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.order', 2);
    }

    public function test_siswa_cannot_peek_questions_before_starting_and_can_autosave_and_submit(): void
    {
        $admin = User::factory()->admin()->create();
        $siswa = User::factory()->siswa()->create();
        $subject = Subject::create(['name' => 'IPA']);

        $quiz = Quiz::create([
            'subject_id' => $subject->id,
            'created_by' => $admin->id,
            'title' => 'Kuis IPA Dasar',
            'duration' => 15,
            'passing_score' => 70,
        ]);

        $q1 = $quiz->questions()->create([
            'question_text' => 'Air mendidih pada 100 derajat Celcius?',
            'question_type' => 'true_false',
            'points' => 50,
            'order' => 1,
        ]);
        $q1Correct = $q1->options()->create(['option_text' => 'Benar', 'is_correct' => true, 'order' => 1]);
        $q1->options()->create(['option_text' => 'Salah', 'is_correct' => false, 'order' => 2]);

        $q2 = $quiz->questions()->create([
            'question_text' => 'Simbol kimia oksigen?',
            'question_type' => 'multiple_choice',
            'points' => 50,
            'order' => 2,
        ]);
        $q2Wrong = $q2->options()->create(['option_text' => 'H2O', 'is_correct' => false, 'order' => 1]);
        $q2Correct = $q2->options()->create(['option_text' => 'O2', 'is_correct' => true, 'order' => 2]);

        // Admin melihat soal pada GET /quizzes/{quiz}, siswa TIDAK melihat soal sebelum start
        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/quizzes/{$quiz->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.questions');

        $siswaShow = $this->actingAs($siswa, 'sanctum')
            ->getJson("/api/quizzes/{$quiz->id}")
            ->assertOk()
            ->assertJsonPath('data.questions_count', 2);

        $this->assertArrayNotHasKey('questions', $siswaShow->json('data'));

        // Mulai kuis
        $startResponse = $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/quizzes/{$quiz->id}/attempts")
            ->assertCreated()
            ->assertJsonStructure([
                'message',
                'data' => [
                    'attempt',
                    'expires_at',
                    'remaining_seconds',
                    'saved_answers',
                    'quiz' => ['id', 'title', 'duration', 'passing_score', 'questions'],
                ],
            ]);

        $attemptId = $startResponse->json('data.attempt.id');
        $this->assertArrayNotHasKey('is_correct', $startResponse->json('data.quiz.questions.0.options.0'));

        // Autosave jawaban soal 1
        $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/attempts/{$attemptId}/answers", [
                'question_id' => $q1->id,
                'selected_option_id' => $q1Correct->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.question_id', $q1->id)
            ->assertJsonPath('data.selected_option_id', $q1Correct->id);

        // Melanjutkan attempt mengembalikan saved_answers
        $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/quizzes/{$quiz->id}/attempts")
            ->assertOk()
            ->assertJsonCount(1, 'data.saved_answers');

        // Submit hanya mengirim soal 2 (soal 1 diambil dari autosave)
        $submitResponse = $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/attempts/{$attemptId}/submit", [
                'answers' => [
                    ['question_id' => $q2->id, 'selected_option_id' => $q2Correct->id],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.score', '100.00')
            ->assertJsonPath('data.correct_answers', 2)
            ->assertJsonPath('data.is_passed', true)
            ->assertJsonPath('data.quiz.passing_score', 70);

        // Kunci jawaban & points_earned disembunyikan dari siswa
        $this->assertArrayNotHasKey('is_correct', $submitResponse->json('data.answers.0'));
        $this->assertArrayNotHasKey('points_earned', $submitResponse->json('data.answers.0'));

        // Tidak boleh double submit
        $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/attempts/{$attemptId}/submit", ['answers' => []])
            ->assertStatus(422);

        // Verifikasi nilai tidak lulus jika salah semua
        $secondAttemptId = $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/quizzes/{$quiz->id}/attempts")
            ->assertCreated()
            ->json('data.attempt.id');

        $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/attempts/{$secondAttemptId}/submit", [
                'answers' => [
                    ['question_id' => $q2->id, 'selected_option_id' => $q2Wrong->id],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.score', '0.00')
            ->assertJsonPath('data.is_passed', false);
    }

    public function test_expired_in_progress_attempt_is_auto_closed_when_starting_again(): void
    {
        $admin = User::factory()->admin()->create();
        $siswa = User::factory()->siswa()->create();
        $subject = Subject::create(['name' => 'Sejarah']);

        $quiz = Quiz::create([
            'subject_id' => $subject->id,
            'created_by' => $admin->id,
            'title' => 'Kuis Cepat',
            'duration' => 5,
            'passing_score' => 70,
        ]);

        $question = $quiz->questions()->create([
            'question_text' => 'Indonesia merdeka tahun 1945?',
            'question_type' => 'true_false',
            'points' => 100,
            'order' => 1,
        ]);
        $question->options()->create(['option_text' => 'Benar', 'is_correct' => true, 'order' => 1]);
        $question->options()->create(['option_text' => 'Salah', 'is_correct' => false, 'order' => 2]);

        $expiredAttempt = QuizAttempt::create([
            'user_id' => $siswa->id,
            'quiz_id' => $quiz->id,
            'score' => 0,
            'correct_answers' => 0,
            'total_questions' => 1,
            'started_at' => now()->subMinutes(10),
            'status' => 'in_progress',
        ]);

        $newStartResponse = $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/quizzes/{$quiz->id}/attempts")
            ->assertCreated();

        $this->assertNotEquals($expiredAttempt->id, $newStartResponse->json('data.attempt.id'));
        $this->assertEquals('completed', $expiredAttempt->fresh()->status);
    }
}
