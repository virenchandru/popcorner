<?php

namespace PopCorner\Auth;

use PopCorner\Database\Connection;

class Register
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

        $username = trim($input['username'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $passwordConfirm = $input['password_confirm'] ?? '';

        $errors = [];

        if (empty($username)) {
            $errors[] = 'Username is required';
        } elseif (strlen($username) > 50) {
            $errors[] = 'Username must not exceed 50 characters';
        }

        if (empty($email)) {
            $errors[] = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        } elseif (strlen($email) > 255) {
            $errors[] = 'Email must not exceed 255 characters';
        }

        if (empty($password)) {
            $errors[] = 'Password is required';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters';
        }

        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match';
        }

        if (!empty($errors)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => implode('; ', $errors),
                ],
            ]);
            return;
        }

        $db = Connection::getInstance();

        $existing = $db->fetchOne('SELECT id FROM users WHERE email = ?', [$email]);
        if ($existing) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'CONFLICT',
                    'message' => 'Email already registered',
                ],
            ]);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $db->execute(
                'INSERT INTO users (username, email, password) VALUES (?, ?, ?)',
                [$username, $email, $passwordHash]
            );

            $userId = $db->lastInsertId('users_id_seq');
            $user = $db->fetchOne('SELECT id, username, email, created_at FROM users WHERE id = ?', [$userId]);

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'data' => [
                    'id' => (int)$user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'created_at' => $user['created_at'],
                ],
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => 'Registration failed',
                ],
            ]);
        }
    }
}