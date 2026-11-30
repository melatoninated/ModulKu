<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Material;
use App\Models\MaterialBookmark;
use App\Models\MaterialProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Menampilkan ringkasan statistik halaman utama sesuai role pengguna.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $completedAttempts = QuizAttempt::where('status', 'completed');

            return response()->json([
                'message' => 'Ringkasan dashboard admin berhasil diambil.',
                'data' => [
                    'total_students' => User::where('role', 'siswa')->count(),
                    'total_categories' => Category::count(),
                    'total_subjects' => Subject::count(),
                    'total_materials' => Material::count(),
                    'total_quizzes' => Quiz::count(),
                    'total_attempts' => QuizAttempt::count(),
                    'completed_attempts' => (clone $completedAttempts)->count(),
                    'average_score' => round((float) ((clone $completedAttempts)->avg('score') ?? 0), 2),
                    'recent_attempts' => QuizAttempt::with(['user:id,name', 'quiz:id,title,passing_score'])
                        ->latest()
                        ->limit(5)
                        ->get(),
                ],
            ]);
        }

        $totalMaterials = Material::count();
        $completedMaterials = MaterialProgress::where('user_id', $user->id)
            ->where('is_completed', true)
            ->count();

        $completedAttempts = QuizAttempt::with('quiz:id,title,passing_score,duration')
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->latest()
            ->get();

        $passedCount = $completedAttempts->filter(fn (QuizAttempt $attempt): bool => (bool) $attempt->is_passed)->count();
        $averageScore = $completedAttempts->isNotEmpty()
            ? round((float) $completedAttempts->avg('score'), 2)
            : 0.0;

        return response()->json([
            'message' => 'Ringkasan dashboard siswa berhasil diambil.',
            'data' => [
                'total_materials' => $totalMaterials,
                'completed_materials' => $completedMaterials,
                'learning_progress_percentage' => $totalMaterials > 0
                    ? round(($completedMaterials / $totalMaterials) * 100, 2)
                    : 0.0,
                'bookmarks_count' => MaterialBookmark::where('user_id', $user->id)->count(),
                'total_quizzes' => Quiz::count(),
                'completed_attempts_count' => $completedAttempts->count(),
                'passed_attempts_count' => $passedCount,
                'average_score' => $averageScore,
                'recent_attempts' => $completedAttempts->take(5)->values(),
            ],
        ]);
    }
}
