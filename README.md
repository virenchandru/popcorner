# PopCorner

PopCorner adalah aplikasi web full-stack sederhana untuk menemukan film dan serial TV, melihat detail, memberi rating, menulis ulasan, serta menyimpan watchlist. Data katalog film/serial diambil dari TMDB API, sedangkan data pengguna, rating, ulasan, dan watchlist disimpan di PostgreSQL.

## Fitur

- **Autentikasi pengguna**: registrasi, login, logout, profil berbasis session/cookie.
- **Katalog & pencarian**: daftar film populer, serial TV populer, pencarian, dan halaman detail.
- **Rating**: pengguna dapat memberi nilai 1-10 untuk film/serial (satu rating per user per judul).
- **Ulasan (CRUD)**: pengguna dapat membuat, membaca, memperbarui (upsert), dan menghapus ulasan miliknya.
- **Watchlist**: pengguna dapat menambah, melihat, dan menghapus item watchlist.
- **Integrasi TMDB**: data film/serial dan poster diambil dari TMDB API.

## Teknologi

- **HTML5** semantik
- **CSS3** vanilla (tanpa CSS framework)
- **JavaScript** vanilla (tanpa framework/library frontend)
- **PHP native** (tanpa PHP framework, tanpa dependency Composer eksternal)
- **PostgreSQL** (akses DB via ekstensi native `pgsql`, prepared/parameterized statement)
- **TMDB API** untuk data katalog film/serial

> Project ini **tanpa framework** (tanpa Laravel/Slim/Bootstrap/Tailwind/dll).

## Struktur Folder

```text
popcorner/
├── backend/
│   ├── bootstrap.php           # Autoloader native (spl_autoload_register)
│   ├── migrate.php             # Runner migrasi database
│   ├── public/
│   │   └── index.php           # Front controller / router API
│   ├── config/
│   │   ├── database.php        # Konfigurasi koneksi PostgreSQL
│   │   └── session.php         # Konfigurasi session
│   ├── migrations/
│   │   └── 001_create_tables.sql
│   ├── src/
│   │   ├── Auth/               # Register, Login, Logout, Profile, Middleware
│   │   ├── Content/            # Movies, TV, Search, Detail (TMDB proxy)
│   │   ├── Database/           # Connection wrapper (native pgsql)
│   │   ├── Ratings/            # Get/Post/Delete rating
│   │   ├── Reviews/            # Get/Post/Delete review
│   │   ├── TMDB/               # TMDB Client (native cURL)
│   │   └── Watchlist/          # Get/Post/Delete watchlist
│   ├── docker/
│   │   └── apache.conf
│   └── Dockerfile
├── database/
│   └── popcorner.sql           # Ekspor SQL PostgreSQL + data contoh
├── docs/
│   ├── API_CONTRACT.md         # (lihat backend/API_CONTRACT.md)
│   ├── ERD.md
│   ├── MANUAL_PENGGUNA.md
│   └── PRD.md
├── frontend/
│   ├── index.html
│   ├── movie.html
│   ├── watchlist.html
│   ├── css/style.css
│   ├── js/app.js
│   └── assets/
├── .env.example
├── docker-compose.yml
└── README.md
```

## Cara Instalasi

### Prasyarat

