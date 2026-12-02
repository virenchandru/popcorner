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

Clone repository, lalu jalankan langkah instalasi dari folder project:

```bash
git clone https://github.com/virenchandru/popcorner.git
cd popcorner
```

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

### Opsi B: Manual dengan Apache + PHP + PostgreSQL (tanpa Docker)

Panduan ini untuk Ubuntu/Debian. Frontend dan API harus dilayani dari **origin yang sama** agar URL `/api` dan cookie login bekerja. Jangan membuka `frontend/index.html` langsung dari file manager.

1. Install Apache, PostgreSQL, PHP, dan ekstensi yang dibutuhkan:

   ```bash
   sudo apt update
   sudo apt install apache2 postgresql php libapache2-mod-php php-pgsql php-curl
   php -v
   php -m | grep -E 'curl|json|pgsql'
   ```

   Pastikan PHP versi 8.2 atau lebih baru dan ketiga ekstensi (`curl`, `json`, `pgsql`) muncul.

2. Dari folder repository, buat role dan database PostgreSQL (ganti password contoh dengan password lokal pilihanmu):

   ```bash
   sudo -u postgres psql
   ```

   Jalankan SQL berikut di prompt `psql`, lalu ketik `\q`:

   ```sql
   CREATE USER popcorner_user WITH PASSWORD 'ganti-password-lokal';
   CREATE DATABASE popcorner OWNER popcorner_user;
   ```

3. Buat file konfigurasi backend dari contoh dan isi konfigurasi database serta TMDB:

   ```bash
   cp .env.example backend/.env
   nano backend/.env
   ```

   Atur setidaknya `DB_HOST=localhost`, `DB_PORT=5432`, `DB_NAME=popcorner`, `DB_USER=popcorner_user`, `DB_PASSWORD` sesuai password role di langkah 2, serta `TMDB_API_KEY` dengan API key milikmu. Jangan commit `backend/.env`.

4. Siapkan tabel database. Pilih **satu** cara:

   ```bash
   # Impor database beserta data akun demo
   psql -h localhost -U popcorner_user -d popcorner -f database/popcorner.sql
   ```

   Atau, untuk database kosong tanpa akun demo:

   ```bash
   php backend/migrate.php
   ```

   Saat diminta, masukkan password PostgreSQL role `popcorner_user`.

5. Siapkan konfigurasi Apache. Cari lokasi absolut folder project dengan `pwd`, lalu buat file virtual host:

   ```bash
   sudo nano /etc/apache2/sites-available/popcorner.conf
   ```

   Isi konfigurasi berikut. Ganti `/ABSOLUTE/PATH/TO/popcorner` dengan hasil `pwd` dari folder repository:

   ```apache
   <VirtualHost *:80>
       ServerName localhost
       DocumentRoot /ABSOLUTE/PATH/TO/popcorner/backend/public
       Alias /frontend /ABSOLUTE/PATH/TO/popcorner/frontend

       <Directory /ABSOLUTE/PATH/TO/popcorner/backend/public>
           Options FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>

       <Directory /ABSOLUTE/PATH/TO/popcorner/frontend>
           Options FollowSymLinks
           AllowOverride None
           Require all granted
       </Directory>
   </VirtualHost>
   ```

   Apache harus bisa membaca file project dan menelusuri folder-folder induknya. Jika project berada di home directory yang aksesnya dibatasi, pindahkan project ke lokasi yang bisa dibaca Apache.

   Aktifkan konfigurasi dan module Apache yang dibutuhkan:

   ```bash
   sudo a2enmod rewrite headers expires
   sudo a2ensite popcorner.conf
   sudo a2dissite 000-default.conf
   sudo systemctl reload apache2
   ```

6. Buka **http://localhost/frontend/**. Untuk memastikan API dapat mengambil katalog, buka **http://localhost/api/movies?page=1**; jika berhasil, server mengembalikan JSON film. Jika ada error, cek log di `/var/log/apache2/error.log` dan pastikan konfigurasi `backend/.env` benar.

Untuk mematikan server: `sudo systemctl stop apache2`. Untuk menyalakannya lagi: `sudo systemctl start apache2`.

