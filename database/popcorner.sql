-- PopCorner Database Export (PostgreSQL)
-- Import langsung pada database kosong:
--   psql -U postgres -d popcorner -f database/popcorner.sql

BEGIN;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);

-- Ratings table
CREATE TABLE IF NOT EXISTS ratings (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tmdb_id INTEGER NOT NULL,
    media_type VARCHAR(10) NOT NULL CHECK (media_type IN ('movie', 'tv')),
    rating SMALLINT NOT NULL CHECK (rating >= 1 AND rating <= 10),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, tmdb_id, media_type)
);

CREATE INDEX IF NOT EXISTS idx_ratings_tmdb_media ON ratings(tmdb_id, media_type);
CREATE INDEX IF NOT EXISTS idx_ratings_user ON ratings(user_id);

-- Reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tmdb_id INTEGER NOT NULL,
    media_type VARCHAR(10) NOT NULL CHECK (media_type IN ('movie', 'tv')),
    content TEXT NOT NULL CHECK (char_length(content) > 0),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, tmdb_id, media_type)
);

CREATE INDEX IF NOT EXISTS idx_reviews_tmdb_media ON reviews(tmdb_id, media_type);
CREATE INDEX IF NOT EXISTS idx_reviews_user ON reviews(user_id);
CREATE INDEX IF NOT EXISTS idx_reviews_created_at ON reviews(created_at DESC);

-- Watchlists table
CREATE TABLE IF NOT EXISTS watchlists (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tmdb_id INTEGER NOT NULL,
    media_type VARCHAR(10) NOT NULL CHECK (media_type IN ('movie', 'tv')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, tmdb_id, media_type)
);

CREATE INDEX IF NOT EXISTS idx_watchlists_user ON watchlists(user_id);
CREATE INDEX IF NOT EXISTS idx_watchlists_tmdb_media ON watchlists(tmdb_id, media_type);

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Triggers for updated_at
DROP TRIGGER IF EXISTS update_ratings_updated_at ON ratings;
CREATE TRIGGER update_ratings_updated_at
    BEFORE UPDATE ON ratings
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

DROP TRIGGER IF EXISTS update_reviews_updated_at ON reviews;
CREATE TRIGGER update_reviews_updated_at
    BEFORE UPDATE ON reviews
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

-- Sample data
-- Demo password for all sample users: password123
INSERT INTO users (id, username, email, password, created_at) OVERRIDING SYSTEM VALUE VALUES
    (1, 'alice', 'alice@example.com', '$2y$12$klk2CCHEERLD2GQfR6VJ8Ohg29HRsvMjskm7VWs4L13nJQcf2gQBO', NOW() - INTERVAL '3 days'),
    (2, 'bob',   'bob@example.com',   '$2y$12$klk2CCHEERLD2GQfR6VJ8Ohg29HRsvMjskm7VWs4L13nJQcf2gQBO', NOW() - INTERVAL '2 days'),
    (3, 'carol', 'carol@example.com', '$2y$12$klk2CCHEERLD2GQfR6VJ8Ohg29HRsvMjskm7VWs4L13nJQcf2gQBO', NOW() - INTERVAL '1 day');

-- Ratings
-- alice gives rating for movie 550 (also has review below) -> GET /reviews should show rating
-- carol gives rating for movie 550 but no review
INSERT INTO ratings (id, user_id, tmdb_id, media_type, rating, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES
    (1, 1, 550, 'movie', 9, NOW() - INTERVAL '2 days', NOW() - INTERVAL '2 days'),
    (2, 3, 550, 'movie', 8, NOW() - INTERVAL '1 day',  NOW() - INTERVAL '1 day'),
    (3, 1, 1396, 'tv',   10, NOW() - INTERVAL '1 day', NOW() - INTERVAL '1 day');

-- Reviews
-- (a) alice: has rating AND review for movie 550 -> rating should appear as 9
-- (b) bob: has review for movie 550 but NO rating -> rating should be null
INSERT INTO reviews (id, user_id, tmdb_id, media_type, content, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES
    (1, 1, 550, 'movie', 'Filmnya sangat menarik, alur ceritanya rapi dan aktingnya kuat.', NOW() - INTERVAL '2 days', NOW() - INTERVAL '2 days'),
    (2, 2, 550, 'movie', 'Ceritanya unik, tapi beberapa bagian terasa lambat.', NOW() - INTERVAL '1 day', NOW() - INTERVAL '1 day'),
    (3, 1, 1396, 'tv', 'Serial yang sangat bagus dengan karakter yang kuat.', NOW() - INTERVAL '12 hours', NOW() - INTERVAL '12 hours');

-- Watchlists
INSERT INTO watchlists (id, user_id, tmdb_id, media_type, created_at) OVERRIDING SYSTEM VALUE VALUES
    (1, 1, 680,  'movie', NOW() - INTERVAL '1 day'),
    (2, 2, 550,  'movie', NOW() - INTERVAL '1 day'),
    (3, 3, 1396, 'tv',    NOW() - INTERVAL '12 hours');

-- Reset identity sequences
SELECT setval(pg_get_serial_sequence('users', 'id'), COALESCE((SELECT MAX(id) FROM users), 1));
SELECT setval(pg_get_serial_sequence('ratings', 'id'), COALESCE((SELECT MAX(id) FROM ratings), 1));
SELECT setval(pg_get_serial_sequence('reviews', 'id'), COALESCE((SELECT MAX(id) FROM reviews), 1));
SELECT setval(pg_get_serial_sequence('watchlists', 'id'), COALESCE((SELECT MAX(id) FROM watchlists), 1));

COMMIT;
