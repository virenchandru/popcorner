# Backend Implementation Brief — PopCorner

**Target:** Claude Code CLI
**Branch:** feature/backend-api
**Stack:** Native PHP 8.2, PostgreSQL 15, TMDB API
**Auth:** PHP sessions (HttpOnly cookie)

---

## 1. Project Structure

```
backend/
├── config/
│   ├── database.php          # Native pgsql connection config
│   └── session.php           # Session configuration
├── src/
│   ├── Database/
│   │   └── Connection.php    # Native pgsql wrapper with helpers
│   ├── TMDB/
│   │   └── Client.php        # TMDB API client
│   ├── Auth/
│   │   ├── Register.php
│   │   ├── Login.php
│   │   ├── Logout.php
│   │   └── Profile.php
│   ├── Content/
│   │   ├── Movies.php
│   │   ├── TV.php
│   │   ├── Search.php
│   │   └── Detail.php
│   ├── Ratings/
│   │   ├── GetRating.php
│   │   └── PostRating.php
│   ├── Reviews/
│   │   ├── GetReviews.php
│   │   └── PostReview.php
│   └── Watchlist/
│       ├── GetWatchlist.php
│       ├── PostWatchlist.php
│       └── DeleteWatchlist.php
├── public/
│   ├── index.php             # Front controller (routes /api/*)
│   └── .htaccess             # URL rewriting
├── migrations/
│   └── 001_create_tables.sql
├── migrate.php               # Migration runner
├── composer.json
└── .env.example
```

---

## 2. Database Migration (migrations/001_create_tables.sql)

```sql
-- users
CREATE TABLE users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ratings
CREATE TABLE ratings (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tmdb_id INTEGER NOT NULL,
    media_type VARCHAR(10) NOT NULL CHECK (media_type IN ('movie', 'tv')),
    rating SMALLINT NOT NULL CHECK (rating BETWEEN 1 AND 10),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, tmdb_id, media_type)
);

-- reviews
CREATE TABLE reviews (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tmdb_id INTEGER NOT NULL,
    media_type VARCHAR(10) NOT NULL CHECK (media_type IN ('movie', 'tv')),
    content TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, tmdb_id, media_type)
);

-- watchlists (optional)
CREATE TABLE watchlists (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tmdb_id INTEGER NOT NULL,
    media_type VARCHAR(10) NOT NULL CHECK (media_type IN ('movie', 'tv')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, tmdb_id, media_type)
);

-- indexes
CREATE INDEX idx_ratings_tmdb ON ratings(tmdb_id, media_type);
CREATE INDEX idx_reviews_tmdb ON reviews(tmdb_id, media_type);
CREATE INDEX idx_watchlists_user ON watchlists(user_id);
```

---

## 3. Key Components

### 3.1 Database Wrapper (src/Database/Connection.php)
- Singleton native `pgsql` connection (`pg_connect`)
- Prepared statement helpers: `fetchOne`, `fetchAll`, `execute`, `lastInsertId`
- Transaction support: `beginTransaction`, `commit`, `rollback`
- Read `.env` for DSN, user, pass

### 3.2 TMDB Client (src/TMDB/Client.php)
- Native `curl` (no external HTTP library)
- Base URL: `https://api.themoviedb.org/3`
- Methods: `getPopularMovies(page)`, `getPopularTV(page)`, `search(query, media_type, page)`, `getDetail(tmdb_id, media_type)`
- API key from `.env`
- Return normalized arrays matching API_CONTRACT.md

### 3.3 Auth (session-based)
- `session_start()` with secure flags in `config/session.php`
- Password: `password_hash()` / `password_verify()`
- Register: validate email unique, hash password, insert user, start session
- Login: verify credentials, regenerate session ID, start session
- Logout: destroy session
- Profile: return user from `$_SESSION['user_id']`
- Middleware: `requireAuth()` — returns 401 if no valid session

### 3.4 Content Endpoints
- `/api/movies?page=1&limit=20` → TMDB popular movies
- `/api/tv?page=1&limit=20` → TMDB popular TV
- `/api/search?q=keyword&media_type=all&page=1` → TMDB search
- `/api/detail?tmdb_id=550&media_type=movie` → TMDB detail + append_to_response=credits,videos

