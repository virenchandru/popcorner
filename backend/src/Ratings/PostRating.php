<?php

namespace PopCorner\Ratings;

use PopCorner\Database\Connection;
use function PopCorner\Auth\requireAuth;

class PostRating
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
        $rating = (int)($input['rating'] ?? 0);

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

        if ($rating < 1 || $rating > 10) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Rating must be between 1 and 10',
                ],
            ]);
            return;
        }

        $db = Connection::getInstance();

        try {
            $db->execute(
                'INSERT INTO ratings (user_id, tmdb_id, media_type, rating) VALUES (?, ?, ?, ?)
                 ON CONFLICT (user_id, tmdb_id, media_type) DO UPDATE SET rating = EXCLUDED.rating, updated_at = NOW()',
                [$userId, $tmdbId, $mediaType, $rating]
            );

            $result = $db->fetchOne(
                'SELECT rating, created_at, updated_at FROM ratings WHERE user_id = ? AND tmdb_id = ? AND media_type = ?',
                [$userId, $tmdbId, $mediaType]
            );

            echo json_encode([
                'success' => true,
                'data' => [
                    'rating' => (int)$result['rating'],
                    'created_at' => $result['created_at'],
                    'updated_at' => $result['updated_at'],
                ],
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Failed to save rating',
                ],
            ]);
        }
    }
}