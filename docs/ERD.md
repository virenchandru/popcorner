# ERD - PopCorner

## Entity Relationship Diagram

```mermaid
erDiagram
    USERS {
        BIGINT id PK "GENERATED ALWAYS AS IDENTITY"
        VARCHAR(50) username "NOT NULL"
        VARCHAR(255) email "NOT NULL, UNIQUE"
        VARCHAR(255) password "NOT NULL, bcrypt hash"
        TIMESTAMPTZ created_at "NOT NULL, DEFAULT NOW()"
    }

    RATINGS {
        BIGINT id PK "GENERATED ALWAYS AS IDENTITY"
        BIGINT user_id FK "NOT NULL -> users.id"
        INTEGER tmdb_id "NOT NULL, TMDB external ID"
        VARCHAR(10) media_type "NOT NULL, movie|tv"
        SMALLINT rating "NOT NULL, 1-10"
        TIMESTAMPTZ created_at "NOT NULL, DEFAULT NOW()"
        TIMESTAMPTZ updated_at "NOT NULL, DEFAULT NOW()"
    }

    REVIEWS {
        BIGINT id PK "GENERATED ALWAYS AS IDENTITY"
        BIGINT user_id FK "NOT NULL -> users.id"
        INTEGER tmdb_id "NOT NULL, TMDB external ID"
        VARCHAR(10) media_type "NOT NULL, movie|tv"
        TEXT content "NOT NULL"
        TIMESTAMPTZ created_at "NOT NULL, DEFAULT NOW()"
        TIMESTAMPTZ updated_at "NOT NULL, DEFAULT NOW()"
    }

    WATCHLISTS {
        BIGINT id PK "GENERATED ALWAYS AS IDENTITY"
        BIGINT user_id FK "NOT NULL -> users.id"
        INTEGER tmdb_id "NOT NULL, TMDB external ID"
        VARCHAR(10) media_type "NOT NULL, movie|tv"
        TIMESTAMPTZ created_at "NOT NULL, DEFAULT NOW()"
    }

    USERS ||--o{ RATINGS : "memberi"
    USERS ||--o{ REVIEWS : "menulis"
    USERS ||--o{ WATCHLISTS : "menyimpan"
```

## Catatan Relasi & Constraint

- `ratings`: `UNIQUE(user_id, tmdb_id, media_type)` - satu user hanya punya satu rating per judul.
- `reviews`: `UNIQUE(user_id, tmdb_id, media_type)` - satu user hanya punya satu ulasan per judul.
- `watchlists`: `UNIQUE(user_id, tmdb_id, media_type)` - satu user hanya menyimpan satu item watchlist per judul.
- Semua FK menggunakan `ON DELETE CASCADE` ke `users(id)`.

## Normalisasi (3NF)

Skema dirancang memenuhi **Third Normal Form (3NF)**:

1. **1NF**: Setiap kolom bernilai atomik, tidak ada repeating group; setiap tabel memiliki primary key.
2. **2NF**: Semua atribut non-key bergantung penuh pada primary key tabelnya (tidak ada partial dependency; tabel memakai PK tunggal `id`).
3. **3NF**: Tidak ada transitive dependency antar atribut non-key. Data user disimpan di `users`; data rating/review/watchlist hanya menyimpan `user_id` sebagai FK, bukan menyalin username/email.

## Alasan `tmdb_id` sebagai Referensi Eksternal

`tmdb_id` dan `media_type` disimpan sebagai referensi ke data film/serial di TMDB API, bukan sebagai duplikasi penuh data film di database lokal. Alasannya:

- Katalog film/serial bersumber dari TMDB dan dapat berubah/bertambah.
- PopCorner hanya perlu menyimpan data lokal yang dimiliki pengguna (rating, review, watchlist).
- Saat dibutuhkan, detail film/serial diambil dari TMDB API berdasarkan `tmdb_id` + `media_type`.

## Alasan Rating Dipisah dari Reviews

`ratings` dan `reviews` dipisah karena keduanya adalah entitas berbeda:

- **Rating** adalah penilaian numerik (1-10) untuk film/serial, satu per user per judul. User bisa memberi rating tanpa menulis ulasan.
- **Review** adalah teks ulasan, satu per user per judul. User bisa menulis ulasan; rating penulis bisa ada atau tidak.
- Pemisahan ini menghindari nilai kosong/ambigu di satu tabel dan menjaga constraint masing-masing jelas.
- Saat menampilkan ulasan (`GET /reviews`), sistem menggabungkan data lewat `LEFT JOIN ratings` pada `user_id + tmdb_id + media_type` sehingga field `rating` menunjukkan rating penulis untuk film tersebut, atau `null` jika belum memberi rating.
