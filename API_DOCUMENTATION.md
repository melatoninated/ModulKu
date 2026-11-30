# Dokumentasi API ModulKu Backend

Dokumentasi ini menjelaskan seluruh endpoint REST API untuk aplikasi mobile **ModulKu** berbasis Laravel & Laravel Sanctum.

---

## Informasi Umum

- **Base URL (Lokal)**: `http://127.0.0.1:8000/api`
- **Format Request & Response**: `application/json` (kecuali endpoint upload file menggunakan `multipart/form-data`)
- **Header Wajib**:
  ```http
  Accept: application/json
  ```
- **Autentikasi (Endpoint Terproteksi)**:
  ```http
  Authorization: Bearer <token>
  ```
- **Masa Berlaku Token**: Default 7 hari (`SANCTUM_TOKEN_EXPIRATION`, satuan menit). Login baru akan mencabut token lama (1 sesi aktif per akun).
- **Role Pengguna**:
  - `admin`: Pengelola konten (kategori, mata pelajaran, materi, kuis, soal, dan pengguna).
  - `siswa`: Pengguna aplikasi belajar (akses materi, progres, bookmark, dan mengerjakan kuis).

### Rate Limiting

| Endpoint | Batas |
| --- | --- |
| `POST /register` | 5 request / menit per IP |
| `POST /login` | 10 request / menit per kombinasi email + IP |
| `POST /forgot-password`, `POST /reset-password` | 5 request / menit per IP |
| Seluruh endpoint terautentikasi (`auth:sanctum`) | 60 request / menit per user |

### Format Pagination Standar

Endpoint daftar (`GET`) mengembalikan array pada `data` disertai metadata pada `meta`:

```json
{
  "message": "Daftar materi berhasil diambil.",
  "data": [],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 42
  }
}
```

> Parameter `per_page` mendukung nilai `1` hingga `100` (default `15`).

### Kode Status HTTP Umum

| Status | Arti |
| --- | --- |
| `200 OK` | Permintaan berhasil |
| `201 Created` | Data baru berhasil dibuat |
| `401 Unauthorized` | Token tidak ada, tidak valid, atau kedaluwarsa |
| `403 Forbidden` | Role tidak memiliki hak akses ke endpoint/resource |
| `404 Not Found` | Resource tidak ditemukan |
| `422 Unprocessable Entity` | Validasi gagal atau aturan bisnis tidak terpenuhi |
| `429 Too Many Requests` | Melebihi batas rate limit |

---

## 1. Autentikasi & Profil

### `POST /register`
Registrasi akun baru (otomatis mendapat role `siswa`).

**Body (`application/json`)**:
```json
{
  "name": "Budi Santoso",
  "email": "budi@example.com",
  "password": "Password123!",
  "password_confirmation": "Password123!"
}
```

**Response `201 Created`**:
```json
{
  "message": "Registrasi berhasil.",
  "user": {
    "id": 2,
    "name": "Budi Santoso",
    "email": "budi@example.com",
    "role": "siswa",
    "avatar": null,
    "avatar_full_url": null
  },
  "token": "1|xxxxxxxxxxxxxxxxxxxx",
  "token_type": "Bearer"
}
```

---

### `POST /login`
Login menggunakan email dan password.

**Body (`application/json`)**:
```json
{
  "email": "siswa@modulku.com",
  "password": "Siswa12345!"
}
```

**Response `200 OK`**:
```json
{
  "message": "Login berhasil.",
  "user": {
    "id": 2,
    "name": "Siswa Demo ModulKu",
    "email": "siswa@modulku.com",
    "role": "siswa",
    "avatar": null,
    "avatar_full_url": null
  },
  "token": "2|xxxxxxxxxxxxxxxxxxxx",
  "token_type": "Bearer"
}
```

---

### `POST /forgot-password`
Mengirim tautan/token reset password ke email pengguna.

**Body (`application/json`)**:
```json
{
  "email": "siswa@modulku.com"
}
```

**Response `200 OK`**:
```json
{
  "message": "Jika email terdaftar, instruksi reset password telah dikirim."
}
```

---

### `POST /reset-password`
Mereset password menggunakan token reset dan mencabut seluruh token sesi aktif.

**Body (`application/json`)**:
```json
{
  "token": "<reset-token>",
  "email": "siswa@modulku.com",
  "password": "PasswordBaru123!",
  "password_confirmation": "PasswordBaru123!"
}
```

