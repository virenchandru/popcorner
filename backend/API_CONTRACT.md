# API Contract — PopCorner Backend

Base URL: `/api`

All responses follow a consistent envelope:

```json
// Success
{ "success": true, "data": ... }

// Error
{ "success": false, "error": { "code": "ERROR_CODE", "message": "Human readable message" } }
```

Error codes: `VALIDATION_ERROR`, `UNAUTHORIZED`, `FORBIDDEN`, `NOT_FOUND`, `CONFLICT`, `SERVER_ERROR`.

---

## Authentication

| Method | Endpoint | Request Body | Response (success) |
|--------|----------|--------------|-------------------|
| POST | `/register` | `{ "username": "string", "email": "string", "password": "string", "password_confirm": "string" }` | `{ "success": true, "data": { "id": "int", "username": "string", "email": "string", "created_at": "ISO8601" } }` |
| POST | `/login` | `{ "email": "string", "password": "string" }` | `{ "success": true, "data": { "id": "int", "username": "string", "email": "string" } }` |
| POST | `/logout` | — | `{ "success": true }` |
| GET | `/profile` | — | `{ "success": true, "data": { "id": "int", "username": "string", "email": "string", "created_at": "ISO8601" } }` |

Auth uses PHP sessions (HttpOnly cookie). Protected endpoints return `UNAUTHORIZED` when no valid session.

---

## Content (TMDB Proxy)

All content endpoints proxy TMDB and return normalized subsets.

| Method | Endpoint | Query Parameters | Response (success) |
|--------|----------|------------------|-------------------|
| GET | `/movies` | `page` (int, default 1), `limit` (int, default 20, max 50) | `{ "success": true, "data": [...], "meta": { "page": 1, "limit": 20, "total_pages": 500, "total_results": 10000 } }` |
| GET | `/tv` | `page`, `limit` | Same shape as `/movies` |
| GET | `/search` | `q` (string, required), `media_type` (enum: `movie`, `tv`, `all`, default `all`), `page`, `limit` | `{ "success": true, "data": [...], "meta": { ... } }` |
| GET | `/detail` | `tmdb_id` (int, required), `media_type` (enum: `movie`, `tv`, required) | `{ "success": true, "data": { "tmdb_id": 550, "title": "string", "overview": "string", "genres": [{ "id": 28, "name": "Action" }], "release_date": "YYYY-MM-DD", "first_air_date": "YYYY-MM-DD", "vote_average": 7.5, "poster_path": "/path.jpg", "backdrop_path": "/path.jpg", "runtime": 120, "number_of_seasons": 5, "number_of_episodes": 60 } }` |

Notes:
- `release_date` for movies, `first_air_date` for TV.
- `runtime` only for movies. `number_of_seasons`, `number_of_episodes` only for TV.
- Image URLs: `https://image.tmdb.org/t/p/w500{poster_path}`.

---

## Ratings

| Method | Endpoint | Query / Body | Response (success) |
|--------|----------|--------------|-------------------|
| GET | `/ratings` | `tmdb_id` (int), `media_type` (movie\|tv) | `{ "success": true, "data": { "avg_rating": 7.2, "total_ratings": 145, "user_rating": 8 } }` — `user_rating` null if not rated |
| POST | `/ratings` | `{ "tmdb_id": 550, "media_type": "movie", "rating": 8 }` (rating 1-10) | `{ "success": true, "data": { "rating": 8, "created_at": "ISO8601", "updated_at": "ISO8601" } }` |
| DELETE | `/ratings` | `tmdb_id`, `media_type` (query) | `{ "success": true }` |

Constraints: one rating per user per (tmdb_id, media_type). POST upserts. DELETE menghapus rating milik user yang sedang login; 404 jika tidak ditemukan.

---

## Reviews

| Method | Endpoint | Query / Body | Response (success) |
|--------|----------|--------------|-------------------|
| GET | `/reviews` | `tmdb_id` (int), `media_type` (movie\|tv), `page` (default 1), `limit` (default 10) | Lihat contoh respons di bawah |
| POST | `/reviews` | `{ "tmdb_id": 550, "media_type": "movie", "content": "Great movie..." }` | `{ "success": true, "data": { "id": 1, "content": "Great movie...", "created_at": "ISO8601", "updated_at": "ISO8601" } }` |
| DELETE | `/reviews` | `tmdb_id`, `media_type` (query) | `{ "success": true }` |

Contoh respons `GET /reviews`:

```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 3,
      "username": "Nadia",
      "content": "Filmnya bagus banget",
      "rating": 9,
      "created_at": "2026-05-01T10:00:00+00:00",
      "updated_at": "2026-05-01T10:00:00+00:00"
    },
    {
      "id": 2,
      "user_id": 4,
      "username": "Budi",
      "content": "Ceritanya menarik.",
      "rating": null,
      "created_at": "2026-05-01T11:00:00+00:00",
      "updated_at": "2026-05-01T11:00:00+00:00"
    }
  ],
  "meta": {
    "page": 1,
    "limit": 10,
    "total_pages": 1,
    "total_results": 2
  }
}
```

Catatan:
- `rating` adalah integer 1-10 atau `null`. Ini adalah **rating yang diberikan penulis ulasan untuk film/serial tersebut** (dari tabel `ratings`), bukan rating untuk ulasannya.
- `rating: null` jika penulis ulasan belum memberi rating untuk film/serial yang sama.

Constraints: one review per user per (tmdb_id, media_type). Content required, max 5000 chars. POST upserts (create/update). DELETE hanya bisa dilakukan oleh pemilik ulasan; 404 jika ulasan tidak ditemukan. Menghapus ulasan tidak menghapus rating user untuk film tersebut.

---

## Watchlist (Optional)

| Method | Endpoint | Query / Body | Response (success) |
|--------|----------|--------------|-------------------|
| GET | `/watchlist` | `page`, `limit` | `{ "success": true, "data": [{ "tmdb_id": 550, "media_type": "movie", "title": "string", "poster_path": "/path.jpg", "added_at": "ISO8601" }], "meta": { ... } }` |
| POST | `/watchlist` | `{ "tmdb_id": 550, "media_type": "movie" }` | `{ "success": true, "data": { "tmdb_id": 550, "media_type": "movie", "added_at": "ISO8601" } }` |
| DELETE | `/watchlist` | `tmdb_id`, `media_type` (query) | `{ "success": true }` |

---

## Versioning

Current version: v1. No version prefix in URL. Breaking changes will use `/api/v2/`.