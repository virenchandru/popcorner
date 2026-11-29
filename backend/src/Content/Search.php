<?php

namespace PopCorner\Content;

use PopCorner\TMDB\Client;

class Search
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

        $query = trim($_GET['q'] ?? '');
        $mediaType = $_GET['media_type'] ?? 'all';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));

        if (empty($query)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Query parameter "q" is required',
                ],
            ]);
            return;
        }

        if (!in_array($mediaType, ['movie', 'tv', 'all'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Invalid media_type. Must be movie, tv, or all',
                ],
            ]);
            return;
        }

        try {
            $tmdb = new Client();
            $response = $tmdb->search($query, $mediaType, $page);

            $results = $tmdb->normalizeSearchResults($response['results'] ?? [], $mediaType);
            $results = array_slice($results, 0, $limit);

            echo json_encode([
                'success' => true,
                'data' => $results,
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
                    'message' => 'Search failed',
                ],
            ]);
        }
    }
}