### Opsi C: Windows dengan XAMPP + PostgreSQL (tanpa Docker)

Panduan ini memakai Apache dan PHP dari XAMPP, serta PostgreSQL yang diinstal terpisah. Contoh lokasi project adalah `C:\popcorner`; hindari folder yang aksesnya dibatasi Windows.

1. Install XAMPP dengan PHP 8.2+ dan PostgreSQL untuk Windows. Di XAMPP Control Panel, jalankan Apache dan pastikan port 80 tersedia.

2. Aktifkan ekstensi PHP yang dibutuhkan. Buka `C:\xampp\php\php.ini`, cari `;extension=curl` dan `;extension=pgsql`, lalu hapus tanda `;` di depannya. Simpan file, restart Apache, lalu verifikasi melalui XAMPP Shell:

   ```bat
   C:\xampp\php\php.exe -v
   C:\xampp\php\php.exe -m
   ```

   Pastikan versi PHP minimal 8.2 dan modul `curl`, `json`, serta `pgsql` muncul. Jika salah satu DLL ekstensi tidak tersedia di instalasi XAMPP, gunakan paket XAMPP dengan PHP yang sesuai atau aktifkan modul yang disediakan instalasi tersebut.

3. Buat role dan database di PostgreSQL. Cara mudahnya: buka pgAdmin, sambungkan ke server lokal, lalu jalankan di Query Tool:

   ```sql
   CREATE USER popcorner_user WITH PASSWORD 'ganti-password-lokal';
   CREATE DATABASE popcorner OWNER popcorner_user;
   ```

4. Di PowerShell, dari folder project, siapkan konfigurasi backend:

   ```powershell
   Copy-Item .env.example backend/.env
   notepad backend/.env
   ```

   Isi `DB_HOST=localhost`, `DB_PORT=5432`, `DB_NAME=popcorner`, `DB_USER=popcorner_user`, `DB_PASSWORD` sesuai password role tadi, dan `TMDB_API_KEY` milikmu. Jangan commit `backend/.env`.

5. Siapkan tabel dengan salah satu cara berikut. Untuk impor SQL, buka Query Tool di pgAdmin pada database `popcorner`, lalu buka dan jalankan file `database/popcorner.sql`. Cara ini juga memasukkan akun demo.

   Atau gunakan XAMPP Shell:

   ```bat
   C:\xampp\php\php.exe C:\popcorner\backend\migrate.php
   ```

   Migrasi membuat tabel kosong tanpa akun demo. Jangan jalankan impor dan migrasi sekaligus pada database yang sama.

6. Arahkan Apache ke project. Buka `C:\xampp\apache\conf\httpd.conf` sebagai administrator:

   - Pastikan baris `LoadModule rewrite_module modules/mod_rewrite.so` aktif (tidak diawali `#`).
   - Ganti `DocumentRoot` bawaan menjadi:

     ```apache
     DocumentRoot "C:/popcorner/backend/public"
     <Directory "C:/popcorner/backend/public">
         Options Indexes FollowSymLinks
         AllowOverride All
         Require all granted
     </Directory>
     ```

   - Tambahkan alias frontend di luar blok `<Directory>`:

     ```apache
     Alias /frontend "C:/popcorner/frontend"
     <Directory "C:/popcorner/frontend">
         Options FollowSymLinks
         AllowOverride None
         Require all granted
     </Directory>
     ```

   Jika project disimpan di lokasi lain, ganti semua `C:/popcorner` dengan path aktual menggunakan garis miring `/`. Simpan file dan restart Apache dari XAMPP Control Panel.

7. Buka **http://localhost/frontend/**. Untuk mengecek API, buka **http://localhost/api/movies?page=1**; respons yang berhasil berupa JSON katalog. Jika gagal, pastikan Apache dan PostgreSQL berjalan, konfigurasi `backend/.env` benar, lalu cek log Apache di `C:\xampp\apache\logs\error.log`.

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

- Work on separate feature branches (e.g., feature/backend-api)
- Commit frequently with clear messages
- Submit Pull Requests for review before merging into main
- Do not commit .env or API keys