**Response `200 OK`**:
```json
{
  "message": "Password berhasil direset. Silakan login kembali."
}
```

---

### `GET /user`
**Auth**: Bearer Token (`admin` / `siswa`)  
Mengambil data pengguna yang sedang login.

**Response `200 OK`**:
```json
{
  "user": {
    "id": 2,
    "name": "Siswa Demo ModulKu",
    "email": "siswa@modulku.com",
    "role": "siswa",
    "avatar": "avatars/abc.jpg",
    "avatar_full_url": "http://127.0.0.1:8000/storage/avatars/abc.jpg"
  }
}
```

---

### `PUT /user/profile` atau `POST /user/profile`
**Auth**: Bearer Token (`admin` / `siswa`)  
Memperbarui nama, email, atau avatar. Gunakan `POST` dengan `multipart/form-data` saat mengunggah file `avatar`.

**Field (semua opsional)**:
- `name` (`string`, max 255)
- `email` (`email`, max 255, unik)
- `avatar` (`file`, `jpg,jpeg,png,webp`, max 2MB)
- `remove_avatar` (`boolean`, set `true` untuk menghapus avatar lama)

**Response `200 OK`**:
```json
{
  "message": "Profil berhasil diperbarui.",
  "user": {
    "id": 2,
    "name": "Budi Santoso",
    "email": "budi@example.com",
    "role": "siswa",
    "avatar": "avatars/xyz.jpg",
    "avatar_full_url": "http://127.0.0.1:8000/storage/avatars/xyz.jpg"
  }
}
```

---

### `PUT /user/password`
**Auth**: Bearer Token (`admin` / `siswa`)  
Mengubah password akun yang sedang login.

**Body (`application/json`)**:
```json
{
  "current_password": "PasswordLama123!",
  "password": "PasswordBaru123!",
  "password_confirmation": "PasswordBaru123!"
}
```

**Response `200 OK`**:
```json
{
  "message": "Password berhasil diperbarui."
}
```

---

### `POST /logout`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menghapus token yang sedang digunakan.

**Response `200 OK`**:
```json
{
  "message": "Logout berhasil."
}
```

---

## 2. Dashboard

### `GET /dashboard`
**Auth**: Bearer Token (`admin` / `siswa`)  
Mengembalikan ringkasan statistik halaman utama sesuai role pengguna.

**Response `200 OK` (Siswa)**:
```json
{
  "message": "Ringkasan dashboard siswa berhasil diambil.",
  "data": {
    "total_materials": 10,
    "completed_materials": 4,
    "learning_progress_percentage": 40,
    "bookmarks_count": 3,
    "total_quizzes": 5,
    "completed_attempts_count": 2,
    "passed_attempts_count": 2,
    "average_score": 85,
    "recent_attempts": []
  }
}
```

**Response `200 OK` (Admin)**:
```json
{
  "message": "Ringkasan dashboard admin berhasil diambil.",
  "data": {
    "total_students": 25,
    "total_categories": 4,
    "total_subjects": 6,
    "total_materials": 30,
    "total_quizzes": 12,
    "total_attempts": 80,
    "completed_attempts": 75,
    "average_score": 78.5,
    "recent_attempts": []
  }
}
```

---

## 3. Kategori (`categories`)

### `GET /categories`
**Auth**: Bearer Token (`admin` / `siswa`)  
**Query Params**:
- `search` (`string`, opsional): Cari berdasarkan `name` atau `description`
- `per_page` (`integer`, opsional): Jumlah data per halaman (default `15`)
- `all` (`boolean`, opsional): Set `1` atau `true` untuk mengambil seluruh data tanpa pagination (cocok untuk dropdown)

### `GET /categories/{category}`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menampilkan detail kategori beserta `materials_count`.

### `POST /categories` *(Khusus Admin)*
**Body**:
```json
{
  "name": "Modul Dasar",
  "description": "Materi pengantar dan konsep fundamental."
}
```
> `name` wajib, max 100 karakter, dan unik.

### `PUT /categories/{category}` atau `PATCH /categories/{category}` *(Khusus Admin)*
Memperbarui kategori (`name`, `description`).

### `DELETE /categories/{category}` *(Khusus Admin)*
Menghapus kategori. Mengembalikan `422` jika kategori masih digunakan oleh materi.

