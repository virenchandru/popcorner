<?php

namespace PopCorner\Reviews;

use PopCorner\Database\Connection;

class GetReviews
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
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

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

        $totalResult = $db->fetchOne(
            'SELECT COUNT(*) as total FROM reviews WHERE tmdb_id = ? AND media_type = ?',
            [$tmdbId, $mediaType]
        );
        $total = (int)($totalResult['total'] ?? 0);
        $totalPages = (int)ceil($total / $limit);

        $reviews = $db->fetchAll(
            'SELECT r.id, r.user_id, u.username, r.content, r.created_at, r.updated_at, rt.rating
             FROM reviews r
             JOIN users u ON r.user_id = u.id
             LEFT JOIN ratings rt ON rt.user_id = r.user_id AND rt.tmdb_id = r.tmdb_id AND rt.media_type = r.media_type
             WHERE r.tmdb_id = ? AND r.media_type = ?
             ORDER BY r.created_at DESC
             LIMIT ? OFFSET ?',
            [$tmdbId, $mediaType, $limit, $offset]
        );

        $data = array_map(function ($review) {
            return [
                'id' => (int)$review['id'],
                'user_id' => (int)$review['user_id'],
                'username' => $review['username'],
                'content' => $review['content'],
                'rating' => $review['rating'] !== null ? (int)$review['rating'] : null,
                'created_at' => $review['created_at'],
                'updated_at' => $review['updated_at'],
            ];
        }, $reviews);

        echo json_encode([
            'success' => true,
            'data' => $data,
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => $totalPages,
                'total_results' => $total,
            ],
        ]);
    }
}