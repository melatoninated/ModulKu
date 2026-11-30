<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Material;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        User::updateOrCreate(
            ['email' => 'siswa@modulku.com'],
            [
                'name' => 'Siswa Demo ModulKu',
                'password' => 'Siswa12345!',
                'role' => 'siswa',
            ]
        );

        $categories = collect([
            [
                'name' => 'Modul Dasar',
                'description' => 'Materi pengantar dan konsep fundamental.',
            ],
            [
                'name' => 'Latihan & Pembahasan',
                'description' => 'Ringkasan soal dan pembahasan terstruktur.',
            ],
        ])->mapWithKeys(function (array $item) {
            $category = Category::firstOrCreate(
                ['name' => $item['name']],
                ['description' => $item['description']]
            );

            return [$item['name'] => $category];
        });

        $subjects = collect([
            'Matematika',
            'Bahasa Indonesia',
            'Ilmu Pengetahuan Alam',
        ])->mapWithKeys(function (string $name) {
            $subject = Subject::firstOrCreate(['name' => $name]);

            return [$name => $subject];
        });

        Material::firstOrCreate(
            [
                'title' => 'Pengantar Aljabar Linear',
                'subject_id' => $subjects['Matematika']->id,
            ],
            [
                'category_id' => $categories['Modul Dasar']->id,
                'created_by' => $admin?->id,
                'description' => 'Memahami variabel, persamaan linear, dan penerapannya.',
                'content' => 'Aljabar linear membahas persamaan linear, matriks, dan ruang vektor yang banyak digunakan dalam pemecahan masalah matematika modern.',
            ]
        );

        Material::firstOrCreate(
            [
                'title' => 'Struktur Teks Eksposisi',
                'subject_id' => $subjects['Bahasa Indonesia']->id,
            ],
            [
                'category_id' => $categories['Modul Dasar']->id,
                'created_by' => $admin?->id,
                'description' => 'Mengenal tesis, argumentasi, dan penegasan ulang.',
                'content' => 'Teks eksposisi bertujuan memaparkan informasi atau pengetahuan secara ringkas, jelas, dan objektif dengan struktur tesis, rangkaian argumen, serta penegasan ulang.',
            ]
        );

        $quiz = Quiz::firstOrCreate(
            [
                'title' => 'Kuis Dasar Aljabar',
                'subject_id' => $subjects['Matematika']->id,
            ],
            [
                'created_by' => $admin?->id,
                'description' => 'Evaluasi pemahaman dasar persamaan linear satu variabel.',
                'duration' => 15,
                'passing_score' => 70,
            ]
        );

        if ($quiz->questions()->doesntExist()) {
            $q1 = $quiz->questions()->create([
                'question_text' => 'Jika 2x + 4 = 10, berapakah nilai x?',
                'question_type' => 'multiple_choice',
                'points' => 50,
                'order' => 1,
            ]);

            $q1->options()->createMany([
                ['option_text' => '2', 'is_correct' => false, 'order' => 1],
                ['option_text' => '3', 'is_correct' => true, 'order' => 2],
                ['option_text' => '4', 'is_correct' => false, 'order' => 3],
                ['option_text' => '5', 'is_correct' => false, 'order' => 4],
            ]);

            $q2 = $quiz->questions()->create([
                'question_text' => 'Persamaan 3x = 12 memiliki solusi x = 4.',
                'question_type' => 'true_false',
                'points' => 50,
                'order' => 2,
            ]);

            $q2->options()->createMany([
                ['option_text' => 'Benar', 'is_correct' => true, 'order' => 1],
                ['option_text' => 'Salah', 'is_correct' => false, 'order' => 2],
            ]);
        }
    }
}
