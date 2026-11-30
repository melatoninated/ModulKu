<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialProgress;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaterialProgressController extends Controller
{
    /**
     * Menampilkan ringkasan progres belajar pengguna secara keseluruhan dan per mata pelajaran.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $completedMaterialIds = MaterialProgress::where('user_id', $userId)
            ->where('is_completed', true)
            ->pluck('material_id');

        $totalMaterials = Material::count();
        $completedCount = $completedMaterialIds->count();
        $overallPercentage = $totalMaterials > 0
            ? round(($completedCount / $totalMaterials) * 100, 2)
            : 0.0;

        $subjectProgress = Subject::query()
            ->withCount([
                'materials as total_materials',
                'materials as completed_materials' => fn ($q) => $q->whereIn('id', $completedMaterialIds),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Subject $subject): array {
                $total = (int) $subject->total_materials;
                $completed = (int) $subject->completed_materials;

                return [
                    'subject_id' => $subject->id,
                    'subject_name' => $subject->name,
                    'total_materials' => $total,
                    'completed_materials' => $completed,
                    'percentage' => $total > 0 ? round(($completed / $total) * 100, 2) : 0.0,
                ];
            });

        return response()->json([
            'message' => 'Progres belajar berhasil diambil.',
            'data' => [
                'total_materials' => $totalMaterials,
                'completed_materials' => $completedCount,
                'percentage' => $overallPercentage,
                'completed_material_ids' => $completedMaterialIds->values(),
                'subjects' => $subjectProgress,
            ],
        ]);
    }

    /**
     * Menandai materi sebagai selesai dipelajari.
     */
    public function complete(Request $request, Material $material): JsonResponse
    {
        $progress = MaterialProgress::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'material_id' => $material->id,
            ],
            [
                'is_completed' => true,
                'completed_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Materi berhasil ditandai selesai.',
            'data' => $progress,
        ]);
    }

    /**
     * Membatalkan tanda selesai pada materi.
     */
    public function incomplete(Request $request, Material $material): JsonResponse
    {
        MaterialProgress::where('user_id', $request->user()->id)
            ->where('material_id', $material->id)
            ->delete();

        return response()->json([
            'message' => 'Status selesai materi berhasil dibatalkan.',
        ]);
    }
}