---

## 4. Mata Pelajaran (`subjects`)

### `GET /subjects`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menampilkan daftar mata pelajaran beserta `materials_count` dan `quizzes_count`.

**Query Params**:
- `search` (`string`, opsional)
- `per_page` (`integer`, opsional)
- `all` (`boolean`, opsional): Ambil seluruh data tanpa pagination

### `GET /subjects/{subject}`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menampilkan detail mata pelajaran beserta `materials_count` dan `quizzes_count`.

### `POST /subjects` *(Khusus Admin)*
**Body**:
```json
{
  "name": "Matematika"
}
```
> `name` wajib, max 100 karakter, dan unik.

### `PUT /subjects/{subject}` atau `PATCH /subjects/{subject}` *(Khusus Admin)*
Memperbarui nama mata pelajaran.

### `DELETE /subjects/{subject}` *(Khusus Admin)*
Menghapus mata pelajaran. Mengembalikan `422` jika masih digunakan oleh materi atau kuis.

---

## 5. Materi (`materials`)

Setiap objek materi menyertakan relasi `category`, `subject`, `creator`, URL lengkap file (`pdf_full_url`, `video_full_url`), serta status pengguna (`is_completed`, `is_bookmarked`).

### `GET /materials`
**Auth**: Bearer Token (`admin` / `siswa`)  
**Query Params**:
- `category_id` (`integer`, opsional)
- `subject_id` (`integer`, opsional)
- `search` (`string`, opsional): Cari pada `title` dan `description`
- `completed` (`boolean`, opsional): `1` untuk materi selesai, `0` untuk belum selesai
- `bookmarked` (`boolean`, opsional): `1` untuk materi yang di-bookmark
- `per_page` (`integer`, opsional)

### `GET /materials/{material}`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menampilkan detail materi beserta `is_completed` dan `is_bookmarked`.

### `POST /materials` *(Khusus Admin)*
**Content-Type**: `multipart/form-data` (jika upload file) atau `application/json`

**Field**:
- `category_id` (`integer`, wajib, `exists:categories,id`)
- `subject_id` (`integer`, wajib, `exists:subjects,id`)
- `title` (`string`, wajib, max 150)
- `description` (`string`, opsional)
- `content` (`string`, wajib jika `pdf_file` dan `video_file` tidak diisi)
- `pdf_file` (`file`, opsional, `mimes:pdf`, max 20MB)
- `video_file` (`file`, opsional, `mimes:mp4,mov,avi,webm`, max 100MB)

### `PUT /materials/{material}` atau `PATCH /materials/{material}` *(Khusus Admin)*
> **Catatan Upload File**: Saat mengunggah file baru melalui `multipart/form-data`, kirim request `POST /api/materials/{material}` dengan field tambahan `_method=PUT`.

**Field (semua opsional)**:
- `category_id`, `subject_id`, `title`, `description`, `content`
- `pdf_file`, `video_file`
- `remove_pdf` (`boolean`): Hapus file PDF lama
- `remove_video` (`boolean`): Hapus file video lama

> Mengembalikan `422` jika setelah pembaruan materi tidak memiliki satu pun sumber (teks, PDF, maupun video).

### `DELETE /materials/{material}` *(Khusus Admin)*
Menghapus materi beserta file PDF/video terkait di storage.

---

## 6. Progres Belajar & Bookmark

### `GET /progress`
**Auth**: Bearer Token (`admin` / `siswa`)  
Mengambil ringkasan progres belajar keseluruhan dan per mata pelajaran.

**Response `200 OK`**:
```json
{
  "message": "Progres belajar berhasil diambil.",
  "data": {
    "total_materials": 10,
    "completed_materials": 4,
    "percentage": 40,
    "completed_material_ids": [1, 2, 5, 8],
    "subjects": [
      {
        "subject_id": 1,
        "subject_name": "Matematika",
        "total_materials": 5,
        "completed_materials": 2,
        "percentage": 40
      }
    ]
  }
}
```

### `POST /materials/{material}/complete`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menandai materi sebagai selesai dipelajari (idempoten).

### `DELETE /materials/{material}/complete`
**Auth**: Bearer Token (`admin` / `siswa`)  
Membatalkan tanda selesai pada materi.

---

### `GET /bookmarks`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menampilkan daftar materi yang di-bookmark oleh pengguna (mendukung `per_page`).