- PHP 8.2+ dengan ekstensi `pgsql`, `curl`, `json`
- PostgreSQL
- TMDB API Key ([themoviedb.org](https://www.themoviedb.org/settings/api))
- Apache dengan `mod_rewrite` (untuk routing `.htaccess`), atau Docker

### Opsi A: Docker

1. Salin environment:

   ```bash
   cp .env.example .env
   ```

2. Isi `TMDB_API_KEY` di `.env` atau export sebagai environment variable.

3. Jalankan container:

   ```bash
   TMDB_API_KEY=your_key_here docker-compose up --build
   ```

4. Import database (pilih salah satu):

   ```bash
   # Opsi 1: import SQL ekspor
   docker exec -i popcorner_db psql -U postgres -d popcorner < database/popcorner.sql

   # Opsi 2: jalankan migration runner
   docker exec -it popcorner_app php /var/www/html/migrate.php
   ```

5. Buka aplikasi: [http://localhost:8000/frontend/index.html](http://localhost:8000/frontend/index.html)

### Opsi B: Manual (PHP + PostgreSQL lokal, tanpa Composer)

1. Buat database PostgreSQL:

   ```sql
   CREATE DATABASE popcorner;
   ```

2. Salin `.env.example` menjadi `backend/.env`, lalu isi nilai yang sesuai (terutama `DB_*` dan `TMDB_API_KEY`).

3. Import database (pilih salah satu):

   ```bash
   # Opsi 1: import SQL ekspor
   psql -U postgres -d popcorner -f database/popcorner.sql

   # Opsi 2: jalankan migration runner
   cd backend
   php migrate.php
   ```

4. Jalankan backend lewat Apache/Nginx yang mengarah ke `backend/public` sebagai document root, atau gunakan PHP built-in server dari folder `backend/public`:

   ```bash
   cd backend/public
   php -S localhost:8000
   ```

   > Catatan: untuk routing `.htaccess` Apache lebih disarankan. Jika memakai PHP built-in server, pastikan request `/api/*` diarahkan ke `index.php`.

5. Buka frontend (`frontend/index.html`) melalui web server yang sama agar cookie session API berjalan dengan benar.

## Akun Demo

Jika mengimpor `database/popcorner.sql`, akun demo yang tersedia:

| Username | Email | Password |
|---|---|---|
| alice | alice@example.com | password123 |
| bob | bob@example.com | password123 |
| carol | carol@example.com | password123 |

## Endpoint API (Ringkas)

Base URL: `/api`. Detail lengkap ada di [`backend/API_CONTRACT.md`](backend/API_CONTRACT.md).

| Method | Endpoint | Deskripsi |
|---|---|---|
| POST | `/register` | Registrasi user |
| POST | `/login` | Login user |
| POST | `/logout` | Logout user |
| GET | `/profile` | Profil user login |
| GET | `/movies` | Daftar film populer (TMDB) |
| GET | `/tv` | Daftar TV populer (TMDB) |
| GET | `/search` | Cari film/TV |
| GET | `/detail` | Detail film/TV |
| GET | `/ratings` | Ambil rating agregat/user |
| POST | `/ratings` | Buat/update rating |
| DELETE | `/ratings` | Hapus rating milik user |
| GET | `/reviews` | Ambil ulasan (termasuk `rating` penulis) |
| POST | `/reviews` | Buat/update ulasan |
| DELETE | `/reviews` | Hapus ulasan milik user |
| GET | `/watchlist` | Ambil watchlist user |
| POST | `/watchlist` | Tambah watchlist |
| DELETE | `/watchlist` | Hapus item watchlist |

## Pembagian Tugas Anggota

| Nama | NIM | Peran | Kontribusi |
|---|---|---|---|
| [Nama Anggota 1] | [NIM] | Front-End Developer | [Isi kontribusi] |
| [Nama Anggota 2] | [NIM] | Back-End Developer | [Isi kontribusi] |
| [Nama Anggota 3] | [NIM] | Database Designer / QA / Dokumentasi | [Isi kontribusi] |

> Sesuaikan pembagian peran: Front-End, Back-End, Database Designer, QA/Dokumentasi.

## Catatan

- **PostgreSQL digunakan atas persetujuan dosen** (mata kuliah Pemrograman Web, IF220603). Tanggal persetujuan: **[isi tanggal persetujuan]**.
- Project ini menggunakan PHP native, HTML5 semantik, CSS vanilla, dan JavaScript vanilla sesuai ketentuan tugas.
- Query database menggunakan prepared/parameterized statement (`pg_query_params`).

## Atribusi TMDB

This product uses the TMDB API but is not endorsed or certified by TMDB.