### 3.5 Ratings & Reviews
- All require auth middleware
- Rating: upsert (INSERT ... ON CONFLICT DO UPDATE)
- Review: upsert, validate content not empty, max 5000 chars
- GET ratings: aggregate avg + count + user's rating
- GET reviews: paginated with username from JOIN users

### 3.6 Front Controller (public/index.php)
- Parse PATH_INFO for `/api/*`
- Route to handler classes
- JSON response helper: `jsonResponse($data, $status = 200)`
- Error handler: try-catch → `jsonResponse(['success' => false, 'error' => ['code' => ..., 'message' => ...]], $status)`
- CORS headers for local dev (optional)

---

## 4. Environment (.env.example)

```env
# Database
DB_HOST=localhost
DB_PORT=5432
DB_NAME=popcorner
DB_USER=postgres
DB_PASSWORD=postgres

# TMDB
TMDB_API_KEY=27773fb42973f7baeb07e04e5279e94c

# Session
SESSION_NAME=popcorner_session
SESSION_LIFETIME=3600
SESSION_SECURE=false
SESSION_HTTPONLY=true
SESSION_SAMESITE=Lax

# App
APP_ENV=development
APP_DEBUG=true
```

---

## 5. Docker Setup

### Dockerfile
```dockerfile
FROM php:8.2-apache

RUN docker-php-ext-install pgsql
RUN a2enmod rewrite

COPY backend/ /var/www/html/
COPY backend/public/.htaccess /var/www/html/.htaccess

WORKDIR /var/www/html
```

### docker-compose.yml
```yaml
version: '3.8'

services:
  app:
    build: .
    ports:
      - "8000:80"
    environment:
      - DB_HOST=db
      - DB_PORT=5432
      - DB_NAME=popcorner
      - DB_USER=postgres
      - DB_PASSWORD=postgres
      - TMDB_API_KEY=27773fb42973f7baeb07e04e5279e94c
    depends_on:
      - db
    volumes:
      - ./backend:/var/www/html

  db:
    image: postgres:15
    environment:
      - POSTGRES_DB=popcorner
      - POSTGRES_USER=postgres
      - POSTGRES_PASSWORD=postgres
    ports:
      - "5432:5432"
    volumes:
      - pgdata:/var/lib/postgresql/data

volumes:
  pgdata:
```

---

## 6. Native Bootstrap (no external libraries)

Project ini menggunakan autoloader native PHP (`spl_autoload_register`) melalui `backend/bootstrap.php`, tanpa dependency Composer eksternal.

```json
{
  "require": {
    "php": "^8.2",
    "ext-pgsql": "*",
    "ext-json": "*",
    "ext-curl": "*"
  }
}
```

---

## 7. Acceptance Tests (manual curl)

```bash
# Movies catalog
curl http://localhost:8000/api/movies?page=1

# TV catalog
curl http://localhost:8000/api/tv?page=1

# Search
curl "http://localhost:8000/api/search?q=iron%20man&media_type=movie"

# Detail
curl "http://localhost:8000/api/detail?tmdb_id=1726&media_type=movie"

# Register
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"username":"test","email":"test@test.com","password":"secret","password_confirm":"secret"}'

# Login
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@test.com","password":"secret"}'

# Profile (with cookie from login)
curl -b cookies.txt http://localhost:8000/api/profile

# Rating (authenticated)
curl -b cookies.txt -X POST http://localhost:8000/api/ratings \
  -H "Content-Type: application/json" \
  -d '{"tmdb_id":1726,"media_type":"movie","rating":9}'

# Review (authenticated)
curl -b cookies.txt -X POST http://localhost:8000/api/reviews \
  -H "Content-Type: application/json" \
  -d '{"tmdb_id":1726,"media_type":"movie","content":"Great movie!"}'
```

---

## 8. Deliverables Checklist

- [ ] `migrate.php` runs and creates all tables
- [ ] All endpoints return JSON matching API_CONTRACT.md
- [ ] Auth endpoints work with session cookies
- [ ] TMDB integration returns normalized data
- [ ] Ratings/Reviews CRUD with proper validation
- [ ] Docker compose up → app accessible at localhost:8000
- [ ] No TMDB key or DB creds in frontend-accessible code