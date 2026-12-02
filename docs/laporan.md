# Laporan Tugas Akhir Pemrograman Web

## PopCorner - Aplikasi Web Discover Film & Serial TV

**Mata Kuliah:** IF220603 Pemrograman Web  
**Dosen:** Master Edison ST, MKOM  
**Program Studi:** Informatika, PRADITA University  

### Anggota Kelompok

| Nama | NIM | Peran |
|---|---|---|
| [Nama Anggota 1] | [NIM] | Front-End Developer |
| [Nama Anggota 2] | [NIM] | Back-End Developer |
| [Nama Anggota 3] | [NIM] | Database Designer / QA / Dokumentasi |

> Sesuaikan nama, NIM, dan pembagian peran/contribusi.

---

## 1. Latar Belakang

Perkembangan layanan streaming dan produksi film/serial TV membuat pengguna memiliki banyak pilihan tontonan. Namun, informasi seperti sinopsis, rating, dan ulasan sering tersebar di berbagai platform. Oleh karena itu, dibutuhkan aplikasi web sederhana yang dapat membantu pengguna menemukan film/serial, melihat detail, memberikan penilaian, menulis ulasan, dan menyimpan daftar tontonan.

PopCorner dikembangkan sebagai aplikasi web full-stack sederhana yang mengintegrasikan front-end (HTML, CSS, JavaScript), back-end (PHP native), dan database (PostgreSQL) serta konsumsi API publik TMDB. Aplikasi ini juga menjadi latihan penerapan autentikasi, CRUD, keamanan dasar, dan dokumentasi proyek.

## 2. Tujuan

1. Membangun aplikasi web dinamis end-to-end yang memenuhi ketentuan tugas akhir Pemrograman Web.
2. Menerapkan autentikasi pengguna dengan session.
3. Menerapkan fitur CRUD pada modul data utama.
4. Menerapkan keamanan dasar: password hashing, prepared/parameterized statement, validasi dan escaping input.
5. Mengintegrasikan API eksternal TMDB untuk data katalog film dan serial TV.
6. Menyusun dokumentasi proyek yang lengkap (README, ERD, manual pengguna, laporan, dan SQL).

## 3. Ruang Lingkup Aplikasi

PopCorner menyediakan fitur:

- Registrasi, login, logout, dan profil pengguna.
- Katalog film populer dan serial TV populer dari TMDB.
- Pencarian film/serial.
- Detail film/serial.
- Rating 1-10 per user per judul.
- Ulasan/komentar komunitas dengan CRUD (buat, baca, ubah, hapus).
- Watchlist pengguna.

## 4. Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| Front-end | HTML5 semantik, CSS3 vanilla, JavaScript vanilla |
| Back-end | PHP native (tanpa framework) |
| Database | PostgreSQL (atas persetujuan dosen) |
| API eksternal | TMDB API |
| Web server | Apache (Docker) / PHP server lokal |
| Kontainerisasi | Docker, Docker Compose |

**Catatan:** Project ini tidak menggunakan PHP framework, CSS framework, atau dependency Composer eksternal. Akses database menggunakan ekstensi native `pgsql` dengan `pg_query_params` (parameterized/prepared statement).

## 5. Arsitektur Sistem

PopCorner menggunakan arsitektur client-server sederhana:

1. **Frontend** (`frontend/`) menampilkan antarmuka dan memanggil endpoint API menggunakan `fetch`.
2. **Backend** (`backend/public/index.php`) menerima request `/api/*`, melakukan routing ke handler PHP.
3. **Handler PHP** (`backend/src/...`) memvalidasi input, memproses bisnis logic, mengakses PostgreSQL, atau memanggil TMDB API.
4. **PostgreSQL** menyimpan data users, ratings, reviews, dan watchlists.
5. **TMDB API** menyediakan data katalog film/serial.

Struktur folder utama:

```text
popcorner/
├── backend/        # API PHP native
├── frontend/       # HTML, CSS, JS vanilla
├── database/       # popcorner.sql
├── docs/           # ERD, manual, laporan, screenshot
└── docker-compose.yml
```

## 6. Perancangan Database

Database menggunakan PostgreSQL dengan 4 tabel berelasi: `users`, `ratings`, `reviews`, `watchlists`.

### 6.1 ERD

ERD lengkap tersedia di [`docs/ERD.md`](ERD.md).

Ringkasan relasi:

- `users (1) -- (N) ratings`
- `users (1) -- (N) reviews`
- `users (1) -- (N) watchlists`

### 6.2 Normalisasi

Skema memenuhi 3NF:

- **1NF**: Kolom atomik, ada primary key.
- **2NF**: Atribut non-key bergantung penuh pada PK.
- **3NF**: Tidak ada transitive dependency; data user tidak diduplikasi di tabel rating/review/watchlist.

### 6.3 Keputusan Desain

- **`tmdb_id` sebagai referensi eksternal**: data film/serial bersumber dari TMDB, sehingga database lokal hanya menyimpan data milik pengguna.
- **Rating dipisah dari review**: rating adalah nilai numerik film (1-10), review adalah teks ulasan. User dapat memberi rating tanpa review atau sebaliknya. Saat menampilkan review, rating penulis diambil dengan `LEFT JOIN ratings`.

## 7. Implementasi Fitur

### 7.1 Autentikasi