### `POST /materials/{material}/bookmark`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menambahkan materi ke daftar bookmark (`201 Created` jika baru, `200 OK` jika sudah ada).

### `DELETE /materials/{material}/bookmark`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menghapus materi dari daftar bookmark.

---

## 7. Kuis (`quizzes`) & Pertanyaan (`questions`)

### `GET /quizzes`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menampilkan daftar kuis beserta `subject`, `creator`, dan `questions_count`.

**Query Params**:
- `subject_id` (`integer`, opsional)
- `search` (`string`, opsional): Cari pada `title` dan `description`
- `per_page` (`integer`, opsional)

### `GET /quizzes/{quiz}`
**Auth**: Bearer Token (`admin` / `siswa`)  
- **Admin**: Mengembalikan detail kuis beserta seluruh `questions` dan `options` (termasuk `is_correct`).
- **Siswa**: Mengembalikan detail kuis, `questions_count`, `active_attempt` (jika ada pengerjaan aktif yang belum kedaluwarsa), dan `latest_attempt` (riwayat selesai terakhir). **Daftar soal tidak ditampilkan** sebelum siswa menekan mulai kuis.

### `POST /quizzes` *(Khusus Admin)*
**Body**:
```json
{
  "subject_id": 1,
  "title": "Kuis Dasar Aljabar",
  "description": "Evaluasi persamaan linear satu variabel.",
  "duration": 15,
  "passing_score": 70
}
```
> `duration` dalam satuan menit (opsional, minimal `1`). `passing_score` bernilai `0`–`100` (default `70`).

### `PUT /quizzes/{quiz}` atau `PATCH /quizzes/{quiz}` *(Khusus Admin)*
Memperbarui informasi kuis. Jika kuis sudah memiliki riwayat pengerjaan siswa, field `subject_id`, `duration`, dan `passing_score` tidak boleh diubah (`422`).

### `DELETE /quizzes/{quiz}` *(Khusus Admin)*
Menghapus kuis. Mengembalikan `422` jika kuis sudah pernah dikerjakan siswa.

---

### `POST /quizzes/{quiz}/questions` *(Khusus Admin)*
Menambahkan pertanyaan baru ke kuis. Ditolak (`422`) jika kuis sudah memiliki riwayat pengerjaan.

**Body**:
```json
{
  "question_text": "Jika 2x + 4 = 10, berapakah nilai x?",
  "question_type": "multiple_choice",
  "points": 50,
  "order": 1,
  "options": [
    { "option_text": "2", "is_correct": false },
    { "option_text": "3", "is_correct": true },
    { "option_text": "4", "is_correct": false },
    { "option_text": "5", "is_correct": false }
  ]
}
```
> - `question_type`: `multiple_choice` atau `true_false`.
> - Untuk `true_false`, jumlah `options` harus tepat **2**.
> - Setiap pertanyaan harus memiliki tepat **1** pilihan dengan `is_correct: true`.
> - Jika `order` tidak diisi, sistem otomatis mengisi nomor urut berikutnya.

### `PUT /questions/{question}` atau `PATCH /questions/{question}` *(Khusus Admin)*
Mengubah pertanyaan dan/atau pilihan jawaban (ditolak `422` jika kuis sudah pernah dikerjakan).

### `DELETE /questions/{question}` *(Khusus Admin)*
Menghapus pertanyaan (ditolak `422` jika kuis sudah pernah dikerjakan).

---

## 8. Pengerjaan Kuis (`attempts`)

### `GET /attempts`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menampilkan riwayat pengerjaan kuis dengan pagination. Siswa hanya melihat riwayat miliknya sendiri; admin dapat melihat semua siswa.

**Query Params**:
- `quiz_id` (`integer`, opsional)
- `status` (`in_progress` | `completed`, opsional)
- `user_id` (`integer`, opsional, khusus admin)
- `per_page` (`integer`, opsional)

---

### `POST /quizzes/{quiz}/attempts` *(Khusus Siswa)*
Memulai pengerjaan kuis baru (`201 Created`) atau melanjutkan attempt `in_progress` yang masih aktif (`200 OK`).  
Jika terdapat attempt `in_progress` yang sudah melewati batas waktu (`duration`), sistem otomatis menutupnya terlebih dahulu lalu membuat attempt baru.

