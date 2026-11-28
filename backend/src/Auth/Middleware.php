<?php

namespace PopCorner\Auth;

use PopCorner\Database\Connection;

function requireAuth(): int
{
    $sessionConfig = require __DIR__ . '/../../config/session.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => $sessionConfig['lifetime'],
            'path' => '/',
            'domain' => '',
            'secure' => $sessionConfig['secure'],
            'httponly' => $sessionConfig['httponly'],
            'samesite' => $sessionConfig['samesite'],
        ]);
        session_name($sessionConfig['name']);
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => 'UNAUTHORIZED',
                'message' => 'Authentication required',
            ],
        ]);
        exit;
    }

    $db = Connection::getInstance();
    $user = $db->fetchOne('SELECT id FROM users WHERE id = ?', [$_SESSION['user_id']]);

    if (!$user) {
        session_destroy();
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => 'UNAUTHORIZED',
                'message' => 'Invalid session',
            ],
        ]);
        exit;
    }

    return (int)$_SESSION['user_id'];
}

function getCurrentUserId(): ?int
{
    $sessionConfig = require __DIR__ . '/../../config/session.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => $sessionConfig['lifetime'],
            'path' => '/',
            'domain' => '',
            'secure' => $sessionConfig['secure'],
            'httponly' => $sessionConfig['httponly'],
            'samesite' => $sessionConfig['samesite'],
        ]);
        session_name($sessionConfig['name']);
        session_start();
    }

    return $_SESSION['user_id'] ?? null;
}

function startSession(): void
{
    $sessionConfig = require __DIR__ . '/../../config/session.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => $sessionConfig['lifetime'],
            'path' => '/',
            'domain' => '',
            'secure' => $sessionConfig['secure'],
            'httponly' => $sessionConfig['httponly'],
            'samesite' => $sessionConfig['samesite'],
        ]);
        session_name($sessionConfig['name']);
        session_start();
    }
}

function destroySession(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        $_SESSION = [];
        session_destroy();
    }
}