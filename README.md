# ModulKu Backend

Backend REST API untuk aplikasi **ModulKu**, yaitu aplikasi bank modul pembelajaran digital bagi siswa Sekolah Menengah Pertama (SMP).

Backend dikembangkan menggunakan Laravel, PHP, dan MySQL. API digunakan oleh aplikasi Android ([repository frontend](https://github.com/ranikhairani06/Modulku)) untuk mengakses materi pembelajaran, kategori, mata pelajaran, kuis, progres belajar, bookmark, serta riwayat pengerjaan kuis.

| Lingkungan | URL |
|---|---|
| Produksi (Wasmer) | `https://modulku.wasmer.app` |
| Lokal | `http://127.0.0.1:8000` |

Dokumentasi lengkap setiap endpoint (request, response, dan kode error) tersedia di [API_DOCUMENTATION.md](API_DOCUMENTATION.md).

## 1. Teknologi yang Digunakan

- **Framework:** Laravel 12
- **Bahasa pemrograman:** PHP 8.3 atau lebih baru
- **Database:** MySQL 8
- **API Authentication:** Laravel Sanctum (Bearer Token)
- **Hosting:** Wasmer Edge (deploy otomatis dari GitHub)
- **Testing:** PHPUnit dan Postman
- **Version Control:** Git dan GitHub

## 2. Fitur Backend

### Autentikasi dan Pengguna
- Registrasi akun siswa (role `siswa` diberikan otomatis).
- Login menggunakan email dan password; satu akun hanya memiliki satu sesi aktif.
- Logout dan pencabutan token.
- Melihat dan memperbarui profil, termasuk foto profil (avatar).
- Mengubah password, lupa password, dan reset password.
- Pembagian hak akses berdasarkan role `admin` dan `siswa`.
- Pembatasan jumlah request (rate limiting) pada endpoint autentikasi dan API.

### Dashboard
- Ringkasan data untuk halaman utama aplikasi sesuai role pengguna.

### Manajemen Kategori dan Mata Pelajaran
- Melihat daftar dan detail kategori serta mata pelajaran.
- Menambahkan, mengubah, dan menghapus kategori serta mata pelajaran (admin).

### Manajemen Materi
- Melihat daftar dan detail materi pembelajaran.
- Menambahkan, mengubah, dan menghapus materi (admin).
- Materi berupa teks, dokumen PDF, video, atau kombinasinya (minimal salah satu).
- Mengunggah, mengganti, dan menghapus file PDF (maks. 20 MB) serta video (maks. 100 MB).

### Progres Belajar dan Bookmark
- Menandai materi sebagai selesai atau belum selesai.
- Melihat progres belajar.
- Menyimpan dan menghapus bookmark materi.

### Manajemen Kuis
- Melihat daftar dan detail kuis.
- Menambahkan, mengubah, dan menghapus kuis serta soal (admin).
- Mendukung jenis soal pilihan ganda dan benar/salah.

### Pengerjaan Kuis
- Siswa dapat memulai pengerjaan kuis; soal baru terlihat setelah pengerjaan dimulai.
- Jawaban tersimpan otomatis (autosave) selama pengerjaan.
- Backend memeriksa jawaban dan menghitung nilai secara otomatis.
- Pengerjaan yang melewati batas waktu ditutup otomatis.
- Siswa dapat melihat hasil dan mengerjakan kembali kuis; setiap pengerjaan disimpan sebagai riwayat terpisah.

### Manajemen Pengguna
- Admin dapat melihat daftar dan detail pengguna serta menghapus pengguna (kecuali akun sendiri).

## 3. Hak Akses Pengguna

| Fitur | Admin | Siswa |
|---|:---:|:---:|
| Registrasi akun | - | Ya |
| Login, logout, dan kelola profil | Ya | Ya |
| Dashboard | Ya | Ya |
| Melihat kategori, mata pelajaran, materi, dan kuis | Ya | Ya |
| Mengelola kategori, mata pelajaran, dan materi | Ya | - |
| Mengelola kuis dan soal | Ya | - |
| Progres belajar dan bookmark | Ya | Ya |
| Mengerjakan kuis | - | Ya |
| Melihat riwayat pengerjaan | Ya | Riwayat sendiri |
| Mengelola pengguna | Ya | - |

## 4. Struktur Database

| No. | Tabel | Fungsi |
|---|---|---|
| 1 | `users` | Data pengguna, role, dan avatar |
| 2 | `categories` | Kategori materi |
| 3 | `subjects` | Mata pelajaran |
| 4 | `materials` | Materi pembelajaran (teks, path PDF, path video) |
| 5 | `quizzes` | Data kuis |
| 6 | `questions` | Pertanyaan kuis |
| 7 | `question_options` | Pilihan jawaban dan kunci jawaban |
| 8 | `quiz_attempts` | Riwayat setiap pengerjaan kuis |
| 9 | `attempt_answers` | Jawaban siswa pada setiap pengerjaan |
| 10 | `material_progress` | Status materi yang sudah diselesaikan siswa |
| 11 | `material_bookmarks` | Materi yang di-bookmark pengguna |

Tabel pendukung: `personal_access_tokens` (token Sanctum), `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `migrations`.

## 5. Persyaratan Instalasi

- PHP 8.3 atau lebih baru.
- Composer.
- MySQL 8 atau versi kompatibel.
- Git.
- Laragon atau lingkungan pengembangan PHP dan MySQL lainnya.
- Postman (opsional, untuk pengujian API).

Ekstensi PHP yang dibutuhkan: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, dan `ctype`. Untuk menjalankan test otomatis, aktifkan juga `pdo_sqlite` (lihat [Bagian 10](#10-pengujian)).

## 6. Instalasi Lokal

### Langkah 1 — Clone Repository

```bash
git clone https://github.com/melatoninated/ModulKu.git ModulKu-Backend
cd ModulKu-Backend
```

### Langkah 2 — Instalasi Dependency

```bash
composer install
```

### Langkah 3 — Membuat File Environment

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Linux atau macOS:

```bash
cp .env.example .env
```

### Langkah 4 — Konfigurasi Database

Buat database baru bernama `modulku` melalui phpMyAdmin atau MySQL, lalu sesuaikan file `.env`:

```env
APP_NAME=ModulKu
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=modulku
DB_USERNAME=root
DB_PASSWORD=
```

**Catatan:**
- Sesuaikan `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` dengan MySQL di laptop masing-masing. Laragon umumnya memakai port `3306` atau `3307`.
- `DB_CONNECTION=mysql` wajib diisi. Tanpa variabel ini Laravel memakai SQLite.
- `APP_URL` dipakai untuk membentuk URL file (`pdf_full_url`, `video_full_url`, `avatar_full_url`), jadi harus sesuai dengan alamat server.
- Jangan arahkan `.env` utama ke database produksi. Lihat [Bagian 11](#11-deployment-wasmer) untuk menjalankan perintah ke database produksi.

### Langkah 5 — Generate Application Key

```bash
php artisan key:generate
```

### Langkah 6 — Migration dan Seeder

```bash
php artisan migrate
php artisan db:seed
```

`db:seed` menjalankan `AdminSeeder` dan `SampleDataSeeder`. Keduanya aman dijalankan ulang karena memakai `updateOrCreate`/`firstOrCreate`. Data yang dibuat:

| Akun | Email | Password | Role |
|---|---|---|---|
| Admin | `admin@modulku.com` | `Admin12345!` | `admin` |
| Siswa demo | `siswa@modulku.com` | `Siswa12345!` | `siswa` |

`SampleDataSeeder` juga mengisi contoh kategori, mata pelajaran, materi, dan kuis.

**Penting:** Kredensial di atas hanya untuk pengembangan. Ganti password admin di server produksi dan jangan bagikan kredensial admin kepada pihak yang tidak berwenang.

### Langkah 7 — Menjalankan Backend

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Endpoint API memakai prefix `/api`, contoh: `http://127.0.0.1:8000/api/materials`.

`php artisan storage:link` bersifat opsional. File unggahan (PDF, video, avatar) disajikan oleh route Laravel `GET /storage/{path}`, sehingga tetap bisa diakses walaupun symlink `public/storage` tidak ada.

## 7. Integrasi dengan Android

### Base URL API

| Lingkungan | Base URL |
|---|---|
| Produksi | `https://modulku.wasmer.app/api/` |
| Android Emulator | `http://10.0.2.2:8000/api/` |
| Perangkat Android fisik | `http://IP_LAPTOP_BACKEND:8000/api/` |

Aplikasi Android mengatur alamat server di `app/src/main/java/com/example/modulku/data/remote/RetrofitClient.kt` (`SERVER_SCHEME` dan `SERVER_HOST`). Secara default alamat ini mengarah ke server produksi. Untuk memakai backend lokal, ubah kedua nilai tersebut.

**Catatan backend lokal:**
- `127.0.0.1` di Android menunjuk ke perangkat Android itu sendiri, bukan laptop.
- Emulator Android Studio memakai `10.0.2.2` untuk mengakses laptop yang sama.
- Perangkat fisik harus berada di jaringan Wi-Fi yang sama dengan laptop. Ganti `IP_LAPTOP_BACKEND` dengan alamat IPv4 laptop (cek dengan `ipconfig`).
- Pastikan firewall Windows mengizinkan koneksi ke port 8000.
- Koneksi `http` (bukan `https`) ke server lokal memerlukan izin *cleartext traffic* di aplikasi Android.

### Autentikasi API

1. Aplikasi mengirim email dan password ke `POST /api/login`.
2. Backend mengembalikan token jika kredensial benar.
3. Aplikasi menyimpan token dan menyertakannya di setiap request terproteksi:

```http
Accept: application/json
Authorization: Bearer TOKEN_PENGGUNA
```

Ketentuan token:
- Token berlaku **7 hari** sejak login dan tidak diperpanjang otomatis. Durasi dapat diubah dengan `SANCTUM_TOKEN_EXPIRATION` (dalam menit).
- Login baru menghapus semua token lama, jadi login di perangkat lain akan mengeluarkan perangkat sebelumnya.
- Token kedaluwarsa atau tidak valid menghasilkan respons `401`. Aplikasi perlu menghapus token tersimpan dan mengarahkan pengguna ke halaman login.

Jangan mengirim token melalui URL atau membagikannya kepada pihak lain.

### Pengiriman dan Pengambilan File Materi

Untuk menambah atau mengubah materi berlampiran, gunakan `multipart/form-data`:

| Field | Keterangan |
|---|---|
| `content` | Konten materi berupa teks |
| `pdf_file` | File PDF (maks. 20 MB) |
| `video_file` | File video `mp4`, `mov`, `avi`, atau `webm` (maks. 100 MB) |
| `remove_pdf`, `remove_video` | `true` untuk menghapus file lama saat update |

Respons materi berisi `pdf_url`/`video_url` (path relatif) dan `pdf_full_url`/`video_full_url` (URL lengkap). URL lengkap berbentuk `https://modulku.wasmer.app/storage/materials/pdfs/<nama-file>.pdf` dan bisa dibuka langsung tanpa token, misalnya lewat `Intent.ACTION_VIEW`.

## 8. Daftar Endpoint API

Semua endpoint memakai prefix `/api`. Selain endpoint publik pada tabel Authentication, semua endpoint membutuhkan Bearer Token. Detail request dan response ada di [API_DOCUMENTATION.md](API_DOCUMENTATION.md).

### Authentication dan Profil

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/register` | Registrasi siswa (publik) |
| POST | `/login` | Login pengguna (publik) |
| POST | `/forgot-password` | Meminta reset password (publik) |
| POST | `/reset-password` | Reset password (publik) |
| GET | `/user` | Data pengguna yang sedang login |
| PUT/POST | `/user/profile` | Ubah profil dan avatar (gunakan `POST` untuk upload avatar) |
| PUT | `/user/password` | Ubah password |
| POST | `/logout` | Logout |

### Dashboard

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/dashboard` | Ringkasan data sesuai role |

### Categories, Subjects, Materials, Quizzes

Keempat resource memakai pola yang sama. Ganti `{resource}` dengan `categories`, `subjects`, `materials`, atau `quizzes`.

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/{resource}` | Daftar data |
| GET | `/{resource}/{id}` | Detail data |
| POST | `/{resource}` | Tambah data (admin) |
| PUT/PATCH | `/{resource}/{id}` | Ubah data (admin) |
| DELETE | `/{resource}/{id}` | Hapus data (admin) |

### Questions

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/quizzes/{quiz}/questions` | Tambah pertanyaan (admin) |
| PUT/PATCH | `/questions/{question}` | Ubah pertanyaan (admin) |
| DELETE | `/questions/{question}` | Hapus pertanyaan (admin) |

### Progres Belajar dan Bookmark

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/progress` | Progres belajar pengguna |
| POST | `/materials/{material}/complete` | Tandai materi selesai |
| DELETE | `/materials/{material}/complete` | Batalkan status selesai |
| GET | `/bookmarks` | Daftar bookmark |
| POST | `/materials/{material}/bookmark` | Tambah bookmark |
| DELETE | `/materials/{material}/bookmark` | Hapus bookmark |

### Quiz Attempts

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/attempts` | Riwayat pengerjaan |
| GET | `/attempts/{attempt}` | Detail hasil pengerjaan |
| POST | `/quizzes/{quiz}/attempts` | Mulai pengerjaan kuis (siswa) |
| POST | `/attempts/{attempt}/answers` | Simpan jawaban / autosave (siswa) |
| POST | `/attempts/{attempt}/submit` | Kirim pengerjaan (siswa) |

### Users

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/users` | Daftar pengguna (admin) |
| GET | `/users/{user}` | Detail pengguna (admin) |
| DELETE | `/users/{user}` | Hapus pengguna (admin) |

### File Publik (tanpa prefix `/api`)

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/storage/{path}` | Mengunduh atau membuka file PDF, video, dan avatar |

### Rate Limiting

| Endpoint | Batas |
|---|---|
| `POST /register` | 5 request/menit per IP |
| `POST /login` | 10 request/menit per email + IP |
| `POST /forgot-password`, `POST /reset-password` | 5 request/menit per IP |
| Endpoint terproteksi lainnya | 60 request/menit per pengguna |

## 9. Keamanan Kunci Jawaban

Kolom `is_correct` hanya digunakan oleh backend untuk memeriksa dan menilai jawaban siswa.

- Respons API untuk siswa tidak pernah menyertakan `is_correct` pada pilihan jawaban.
- Siswa tidak dapat melihat soal sebelum memulai pengerjaan kuis.
- Hasil pengerjaan menampilkan skor dan jumlah jawaban benar tanpa membocorkan kunci jawaban.
- Kunci jawaban hanya dikelola melalui endpoint admin.

## 10. Pengujian

### Test otomatis

```bash
php artisan test
```

Test memakai database SQLite di memori (diatur di `phpunit.xml`), sehingga tidak menyentuh database lokal maupun produksi. Aktifkan ekstensi `pdo_sqlite` di `php.ini` (Laragon: menu PHP → Extensions). Tanpa ekstensi ini, test yang memakai database gagal dengan pesan `could not find driver`.

### Postman

Gunakan header `Accept: application/json`. Untuk endpoint terproteksi, tambahkan Bearer Token dari endpoint login. Untuk upload file, gunakan body `multipart/form-data`.

## 11. Deployment (Wasmer)

Backend produksi berjalan di Wasmer Edge dan **di-deploy otomatis setiap kali branch `main` di-push ke GitHub**. Artinya, setiap push ke `main` langsung mengubah server produksi.

### Environment variable di Wasmer

Atur variabel berikut di pengaturan app Wasmer. File `.env` tidak ikut ter-deploy.

```env
APP_NAME=ModulKu
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://modulku.wasmer.app

DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=...
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
```

`PUBLIC_DISK_ROOT` sudah diatur di [app.yaml](app.yaml) (lihat [Penyimpanan file unggahan](#penyimpanan-file-unggahan)). Opsional: `SANCTUM_TOKEN_EXPIRATION` untuk mengubah masa berlaku token (menit).

### Menjalankan migration atau seeder ke database produksi

Buat file `.env.wasmer` (otomatis diabaikan Git) berisi salinan `.env` dengan nilai `APP_*` dan `DB_*` dari Wasmer, lalu jalankan perintah dengan `--env=wasmer`:

```bash
php artisan migrate:status --env=wasmer
php artisan migrate --env=wasmer --force
php artisan db:seed --class=SampleDataSeeder --env=wasmer --force
```

**Jangan** menjalankan `migrate:fresh` atau `migrate:refresh` dengan `--env=wasmer`, karena keduanya menghapus semua data produksi.

### Penyimpanan file unggahan

Secara default file unggahan (PDF, video, avatar) disimpan di `storage/app/public`. Di Wasmer, setiap deploy membuat instance baru, sehingga folder itu dikosongkan setiap kali `main` di-push.

Agar file tidak hilang, file disimpan di **volume persisten Wasmer**. Pengaturannya ada di [app.yaml](app.yaml) di root repo, yang dibaca Wasmer setiap kali deploy dari GitHub:

```yaml
env:
  PUBLIC_DISK_ROOT: /data/public
volumes:
- name: uploads
  mount: /data
```

Dengan `PUBLIC_DISK_ROOT`, Laravel menyimpan dan menyajikan file dari folder volume tersebut. URL file tidak berubah (`/storage/...`). Volume dapat diperiksa dengan `wasmer app volume list aureliusdavian/modulku` atau di tab **Storage** pada dashboard app Wasmer.

**Perhatian:**
- Jangan mengganti `name` volume atau menghapusnya dari `app.yaml`. Wasmer akan menghapus seluruh isi volume saat deploy berikutnya.
- Secret seperti `DB_*` dan `APP_KEY` tetap diatur di dashboard Wasmer, jangan ditulis di `app.yaml`.
- Wasmer mem-backup volume setiap 24 jam.
- File yang diunggah sebelum volume aktif tidak ikut pindah dan perlu diunggah ulang.

## 12. Struktur Direktori Penting

```text
ModulKu-Backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/                      # Controller endpoint /api
│   │   │   └── PublicStorageController.php  # Menyajikan file /storage/{path}
│   │   └── Middleware/                   # Middleware role (admin/siswa)
│   ├── Models/
│   └── Providers/                        # Konfigurasi rate limiting
├── bootstrap/app.php                     # Registrasi route dan middleware
├── config/
├── database/
│   ├── migrations/
│   └── seeders/                          # AdminSeeder, SampleDataSeeder
├── routes/
│   └── api.php
├── storage/app/public/                   # File unggahan (PDF, video, avatar)
├── tests/Feature/
├── AGENTS.md                             # Aturan untuk AI agent
├── API_DOCUMENTATION.md
├── .env.example
└── README.md
```

## 13. Catatan untuk Pengembangan Tim

- Setiap anggota tim memakai database lokal masing-masing. Jangan mengarahkan `.env` utama ke database produksi.
- Push ke `main` sama dengan deploy ke produksi. Pastikan perubahan sudah dicek dan test lulus sebelum push.
- Jangan commit file `.env`, `.env.wasmer`, token, password database, atau informasi rahasia lainnya.
- Gunakan migration untuk setiap perubahan struktur database.
- Setiap perubahan API wajib dicatat di [API_DOCUMENTATION.md](API_DOCUMENTATION.md) dan dikomunikasikan ke tim frontend.
- Pengembangan dengan AI agent mengikuti [AGENTS.md](AGENTS.md): repository frontend (`../ModulKu-Frontend`) hanya dibaca sebagai konteks dan tidak boleh diubah, setiap perubahan diakhiri dengan catatan handoff untuk frontend, dan commit serta push selalu dilakukan manual oleh developer.

---

**ModulKu Backend**  
REST API untuk aplikasi bank modul pembelajaran digital SMP.