**Response `201 Created` / `200 OK`**:
```json
{
  "message": "Kuis berhasil dimulai.",
  "data": {
    "attempt": {
      "id": 10,
      "user_id": 2,
      "quiz_id": 1,
      "score": "0.00",
      "correct_answers": 0,
      "total_questions": 2,
      "started_at": "2026-11-30T00:00:00.000000Z",
      "completed_at": null,
      "status": "in_progress",
      "is_passed": null
    },
    "expires_at": "2026-11-30T00:15:00+00:00",
    "remaining_seconds": 900,
    "saved_answers": [],
    "quiz": {
      "id": 1,
      "title": "Kuis Dasar Aljabar",
      "duration": 15,
      "passing_score": 70,
      "questions": [
        {
          "id": 1,
          "question_text": "Jika 2x + 4 = 10, berapakah nilai x?",
          "question_type": "multiple_choice",
          "points": 50,
          "order": 1,
          "options": [
            { "id": 1, "option_text": "2", "order": 1 },
            { "id": 2, "option_text": "3", "order": 2 }
          ]
        }
      ]
    }
  }
}
```
> Kunci jawaban (`is_correct`) selalu disembunyikan dari siswa.

---

### `POST /attempts/{attempt}/answers` *(Khusus Siswa)*
Menyimpan jawaban sementara (*autosave*) untuk satu pertanyaan saat kuis masih berstatus `in_progress` dan belum melewati batas waktu.

**Body**:
```json
{
  "question_id": 1,
  "selected_option_id": 2
}
```
> `selected_option_id` boleh `null` untuk mengosongkan pilihan.

**Response `200 OK`**:
```json
{
  "message": "Jawaban sementara berhasil disimpan.",
  "data": {
    "question_id": 1,
    "selected_option_id": 2
  }
}
```

---

### `POST /attempts/{attempt}/submit` *(Khusus Siswa)*
Mengumpulkan kuis dan menghitung nilai otomatis. Jawaban yang dikirim akan digabungkan dengan jawaban yang sudah di-autosave sebelumnya. Jika waktu sudah habis, jawaban baru diabaikan dan penilaian dihitung dari jawaban yang tersimpan sebelum batas waktu.

**Body (`answers` opsional jika seluruh jawaban sudah di-autosave)**:
```json
{
  "answers": [
    { "question_id": 1, "selected_option_id": 2 },
    { "question_id": 2, "selected_option_id": 5 }
  ]
}
```

**Response `200 OK`**:
```json
{
  "message": "Kuis berhasil dikumpulkan.",
  "data": {
    "id": 10,
    "user_id": 2,
    "quiz_id": 1,
    "score": "100.00",
    "correct_answers": 2,
    "total_questions": 2,
    "started_at": "2026-11-30T00:00:00.000000Z",
    "completed_at": "2026-11-30T00:05:12.000000Z",
    "status": "completed",
    "is_passed": true,
    "quiz": {
      "id": 1,
      "title": "Kuis Dasar Aljabar",
      "passing_score": 70,
      "duration": 15
    },
    "answers": [
      {
        "id": 1,
        "attempt_id": 10,
        "question_id": 1,
        "selected_option_id": 2,
        "answer_text": "3",
        "selected_option": {
          "id": 2,
          "option_text": "3"
        }
      }
    ]
  }
}
```
> Untuk siswa, field `is_correct` dan `points_earned` per jawaban disembunyikan.

---

### `GET /attempts/{attempt}`
**Auth**: Bearer Token (`admin` / `siswa`)  
Menampilkan detail satu riwayat pengerjaan beserta pertanyaan dan pilihan siswa. Siswa hanya bisa mengakses riwayat miliknya sendiri.

---

## 9. Manajemen Pengguna *(Khusus Admin)*

### `GET /users`
Menampilkan daftar pengguna dengan pagination beserta `quiz_attempts_count` dan `completed_materials_count`.

**Query Params**:
- `role` (`admin` | `siswa`, opsional)
- `search` (`string`, opsional): Cari pada `name` dan `email`
- `per_page` (`integer`, opsional)

### `GET /users/{user}`
Menampilkan detail pengguna beserta `quiz_attempts_count`, `completed_materials_count`, dan `bookmarks_count`.

### `DELETE /users/{user}`
Menghapus pengguna, mencabut tokennya, dan menghapus file avatar jika ada. Admin tidak dapat menghapus akunnya sendiri (`422`).
