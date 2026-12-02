<?php

namespace PopCorner\TMDB;

use RuntimeException;

class Client
{
    private string $apiKey;
    private string $baseUrl;
    private string $imageBaseUrl;

    public function __construct()
    {
        $this->apiKey = $_ENV['TMDB_API_KEY'] ?? '';
        $this->baseUrl = rtrim($_ENV['TMDB_BASE_URL'] ?? 'https://api.themoviedb.org/3', '/');
        $this->imageBaseUrl = rtrim($_ENV['TMDB_IMAGE_BASE_URL'] ?? 'https://image.tmdb.org/t/p', '/');

        if (empty($this->apiKey)) {
            throw new RuntimeException('TMDB_API_KEY is not set in environment');
        }
    }

    public function getPopularMovies(int $page = 1): array
    {
        return $this->request('movie/popular', ['page' => $page]);
    }

    public function getPopularTV(int $page = 1): array
    {
        return $this->request('tv/popular', ['page' => $page]);
    }

    public function search(string $query, string $mediaType = 'all', int $page = 1): array
    {
        $endpoint = match ($mediaType) {
            'movie' => 'search/movie',
            'tv' => 'search/tv',
            default => 'search/multi',
        };

        $response = $this->request($endpoint, [
            'query' => $query,
            'page' => $page,
            'include_adult' => 'false',
            'language' => 'en-US',
        ]);

        if ($mediaType === 'all') {
            $response['results'] = array_filter(
                $response['results'] ?? [],
                fn($item) => in_array($item['media_type'] ?? '', ['movie', 'tv'], true)
            );
        } else {
            $response['results'] = array_filter(
                $response['results'] ?? [],
                fn($item) => ($item['media_type'] ?? $mediaType) === $mediaType
            );
        }

        return $response;
    }

    public function getDetail(int $tmdbId, string $mediaType): array
    {
        $endpoint = $mediaType === 'movie' ? "movie/{$tmdbId}" : "tv/{$tmdbId}";
        return $this->request($endpoint, [
            'append_to_response' => 'credits,videos,images',
            'language' => 'en-US',
        ]);
    }

    private function request(string $endpoint, array $queryParams = []): array
    {
        $queryParams['api_key'] = $this->apiKey;

        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        $query = http_build_query($queryParams);
        if ($query !== '') {
            $url .= '?' . $query;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
            ],
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('TMDB API request failed: ' . $error);
        }

        $data = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Invalid JSON response from TMDB');
        }

        if ($status >= 400) {
            $message = $data['status_message'] ?? ('HTTP ' . $status);
            throw new RuntimeException('TMDB API request failed: ' . $message);
        }

        return is_array($data) ? $data : [];
    }

    public function getImageUrl(string $path, string $size = 'w500'): string
    {
        if (empty($path)) {
            return '';
        }
        return "{$this->imageBaseUrl}/{$size}{$path}";
    }

    public function normalizeMovie(array $movie): array
    {
        return [
            'tmdb_id' => $movie['id'],
            'title' => $movie['title'] ?? '',
            'overview' => $movie['overview'] ?? '',
            'release_date' => $movie['release_date'] ?? null,
            'vote_average' => $movie['vote_average'] ?? 0,
            'poster_path' => $movie['poster_path'] ?? null,
            'backdrop_path' => $movie['backdrop_path'] ?? null,
            'genre_ids' => $movie['genre_ids'] ?? [],
        ];
    }

    public function normalizeTV(array $tv): array
    {
        return [
            'tmdb_id' => $tv['id'],
            'title' => $tv['name'] ?? '',
            'overview' => $tv['overview'] ?? '',
            'first_air_date' => $tv['first_air_date'] ?? null,
            'vote_average' => $tv['vote_average'] ?? 0,
            'poster_path' => $tv['poster_path'] ?? null,
            'backdrop_path' => $tv['backdrop_path'] ?? null,
            'genre_ids' => $tv['genre_ids'] ?? [],
        ];
    }

    public function normalizeDetail(array $detail, string $mediaType): array
    {
        $genres = array_map(
            fn($g) => ['id' => $g['id'], 'name' => $g['name']],
            $detail['genres'] ?? []
        );

        $base = [
            'tmdb_id' => $detail['id'],
            'title' => $mediaType === 'movie' ? ($detail['title'] ?? '') : ($detail['name'] ?? ''),
            'overview' => $detail['overview'] ?? '',
            'genres' => $genres,
            'vote_average' => $detail['vote_average'] ?? 0,
            'poster_path' => $detail['poster_path'] ?? null,
            'backdrop_path' => $detail['backdrop_path'] ?? null,
        ];

        if ($mediaType === 'movie') {
            $base['release_date'] = $detail['release_date'] ?? null;
            $base['runtime'] = $detail['runtime'] ?? null;
        } else {
            $base['first_air_date'] = $detail['first_air_date'] ?? null;
            $base['number_of_seasons'] = $detail['number_of_seasons'] ?? null;
            $base['number_of_episodes'] = $detail['number_of_episodes'] ?? null;
        }

        return $base;
    }

    public function normalizeSearchResults(array $results, string $mediaType = 'all'): array
    {
        return array_map(function ($item) use ($mediaType) {
            $type = $item['media_type'] ?? $mediaType;
            $normalized = $type === 'movie'
                ? $this->normalizeMovie($item)
                : $this->normalizeTV($item);
            $normalized['media_type'] = $type === 'movie' ? 'movie' : 'tv';
            return $normalized;
        }, $results);
    }
}
