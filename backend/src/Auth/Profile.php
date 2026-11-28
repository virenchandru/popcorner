<?php

namespace PopCorner\Auth;

use PopCorner\Database\Connection;
use function PopCorner\Auth\requireAuth;

class Profile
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

        $db = Connection::getInstance();
        $user = $db->fetchOne('SELECT id, username, email, created_at FROM users WHERE id = ?', [$userId]);

        if (!$user) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'User not found',
                ],
            ]);
            return;
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'id' => (int)$user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'created_at' => $user['created_at'],
            ],
        ]);
    }
}