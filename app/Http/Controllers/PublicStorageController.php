<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicStorageController extends Controller
{
    /**
     * Menyajikan file dari disk "public" (PDF, video, avatar) tanpa bergantung
     * pada symlink public/storage, yang tidak tersedia di semua hosting (mis. Wasmer).
     */
    public function __invoke(string $path): BinaryFileResponse
    {
        $disk = Storage::disk('public');

        $isHiddenFile = collect(explode('/', $path))
            ->contains(fn (string $segment): bool => str_starts_with($segment, '.'));

        abort_if($isHiddenFile, 404);

        try {
            abort_unless($disk->fileExists($path), 404);
        } catch (PathTraversalDetected) {
            abort(404);
        }

        return response()->file($disk->path($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
