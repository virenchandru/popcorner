<?php

namespace PopCorner\Auth;

use function PopCorner\Auth\startSession;
use function PopCorner\Auth\destroySession;

class Logout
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

        startSession();
        destroySession();

        echo json_encode(['success' => true]);
    }
}