<?php

namespace PopCorner\Watchlist;

use PopCorner\Database\Connection;
use function PopCorner\Auth\requireAuth;

class PostWatchlist
{
    public static function handle(): void
    {
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'METHOD_NOT_ALLOWED',
                    'message' => 'Only POST method allowed',
                ],
            ]);
            return;
        }

        $userId = requireAuth();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Invalid JSON body',
                ],
            ]);
            return;
        }

        $tmdbId = (int)($input['tmdb_id'] ?? 0);
        $mediaType = $input['media_type'] ?? '';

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

        $db = Connection::getInstance();

        try {
            $db->execute(
                'INSERT INTO watchlists (user_id, tmdb_id, media_type) VALUES (?, ?, ?)
                 ON CONFLICT (user_id, tmdb_id, media_type) DO NOTHING',
                [$userId, $tmdbId, $mediaType]
            );

            $result = $db->fetchOne(
                'SELECT tmdb_id, media_type, created_at FROM watchlists WHERE user_id = ? AND tmdb_id = ? AND media_type = ?',
                [$userId, $tmdbId, $mediaType]
            );

            if (!$result) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'CONFLICT',
                        'message' => 'Item already in watchlist',
                    ],
                ]);
                return;
            }

            echo json_encode([
                'success' => true,
                'data' => [
                    'tmdb_id' => (int)$result['tmdb_id'],
                    'media_type' => $result['media_type'],
                    'added_at' => $result['created_at'],
                ],
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Failed to add to watchlist',
                ],
            ]);
        }
    }
}