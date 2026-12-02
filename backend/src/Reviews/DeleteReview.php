<?php

namespace PopCorner\Reviews;

use PopCorner\Database\Connection;
use function PopCorner\Auth\requireAuth;

class DeleteReview
{
    public static function handle(): void
    {
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'METHOD_NOT_ALLOWED',
                    'message' => 'Only DELETE method allowed',
                ],
            ]);
            return;
        }

        $userId = requireAuth();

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

        if (!in_array($mediaType, ['movie', 'tv'], true)) {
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
            $deleted = $db->execute(
                'DELETE FROM reviews WHERE user_id = ? AND tmdb_id = ? AND media_type = ?',
                [$userId, $tmdbId, $mediaType]
            );

            if ($deleted === 0) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'error' => [
                        'code' => 'NOT_FOUND',
                        'message' => 'Review not found',
                    ],
                ]);
                return;
            }

            echo json_encode(['success' => true]);
        } catch (\Throwable $e) {
            error_log('DeleteReview error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Failed to delete review',
                ],
            ]);
        }
    }
}
