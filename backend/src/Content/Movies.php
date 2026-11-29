<?php

namespace PopCorner\Content;

use PopCorner\TMDB\Client;

class Movies
{
    public static function handle(): void
    {
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'METHOD_NOT_ALLOWED',
                    'message' => 'Only GET method allowed',
                ],
            ]);
            return;
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));

        try {
            $tmdb = new Client();
            $response = $tmdb->getPopularMovies($page);

            $movies = array_map([$tmdb, 'normalizeMovie'], $response['results'] ?? []);
            $movies = array_slice($movies, 0, $limit);

            echo json_encode([
                'success' => true,
                'data' => $movies,
                'meta' => [
                    'page' => (int)($response['page'] ?? $page),
                    'limit' => $limit,
                    'total_pages' => (int)($response['total_pages'] ?? 0),
                    'total_results' => (int)($response['total_results'] ?? 0),
                ],
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Failed to fetch movies',
                ],
            ]);
        }
    }
}