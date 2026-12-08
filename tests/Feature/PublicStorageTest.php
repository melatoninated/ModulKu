<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicStorageTest extends TestCase
{
    public function test_public_file_is_served_without_symlink(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('materials/pdfs/materi.pdf', '%PDF-1.4 isi materi');

        $response = $this->get('/storage/materials/pdfs/materi.pdf');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame('%PDF-1.4 isi materi', $response->streamedContent());
    }

    public function test_missing_file_returns_not_found(): void
    {
        Storage::fake('public');

        $this->get('/storage/materials/pdfs/tidak-ada.pdf')->assertNotFound();
    }

    public function test_directory_and_hidden_files_are_not_served(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('materials/pdfs/materi.pdf', '%PDF-1.4');
        Storage::disk('public')->put('.gitignore', '*');

        $this->get('/storage/materials/pdfs')->assertNotFound();
        $this->get('/storage/.gitignore')->assertNotFound();
    }

    public function test_path_traversal_outside_public_disk_is_blocked(): void
    {
        Storage::fake('public');

        $this->get('/storage/..%2F..%2F..%2F..%2F.env')->assertNotFound();
        $this->get('/storage/materials%2F..%2F..%2Fprivate%2Frahasia.txt')->assertNotFound();
    }

    public function test_private_disk_is_no_longer_served_over_http(): void
    {
        $this->assertFalse(config('filesystems.disks.local.serve'));
    }
}
