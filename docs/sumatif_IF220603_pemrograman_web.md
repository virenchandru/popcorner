# NASKAH UJIAN — PRADITA University

`PRU/SPMI/FR-AA-08/R.01/0820`

☐ UTS  ☐ UAS  ☐ LAIN-LAIN  |  Ganjil / Genap / Pendek  TA: 20…/20…

| | |
|---|---|
| **Program Studi** | Informatika |
| **Kode - Mata Kuliah** | IF220603 Pemrograman Web |
| **Nama Dosen** | Master Edison ST, MKOM |
| **Hari / Tanggal** | Selasa / 1 Desember 2026 |
| **Waktu Ujian** | 2 Jam |
| **Sifat Ujian** | ~~Buka Buku~~ / Tutup Buku |
| **Lembar Jawaban** | ~~Ya~~ / Tidak |
| **Kalkulator** | ~~Ya~~ / Tidak |
| **NIM** | |
| **Nama Mahasiswa** | |
| **Tanda Tangan** | |

*Naskah ujian dikumpulkan bersama kertas jawaban ujian!*

**Perhatian:**
1. Taatilah segala peraturan ujian yang telah ditetapkan
2. Pelanggaran terhadap peraturan ujian dikenakan Sanksi Akademik

---

## SUMATIF

| | |
|---|---|
| **Soal** | Menjawab Pertanyaan. |
| **CPMK** | Mahasiswa mampu menelaah informasi dan pengetahuan tentang pengembangan aplikasi berbasis WEB telah diperolehnya untuk membangun program/aplikasi dalam menyelesaikan masalah tertentu baik secara mandiri ataupun bekerja sama dalam tim dan bertanggung jawab |
| **Waktu Assesment** | Pertemuan 15–16, soal diberikan pada saat Pertemuan ke 8. |
| **Keterangan** | Mahasiswa mampu membangun aplikasi web full-stack sederhana secara mandiri. |

## Lampiran Sumatif

Sebelum mengerjakan, perkelompok wajib mengirimkan Proposal Pembuatan Web.

1. Project dikerjakan per kelompok dengan anggota maksimum 3 orang perkelompok.
2. Project Tugas Akhir terdiri atas 3 bagian:
   - Proposal
   - Laporan Tugas Akhir (bisa berbentuk Jurnal)
   - Presentasi
3. Timeline pengerjaan project:
   - Proposal di-submit setelah UTS
   - Laporan di-submit minggu ke-15
   - Presentasi dilakukan pada pertemuan 16
4. Proposal:
   - Proposal berisi: Judul Aplikasi, Latar Belakang, Wireframe, Story Board, Sitemap.
   - Proposal diserahkan paling lambat 1 minggu setelah UTS.
5. Presentasi Laporan:
   - Masing-masing kelompok harus mempresentasikan Project Tugas Akhir dengan maksimum waktu 15 menit per kelompok.

---

## A. Latar Belakang & Tujuan

Sebagai evaluasi akhir mata kuliah Pemrograman Web, setiap kelompok mahasiswa diminta membangun sebuah aplikasi web dinamis secara utuh (*end-to-end*) yang mengintegrasikan seluruh keterampilan yang telah dipelajari selama satu semester: HTML, CSS, JavaScript, PHP, dan MySQL. Proyek ini dirancang tidak hanya sebagai alat evaluasi capaian pembelajaran, tetapi juga sebagai portofolio nyata yang dapat digunakan mahasiswa saat melamar pekerjaan atau magang di bidang pengembangan web setelah lulus. Oleh karena itu, kualitas kode, dokumentasi, dan tampilan aplikasi sangat diperhatikan — perlakukan proyek ini selayaknya produk yang akan Anda tunjukkan kepada calon pemberi kerja.

## B. Ketentuan Umum

- Dikerjakan secara berkelompok, 3 mahasiswa per kelompok (pembagian kelompok diatur oleh dosen/koordinator, kecuali ditentukan lain).
- Topik aplikasi web bebas ditentukan oleh masing-masing kelompok, selama memenuhi seluruh ketentuan teknis pada bagian C.
- Setiap anggota kelompok wajib berkontribusi secara nyata dan mencantumkan pembagian tugas pada laporan; kontribusi yang tidak merata dapat memengaruhi nilai individu.
- Proyek dikerjakan secara bertahap mengikuti timeline pada bagian E, bukan dikerjakan mendadak di akhir semester.
- Dilarang menggunakan template/proyek berbayar atau hasil karya pihak lain tanpa modifikasi dan pemahaman yang signifikan (lihat bagian H — Kode Etik Akademik).

## C. Ketentuan Teknis (Wajib Dipenuhi)

Aplikasi yang dibangun wajib memenuhi seluruh poin berikut:

1. **HTML5** — struktur halaman yang semantik dan valid (gunakan elemen seperti `header`, `nav`, `main`, `footer`, dsb. secara tepat).
2. **CSS** — styling & tata letak yang konsisten, termasuk desain yang responsif (tampil baik di layar desktop maupun mobile).
3. **JavaScript** — interaktivitas sisi klien, minimal mencakup validasi form dan satu bentuk manipulasi DOM/interaksi dinamis lainnya.
4. **PHP** — logika sisi server untuk memproses data, mengatur alur aplikasi, dan menghubungkan front-end dengan basis data.
5. **MySQL** — basis data dengan minimal 3 tabel yang saling berelasi (gunakan primary key & foreign key secara tepat), disertai file ekspor `.sql`.
6. **Autentikasi Pengguna** — fitur registrasi & login dengan pengelolaan sesi (session) dan/atau cookies, termasuk logout.
7. **Fitur CRUD** — minimal satu modul data utama dengan operasi Create, Read, Update, dan Delete yang berfungsi penuh.
8. **Keamanan Dasar** — password di-hash (contoh: `password_hash()`), query menggunakan *prepared statement* untuk mencegah SQL Injection, serta validasi/escaping input pengguna.
9. **Tidak boleh menggunakan PHP Framework atau CSS Framework.**

