<?php

namespace PopCorner\Content;

use PopCorner\TMDB\Client;

class Detail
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

        $tmdbId = (int)($_GET['tmdb_id'] ?? 0);
        $mediaType = $_GET['media_type'] ?? '';

        if ($tmdbId <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'tmdb_id is required and must be a positive integer',
                ],
            ]);
            return;
        }

        if (!in_array($mediaType, ['movie', 'tv'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'media_type is required and must be movie or tv',
                ],
            ]);
            return;
        }

        try {
            $tmdb = new Client();
            $detail = $tmdb->getDetail($tmdbId, $mediaType);
            $normalized = $tmdb->normalizeDetail($detail, $mediaType);

            echo json_encode([
                'success' => true,
                'data' => $normalized,
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Failed to fetch detail',
                ],
            ]);
        }
    }
}