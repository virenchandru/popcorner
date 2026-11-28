# Build Complete PopCorner Backend

## Context
- Project: PopCorner — Movie & TV Series Discovery Platform
- Stack: Native PHP 8.2, PostgreSQL 15, TMDB API
- Auth: PHP sessions (HttpOnly cookie)
- Branch: feature/backend-api
- API Contract: backend/API_CONTRACT.md
- PRD: docs/PRD.md

## Task
Implement the **entire backend** from scratch. All endpoints must return JSON matching API_CONTRACT.md exactly.

## Required Deliverables

### 1. Project Structure
```
backend/
├── composer.json
├── .env.example
├── migrate.php
├── public/
│   ├── index.php          # Front controller for /api/*
│   └── .htaccess
├── config/
│   ├── database.php
│   └── session.php
├── src/
│   ├── Database/Connection.php
│   ├── TMDB/Client.php
│   ├── Auth/Register.php
│   ├── Auth/Login.php
│   ├── Auth/Logout.php
│   ├── Auth/Profile.php
│   ├── Auth/Middleware.php      # requireAuth()
│   ├── Content/Movies.php
│   ├── Content/TV.php
│   ├── Content/Search.php
│   ├── Content/Detail.php
│   ├── Ratings/GetRating.php
│   ├── Ratings/PostRating.php
│   ├── Reviews/GetReviews.php
│   ├── Reviews/PostReview.php
│   └── (Watchlist optional)
└── migrations/
    └── 001_create_tables.sql
```

### 2. Database Migration (migrations/001_create_tables.sql)
Create users, ratings, reviews, watchlists tables with exact schema from PRD. Include indexes.

### 3. Core Components

**Database/Connection.php** — Singleton PDO wrapper with helpers: fetchOne, fetchAll, execute, lastInsertId, transaction methods. Read DSN from .env.

**TMDB/Client.php** — HTTP client (Guzzle or curl) for TMDB API. Methods: getPopularMovies(page), getPopularTV(page), search(query, media_type, page), getDetail(tmdb_id, media_type). Return normalized arrays matching API_CONTRACT.md. API key from .env.

**Auth/Middleware.php** — `requireAuth()` function: start session, check `$_SESSION['user_id']`, return user_id or throw 401 JSON error.

**Auth endpoints** — Register, Login, Logout, Profile. Password hash/verify. Session config: HttpOnly, SameSite=Lax, secure=false (dev).

**Content endpoints** — Movies, TV, Search, Detail. All proxy TMDB, return normalized shape with pagination meta.

**Ratings endpoints** — GET (aggregate + user rating), POST (upsert with ON CONFLICT). Validate 1-10.

**Reviews endpoints** — GET (paginated with username JOIN), POST (upsert, validate content not empty, max 5000 chars).

### 4. Front Controller (public/index.php)
- Parse PATH_INFO for `/api/*`
- Route to handler classes
- JSON response helper: `jsonResponse($data, $status = 200)`
- Global try-catch → error envelope `{success:false, error:{code, message}}`
- CORS headers for local dev

### 5. Docker
- Dockerfile (php:8.2-apache, pdo_pgsql, mod_rewrite, composer install)
- docker-compose.yml (app + postgres:15, volumes, env vars)
- `docker compose up -d` → app at localhost:8000, run migrate.php automatically or via exec

### 6. Environment
- .env.example with all required vars (DB, TMDB_API_KEY, Session)

## Acceptance Criteria (test with curl)
```bash
# Content
curl http://localhost:8000/api/movies?page=1
curl http://localhost:8000/api/tv?page=1
curl "http://localhost:8000/api/search?q=iron%20man&media_type=movie"
curl "http://localhost:8000/api/detail?tmdb_id=1726&media_type=movie"

# Auth
curl -X POST http://localhost:8000/api/register -H "Content-Type: application/json" -d '{"username":"test","email":"test@test.com","password":"secret","password_confirm":"secret"}'
curl -X POST http://localhost:8000/api/login -H "Content-Type: application/json" -d '{"email":"test@test.com","password":"secret"}'
curl -b cookies.txt http://localhost:8000/api/profile

# Ratings (authenticated)
curl -b cookies.txt -X POST http://localhost:8000/api/ratings -H "Content-Type: application/json" -d '{"tmdb_id":1726,"media_type":"movie","rating":9}'
curl -b cookies.txt "http://localhost:8000/api/ratings?tmdb_id=1726&media_type=movie"

# Reviews (authenticated)
curl -b cookies.txt -X POST http://localhost:8000/api/reviews -H "Content-Type: application/json" -d '{"tmdb_id":1726,"media_type":"movie","content":"Great movie!"}'
curl -b cookies.txt "http://localhost:8000/api/reviews?tmdb_id=1726&media_type=movie"
```

All responses must match API_CONTRACT.md exactly.

## Constraints
- No frameworks, native PHP only
- TMDB API key and DB creds never exposed to frontend
- Prepared statements everywhere
- Session-based auth only (no JWT)
- Code organized per structure above
- Run `composer install` in Dockerfile

## Output
Complete working backend. `docker compose up -d` → all endpoints functional at localhost:8000/api/*