- Registrasi: validasi input, cek email unik, password di-hash menggunakan `password_hash()`.
- Login: verifikasi dengan `password_verify()`, session dibuat, `session_regenerate_id(true)` dipanggil setelah login.
- Logout: session dihancurkan.
- Profile: endpoint `/api/profile` mengembalikan data user dari session.

### 7.2 CRUD Review

Modul review memenuhi CRUD penuh:

- **Create**: `POST /api/reviews` membuat ulasan baru.
- **Read**: `GET /api/reviews` mengambil daftar ulasan berdasarkan `tmdb_id` dan `media_type`.
- **Update**: `POST /api/reviews` melakukan upsert untuk ulasan milik user yang sama pada judul yang sama.
- **Delete**: `DELETE /api/reviews` menghapus ulasan milik user yang sedang login.

Ketentuan tambahan:

- Hanya pemilik ulasan yang dapat mengedit/menghapus ulasannya.
- Menghapus ulasan tidak menghapus rating user untuk film tersebut.
- Respons `GET /reviews` menyertakan field `rating` (rating penulis untuk film terkait, atau `null`).

### 7.3 Rating

- `POST /api/ratings` membuat/memperbarui rating (1-10).
- `GET /api/ratings` mengembalikan `avg_rating`, `total_ratings`, dan `user_rating`.
- `DELETE /api/ratings` menghapus rating milik user (opsional, ditambahkan untuk kelengkapan).

### 7.4 Watchlist

- `POST /api/watchlist` menambah item.
- `GET /api/watchlist` mengambil watchlist user.
- `DELETE /api/watchlist` menghapus item watchlist.

### 7.5 Integrasi TMDB

Backend menggunakan `backend/src/TMDB/Client.php` dengan cURL native PHP untuk mengambil data popular movies, popular TV, search, dan detail dari TMDB API. API key disimpan di environment variable (`TMDB_API_KEY`).

## 8. Keamanan

Keamanan dasar yang diterapkan:

- **Password hashing**: `password_hash()` dan `password_verify()`.
- **Prepared/parameterized statement**: semua query DB menggunakan `pg_query_params` melalui wrapper `Connection`.
- **Validasi input**: validasi email, password, media type, rating range, panjang konten review, dan parameter wajib.
- **Escaping output**: frontend menggunakan `escapeHtml()`/`textContent` saat menampilkan data user/API ke DOM; backend mengembalikan JSON.
- **Session**: cookie session menggunakan `httponly`, `samesite`, dan `session_regenerate_id(true)` saat login.
- **Error handling**: error 500 tidak membocorkan detail exception ke klien; detail dicatat via `error_log()` dan hanya ditampilkan saat `APP_DEBUG=true`.

## 9. Pengujian

### 9.1 Pengujian Sintaks

Seluruh file PHP diperiksa dengan:

```bash
php -l
```

Hasil: seluruh file PHP lulus syntax check.

### 9.2 Pengujian API (cURL)

Pengujian alur utama dilakukan pada stack Docker lokal:

1. Register user
2. Login user
3. POST rating
4. POST review
5. GET reviews (memastikan `rating` berisi angka)
6. User lain POST review tanpa rating
7. GET reviews (memastikan `rating: null`, total benar, tidak duplikat)
8. Edit review (POST upsert)
9. DELETE review (memastikan rating tetap ada)
10. Logout

Hasil: seluruh alur utama berhasil sesuai ekspektasi.

### 9.3 Screenshot Antarmuka

Halaman utama:

![Screenshot Home PopCorner](screenshots/home.png)

Halaman detail:

![Screenshot Detail PopCorner](screenshots/detail.png)

## 10. Kendala dan Solusi

| Kendala | Solusi |
|---|---|
| Batasan tugas tidak boleh memakai framework/library | Mengganti Guzzle dengan cURL native dan Composer autoload dengan `spl_autoload_register` bootstrap. |
| Akses DB tidak boleh PDO | Mengganti PDO dengan ekstensi native `pgsql` dan wrapper `Connection` berbasis `pg_query_params`. |
| Kebutuhan rating penulis pada daftar review | Menambah `LEFT JOIN ratings` pada query `GET /reviews` tanpa mengubah skema tabel. |
| CRUD review belum penuh | Menambah endpoint `DELETE /reviews` dan tombol Edit/Hapus pada ulasan milik user di frontend. |
| Potensi kebocoran error server | Menambahkan `error_log()` dan menyembunyikan detail error 500 kecuali `APP_DEBUG=true`. |

## 11. Kesimpulan

PopCorner berhasil diimplementasikan sebagai aplikasi web full-stack sederhana yang memenuhi ketentuan teknis utama: HTML5 semantik, CSS responsif, JavaScript interaktif, PHP native, PostgreSQL, autentikasi session, CRUD review, keamanan dasar, serta integrasi TMDB API. Proyek ini juga dilengkapi dokumentasi, ekspor SQL, ERD, dan manual pengguna untuk mendukung deliverable tugas akhir.

## 12. Daftar Pustaka

1. Jennifer Niederst Robbins. (2018). *Learning Web Design: A Beginner's Guide to HTML, CSS, JavaScript, and Web Graphics*. O'Reilly Media.
2. Larry Ullman. (2016). *PHP for the Web, Fifth Edition*. Peachpit Press.
3. PHP Documentation. https://www.php.net/docs.php
4. PostgreSQL Documentation. https://www.postgresql.org/docs/
5. TMDB API Documentation. https://developer.themoviedb.org/docs

---

**Atribusi TMDB:** This product uses the TMDB API but is not endorsed or certified by TMDB.
