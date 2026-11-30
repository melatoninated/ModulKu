<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Material;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LearningContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_middleware_blocks_siswa_from_admin_mutations(): void
    {
        $siswa = User::factory()->siswa()->create();

        $this->actingAs($siswa, 'sanctum')
            ->postJson('/api/categories', ['name' => 'Kategori Baru'])
            ->assertForbidden();

        $this->actingAs($siswa, 'sanctum')
            ->postJson('/api/subjects', ['name' => 'Fisika'])
            ->assertForbidden();
    }

    public function test_category_unique_validation_and_pagination(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/categories', ['name' => 'Modul Inti'])
            ->assertCreated();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/categories', ['name' => 'Modul Inti'])
            ->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/categories?search=Inti&per_page=5')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_material_crud_file_removal_filtering_progress_bookmarks_and_dashboard(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $siswa = User::factory()->siswa()->create();

        $category = Category::create(['name' => 'Modul Dasar']);
        $subjectMath = Subject::create(['name' => 'Matematika']);
        $subjectIndo = Subject::create(['name' => 'Bahasa Indonesia']);

        // Admin membuat materi dengan teks + PDF
        $createResponse = $this->actingAs($admin, 'sanctum')->post('/api/materials', [
            'category_id' => $category->id,
            'subject_id' => $subjectMath->id,
            'title' => 'Aljabar Dasar',
            'content' => 'Ringkasan aljabar linear.',
            'pdf_file' => UploadedFile::fake()->create('aljabar.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $createResponse->assertCreated();
        $materialId = $createResponse->json('data.id');
        $pdfPath = $createResponse->json('data.pdf_url');
        Storage::disk('public')->assertExists($pdfPath);

        // Admin menghapus PDF namun teks masih ada -> berhasil
        $this->actingAs($admin, 'sanctum')->putJson("/api/materials/{$materialId}", [
            'remove_pdf' => true,
        ])->assertOk()
            ->assertJsonPath('data.pdf_url', null);

        Storage::disk('public')->assertMissing($pdfPath);

        // Jika teks juga dikosongkan tanpa file -> ditolak (422)
        $this->actingAs($admin, 'sanctum')->putJson("/api/materials/{$materialId}", [
            'content' => null,
        ])->assertStatus(422);

        // Materi kedua di mata pelajaran lain
        Material::create([
            'category_id' => $category->id,
            'subject_id' => $subjectIndo->id,
            'created_by' => $admin->id,
            'title' => 'Teks Eksposisi',
            'content' => 'Isi teks eksposisi.',
        ]);

        // Siswa menandai materi pertama selesai & bookmark
        $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/materials/{$materialId}/complete")
            ->assertOk()
            ->assertJsonPath('data.is_completed', true);

        $this->actingAs($siswa, 'sanctum')
            ->postJson("/api/materials/{$materialId}/bookmark")
            ->assertCreated();

        // Filter materi by subject, search, completed, bookmarked
        $this->actingAs($siswa, 'sanctum')
            ->getJson("/api/materials?subject_id={$subjectMath->id}&search=Aljabar&completed=1&bookmarked=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_completed', true)
            ->assertJsonPath('data.0.is_bookmarked', true);

        // Daftar bookmark & progres belajar
        $this->actingAs($siswa, 'sanctum')
            ->getJson('/api/bookmarks')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($siswa, 'sanctum')
            ->getJson('/api/progress')
            ->assertOk()
            ->assertJsonPath('data.total_materials', 2)
            ->assertJsonPath('data.completed_materials', 1)
            ->assertJsonPath('data.percentage', 50);

        // Dashboard siswa & admin
        $this->actingAs($siswa, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.completed_materials', 1)
            ->assertJsonPath('data.bookmarks_count', 1);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_materials', 2)
            ->assertJsonPath('data.total_students', 1);

        // Menghapus admin lain tidak menghapus materi (nullOnDelete)
        $otherAdmin = User::factory()->admin()->create();
        $this->actingAs($otherAdmin, 'sanctum')
            ->deleteJson("/api/users/{$admin->id}")
            ->assertOk();

        $this->assertDatabaseHas('materials', [
            'id' => $materialId,
            'created_by' => null,
        ]);
    }
}
