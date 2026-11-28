<?php

namespace PopCorner\Ratings;

use PopCorner\Database\Connection;
use function PopCorner\Auth\getCurrentUserId;

class GetRating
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

        $db = Connection::getInstance();

        $aggregate = $db->fetchOne(
            'SELECT AVG(rating)::numeric(3,1) as avg_rating, COUNT(*) as total_ratings FROM ratings WHERE tmdb_id = ? AND media_type = ?',
            [$tmdbId, $mediaType]
        );

        $userId = getCurrentUserId();
        $userRating = null;

        if ($userId) {
            $rating = $db->fetchOne(
                'SELECT rating FROM ratings WHERE user_id = ? AND tmdb_id = ? AND media_type = ?',
                [$userId, $tmdbId, $mediaType]
            );
            if ($rating) {
                $userRating = (int)$rating['rating'];
            }
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'avg_rating' => $aggregate['avg_rating'] ? (float)$aggregate['avg_rating'] : null,
                'total_ratings' => (int)($aggregate['total_ratings'] ?? 0),
                'user_rating' => $userRating,
            ],
        ]);
    }
}