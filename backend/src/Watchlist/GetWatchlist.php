<?php

namespace PopCorner\Watchlist;

use PopCorner\Database\Connection;
use PopCorner\TMDB\Client;
use function PopCorner\Auth\requireAuth;

class GetWatchlist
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

        $userId = requireAuth();

        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $db = Connection::getInstance();

        $totalResult = $db->fetchOne(
            'SELECT COUNT(*) as total FROM watchlists WHERE user_id = ?',
            [$userId]
        );
        $total = (int)($totalResult['total'] ?? 0);
        $totalPages = (int)ceil($total / $limit);

        $items = $db->fetchAll(
            'SELECT tmdb_id, media_type, created_at FROM watchlists WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$userId, $limit, $offset]
        );

        if (empty($items)) {
            echo json_encode([
                'success' => true,
                'data' => [],
                'meta' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total_pages' => 0,
                    'total_results' => 0,
                ],
            ]);
            return;
        }

        $tmdb = new Client();
        $enriched = [];

        foreach ($items as $item) {
            try {
                $detail = $tmdb->getDetail($item['tmdb_id'], $item['media_type']);
                $normalized = $item['media_type'] === 'movie'
                    ? $tmdb->normalizeMovie($detail)
                    : $tmdb->normalizeTV($detail);

                $enriched[] = [
                    'tmdb_id' => (int)$item['tmdb_id'],
                    'media_type' => $item['media_type'],
                    'title' => $normalized['title'],
                    'poster_path' => $normalized['poster_path'],
                    'added_at' => $item['created_at'],
                ];
            } catch (\Throwable $e) {
                // Skip items that fail to fetch from TMDB
                continue;
            }
        }

        echo json_encode([
            'success' => true,
            'data' => $enriched,
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total_pages' => $totalPages,
                'total_results' => $total,
            ],
        ]);
    }
}