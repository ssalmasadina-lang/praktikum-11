# Praktikum 11 — Laravel REST API

Project ini menggunakan Laravel 12, PHP 8.2+, dan Laravel Sanctum 4 untuk autentikasi API berbasis Bearer Token. Fitur yang tersedia meliputi registrasi, login, logout, data pengguna yang sedang login, CRUD artikel, serta lampiran file pada artikel.

## Persiapan
Pastikan PHP 8.2+ beserta ekstensi Laravel yang dibutuhkan, Composer, Node.js, dan npm sudah terpasang.

1. Salin `.env.example` menjadi `.env`.
2. Atur koneksi database pada `.env`. Untuk SQLite, pastikan file `database/database.sqlite` tersedia dan `DB_CONNECTION=sqlite`.
3. Instal dependensi:
   ```bash
   composer install
   npm install
   ```
4. Buat application key dan jalankan migrasi:
   ```bash
   php artisan key:generate
   php artisan migrate
   ```
5. Jalankan backend:
   ```bash
   php artisan serve
   ```
6. Jika perlu menjalankan Vite untuk aset frontend:
   ```bash
   npm run dev
   ```

## Endpoint API

| Method | Endpoint | Akses | Keterangan |
|---|---|---|---|
| POST | `/api/auth/register` | Publik | Registrasi akun |
| POST | `/api/auth/login` | Publik | Login dan memperoleh token |
| GET | `/api/posts` | Publik | Daftar artikel |
| GET | `/api/posts/{id}` | Publik | Detail artikel |
| GET | `/api/posts/{id}/file` | Publik | Membuka lampiran artikel |
| GET | `/api/auth/me` | Bearer Token | Data pengguna aktif |
| POST | `/api/auth/logout` | Bearer Token | Menghapus token aktif |
| POST | `/api/posts` | Bearer Token | Membuat artikel |
| PATCH | `/api/posts/{id}` | Bearer Token | Mengubah artikel milik sendiri |
| DELETE | `/api/posts/{id}` | Bearer Token | Menghapus artikel milik sendiri |

## Catatan penggunaan
- Kirim header `Accept: application/json`.
- Untuk endpoint terlindungi, kirim `Authorization: Bearer <token>`.
- Data artikel dibuat dengan field `title` dan `content`.
- Lampiran opsional maksimal 5 MB. Tipe yang diterima: jpg, jpeg, png, gif, webp, pdf, doc, docx, xls, xlsx, ppt, pptx, txt, dan zip.
- Saat mengubah artikel sekaligus mengunggah file melalui multipart, gunakan `POST` dengan field `_method=PATCH`.
- Untuk menghapus lampiran tanpa mengganti file, kirim `remove_file=true`.
- File disimpan pada disk lokal Laravel di folder `storage/app/private/posts`.
- Artikel hanya dapat diubah atau dihapus oleh pemiliknya.

## Pengujian
Jalankan:
```bash
php artisan test
```
Hasil pengujian bergantung pada ekstensi PHP yang terpasang di komputer. Pada pemeriksaan awal project ini, perintah tes terhenti karena ekstensi PHP DOM belum tersedia pada lingkungan pemeriksaan; tes aplikasi belum dapat dinyatakan lulus.

## Keamanan sebelum dikumpulkan
Jangan sertakan `.env`, token akses, password, `vendor/`, atau `node_modules/` pada arsip yang dibagikan. File `.env` lokal sengaja tidak disertakan. Buat `.env` sendiri dari `.env.example` pada komputer tujuan.
