<?php

namespace PopCorner\Reviews;

use PopCorner\Database\Connection;
use function PopCorner\Auth\requireAuth;

class PostReview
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
        $content = trim($input['content'] ?? '');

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

        if (empty($content)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Review content cannot be empty',
                ],
            ]);
            return;
        }

        if (strlen($content) > 5000) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Review content must not exceed 5000 characters',
                ],
            ]);
            return;
        }

        $db = Connection::getInstance();

        try {
            $db->execute(
                'INSERT INTO reviews (user_id, tmdb_id, media_type, content) VALUES (?, ?, ?, ?)
                 ON CONFLICT (user_id, tmdb_id, media_type) DO UPDATE SET content = EXCLUDED.content, updated_at = NOW()',
                [$userId, $tmdbId, $mediaType, $content]
            );

            $result = $db->fetchOne(
                'SELECT id, content, created_at, updated_at FROM reviews WHERE user_id = ? AND tmdb_id = ? AND media_type = ?',
                [$userId, $tmdbId, $mediaType]
            );

            echo json_encode([
                'success' => true,
                'data' => [
                    'id' => (int)$result['id'],
                    'content' => $result['content'],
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
                    'message' => 'Failed to save review',
                ],
            ]);
        }
    }
}