## D. Struktur & Pembagian Peran Kelompok

Setiap kelompok terdiri atas 3 anggota. Pembagian peran di bawah ini bersifat panduan, bukan pemisahan mutlak — setiap anggota tetap disarankan memahami seluruh bagian aplikasi:

- **Front-End Developer** — bertanggung jawab pada struktur HTML, styling CSS, dan interaktivitas JavaScript.
- **Back-End Developer** — bertanggung jawab pada logika PHP dan integrasi dengan basis data.
- **Database Designer** — bertanggung jawab pada perancangan skema MySQL (ERD, normalisasi, relasi antar tabel).
- **Quality Assurance / Dokumentasi** — bertanggung jawab pada pengujian aplikasi, penyusunan laporan, dan dokumentasi (README, ERD, manual pengguna).

## E. Yang Harus Dikumpulkan (Deliverables)

1. **Source code** lengkap aplikasi (folder proyek berisi seluruh file HTML/CSS/JS/PHP beserta file ekspor basis data `.sql`).
2. **README** — deskripsi aplikasi, daftar fitur, teknologi yang digunakan, cara instalasi & menjalankan aplikasi secara lokal, serta pembagian tugas anggota kelompok.
3. **Laporan Proyek (PDF)** — latar belakang & tujuan aplikasi, deskripsi fitur, ERD & rancangan basis data, tangkapan layar (screenshot) antarmuka utama, kendala yang dihadapi & solusinya.
4. **Video Demo (3–5 menit)** — memperagakan seluruh fitur utama aplikasi secara langsung.
5. *(Opsional, disarankan untuk portofolio)* Tautan repositori GitHub dan/atau tautan demo online (hosting gratis) — menjadi nilai tambah.

## F. Format Pengumpulan

- Dikumpulkan oleh satu perwakilan kelompok melalui LMS dalam bentuk 1 file `.zip` (atau tautan repositori GitHub yang dapat diakses dosen).
- Nama file: `TugasAkhir_Kelompok[Nomor]_[NamaAplikasi].zip`
- Struktur folder di dalam `.zip`: `/source` (kode & file `.sql`), `/laporan` (PDF), `/video` (atau tautan video pada README jika berukuran besar).
- Batas waktu pengumpulan mengikuti jadwal resmi UAS yang diumumkan melalui LMS.

## G. Kriteria & Rubrik Penilaian

| Aspek Penilaian | Bobot (%) |
|---|---:|
| Fungsionalitas & kelengkapan fitur aplikasi | 25% |
| Pemenuhan ketentuan teknis wajib (HTML, CSS, JS, PHP, MySQL berfungsi utuh) | 20% |
| Rancangan basis data (ERD, normalisasi, relasi antar tabel) | 15% |
| Keamanan & best practice (hashing password, prepared statement, validasi input) | 15% |
| UI/UX & responsivitas tampilan | 10% |
| Dokumentasi (README, laporan, ERD, manual pengguna) | 10% |
| Presentasi/demo & kemampuan menjawab pertanyaan | 5% |
| **Total** | **100%** |

## H. Contoh Ide Topik (Opsional — Topik Bebas)

Topik aplikasi sepenuhnya bebas ditentukan kelompok. Beberapa contoh untuk memantik ide (boleh dikembangkan lain sesuai minat):

- Portal informasi & pencarian lowongan kerja mini (job board sederhana) — selaras dengan tema pengembangan karier di bidang web programming.
- Sistem manajemen inventori/toko kecil (UMKM) dengan pencatatan stok & transaksi.
- Platform pemesanan/booking (ruang, layanan, atau jadwal konsultasi).
- Sistem informasi akademik sederhana (manajemen nilai, jadwal, atau presensi).
- Aplikasi manajemen tugas/proyek kolaboratif (to-do list berkelompok).
- Platform berbagi & ulasan (resep masakan, buku, film, dsb.).

## I. Kode Etik Akademik

- Proyek harus merupakan karya asli kelompok. Penggunaan cuplikan kode dari sumber lain (tutorial, dokumentasi, library) diperbolehkan asalkan dipahami, disebutkan sumbernya, dan bukan merupakan penyalinan keseluruhan proyek.
- Kemiripan signifikan antar kelompok atau dengan proyek/template yang tersedia bebas di internet tanpa modifikasi akan diproses sesuai ketentuan integritas akademik yang berlaku.
- Dosen berhak meminta sesi wawancara singkat/demo ulang kepada anggota kelompok tertentu untuk memverifikasi pemahaman terhadap kode yang dikumpulkan.

## J. Referensi

1. Jennifer Niederst Robbins. (2018). *A Beginner's Guide to HTML, CSS, JavaScript, and Web Graphics*. O'Reilly Media, Inc.
2. Larry Ullman. (2016). *PHP for the Web, Fifth Edition*. Peachpit Press.
3. Dokumentasi resmi PHP & MySQL (php.net, dev.mysql.com).
