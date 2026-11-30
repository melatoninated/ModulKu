<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MaterialController extends Controller
{
    /**
     * Mengambil relasi materi untuk response API.
     *
     * @return list<string>
     */
    private function materialRelations(): array
    {
        return [
            'category',
            'subject',
            'creator:id,name',
        ];
    }

    /**
     * Menampilkan daftar materi dengan filter, pencarian, status belajar, dan pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = Material::query()
            ->with($this->materialRelations())
            ->withExists([
                'progress as is_completed' => fn ($q) => $q
                    ->where('user_id', $userId)
                    ->where('is_completed', true),
                'bookmarks as is_bookmarked' => fn ($q) => $q
                    ->where('user_id', $userId),
            ])
            ->latest();

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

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

        if ($request->boolean('bookmarked')) {
            $query->whereHas('bookmarks', fn ($q) => $q->where('user_id', $userId));
        }

        if ($request->has('completed')) {
            if ($request->boolean('completed')) {
                $query->whereHas('progress', fn ($q) => $q
                    ->where('user_id', $userId)
                    ->where('is_completed', true));
            } else {
                $query->whereDoesntHave('progress', fn ($q) => $q
                    ->where('user_id', $userId)
                    ->where('is_completed', true));
            }
        }

        $materials = $query->paginate($perPage);

        return response()->json([
            'message' => 'Daftar materi berhasil diambil.',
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
     * Menambahkan materi baru (khusus admin).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'content' => ['nullable', 'string', 'required_without_all:pdf_file,video_file'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'video_file' => ['nullable', 'file', 'mimes:mp4,mov,avi,webm', 'max:102400'],
        ]);

        $storedFiles = [];

        try {
            if ($request->hasFile('pdf_file')) {
                $pdfPath = $request->file('pdf_file')->store('materials/pdfs', 'public');

                if (! $pdfPath) {
                    throw new RuntimeException('Gagal menyimpan file PDF.');
                }

                $storedFiles[] = $pdfPath;
            } else {
                $pdfPath = null;
            }

            if ($request->hasFile('video_file')) {
                $videoPath = $request->file('video_file')->store('materials/videos', 'public');

                if (! $videoPath) {
                    throw new RuntimeException('Gagal menyimpan file video.');
                }

                $storedFiles[] = $videoPath;
            } else {
                $videoPath = null;
            }

            $material = DB::transaction(function () use ($validated, $request, $pdfPath, $videoPath): Material {
                return Material::create([
                    'category_id' => $validated['category_id'],
                    'subject_id' => $validated['subject_id'],
                    'created_by' => $request->user()->id,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'content' => $validated['content'] ?? null,
                    'pdf_url' => $pdfPath,
                    'video_url' => $videoPath,
                ]);
            });
        } catch (Throwable $exception) {
            if (! empty($storedFiles)) {
                Storage::disk('public')->delete($storedFiles);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Materi berhasil ditambahkan.',
            'data' => $material->load($this->materialRelations()),
        ], 201);
    }

    /**
     * Menampilkan detail materi beserta status selesai dan bookmark pengguna.
     */
    public function show(Request $request, Material $material): JsonResponse
    {
        $userId = $request->user()->id;

        $material->load($this->materialRelations());
        $material->setAttribute(
            'is_completed',
            $material->progress()
                ->where('user_id', $userId)
                ->where('is_completed', true)
                ->exists()
        );
        $material->setAttribute(
            'is_bookmarked',
            $material->bookmarks()
                ->where('user_id', $userId)
                ->exists()
        );

        return response()->json([
            'message' => 'Detail materi berhasil diambil.',
            'data' => $material,
        ]);
    }

    /**
     * Memperbarui materi (khusus admin).
     */
    public function update(Request $request, Material $material): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'exists:categories,id'],
            'subject_id' => ['sometimes', 'required', 'exists:subjects,id'],
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'content' => ['sometimes', 'nullable', 'string'],
            'pdf_file' => ['sometimes', 'nullable', 'file', 'mimes:pdf', 'max:20480'],
            'video_file' => ['sometimes', 'nullable', 'file', 'mimes:mp4,mov,avi,webm', 'max:102400'],
            'remove_pdf' => ['sometimes', 'boolean'],
            'remove_video' => ['sometimes', 'boolean'],
        ]);

        $removePdf = $request->boolean('remove_pdf') && ! $request->hasFile('pdf_file');
        $removeVideo = $request->boolean('remove_video') && ! $request->hasFile('video_file');

        $hasContent = array_key_exists('content', $validated)
            ? filled($validated['content'])
            : filled($material->content);

        $hasPdf = $request->hasFile('pdf_file')
            || (! $removePdf && filled($material->pdf_url));

        $hasVideo = $request->hasFile('video_file')
            || (! $removeVideo && filled($material->video_url));

        if (! $hasContent && ! $hasPdf && ! $hasVideo) {
            return response()->json([
                'message' => 'Materi harus memiliki setidaknya satu sumber berupa teks, PDF, atau video.',
            ], 422);
        }

        $storedFiles = [];
        $oldFiles = [];

        try {
            if ($request->hasFile('pdf_file')) {
                $newPdfPath = $request->file('pdf_file')->store('materials/pdfs', 'public');

                if (! $newPdfPath) {
                    throw new RuntimeException('Gagal menyimpan file PDF.');
                }

                $storedFiles[] = $newPdfPath;
                $oldFiles[] = $material->pdf_url;
                $validated['pdf_url'] = $newPdfPath;
            } elseif ($removePdf) {
                $oldFiles[] = $material->pdf_url;
                $validated['pdf_url'] = null;
            }

            if ($request->hasFile('video_file')) {
                $newVideoPath = $request->file('video_file')->store('materials/videos', 'public');

                if (! $newVideoPath) {
                    throw new RuntimeException('Gagal menyimpan file video.');
                }

                $storedFiles[] = $newVideoPath;
                $oldFiles[] = $material->video_url;
                $validated['video_url'] = $newVideoPath;
            } elseif ($removeVideo) {
                $oldFiles[] = $material->video_url;
                $validated['video_url'] = null;
            }

            unset(
                $validated['pdf_file'],
                $validated['video_file'],
                $validated['remove_pdf'],
                $validated['remove_video']
            );

            DB::transaction(function () use ($material, $validated): void {
                $material->update($validated);
            });
        } catch (Throwable $exception) {
            if (! empty($storedFiles)) {
                Storage::disk('public')->delete($storedFiles);
            }

            throw $exception;
        }

        $oldFiles = array_filter($oldFiles);

        if (! empty($oldFiles)) {
            Storage::disk('public')->delete($oldFiles);
        }

        return response()->json([
            'message' => 'Materi berhasil diperbarui.',
            'data' => $material->fresh()->load($this->materialRelations()),
        ]);
    }

    /**
     * Menghapus materi (khusus admin).
     */
    public function destroy(Material $material): JsonResponse
    {
        $files = array_filter([
            $material->pdf_url,
            $material->video_url,
        ]);

        DB::transaction(function () use ($material): void {
            $material->delete();
        });

        if (! empty($files)) {
            Storage::disk('public')->delete($files);
        }

        return response()->json([
            'message' => 'Materi berhasil dihapus.',
        ]);
    }
}
