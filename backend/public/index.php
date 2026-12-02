<?php

/**
 * PopCorner Backend - Front Controller
 * Routes all /api/* requests to appropriate handlers
 */

require_once __DIR__ . '/../bootstrap.php';

// Load environment variables from .env file
$envPath = __DIR__ . '/../.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (strpos($value, '#') !== false) {
                $value = trim(substr($value, 0, strpos($value, '#')));
            }
            $value = trim($value, '"\'');
            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

// CORS headers for local development
$allowedOrigin = $_ENV['FRONTEND_ORIGIN'] ?? 'http://localhost:8000';
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, [$allowedOrigin, 'http://localhost:3000'], true)) {
    header("Access-Control-Allow-Origin: $origin");
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Parse PATH_INFO for /api/*
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$path = parse_url($requestUri, PHP_URL_PATH);
$basePath = '/api';

if (strpos($path, $basePath) !== 0) {
    http_response_code(404);
    echo jsonResponse(null, 404, 'NOT_FOUND', 'Endpoint not found');
    exit;
}

$endpoint = substr($path, strlen($basePath));
$endpoint = parse_url($endpoint, PHP_URL_PATH); // Remove query string
$endpoint = trim($endpoint, '/');

$method = $_SERVER['REQUEST_METHOD'];

try {
    routeRequest($method, $endpoint);
} catch (Throwable $e) {
    error_log('Unhandled error: ' . $e->getMessage());
    $appDebug = filter_var($_ENV['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => [
            'code' => 'SERVER_ERROR',
            'message' => $appDebug ? ('Internal server error: ' . $e->getMessage()) : 'Internal server error',
        ],
    ]);
}

/**
 * Route the request to the appropriate handler
 */
function routeRequest(string $method, string $endpoint): void
{
    $routes = [
        // Auth endpoints
        'POST /register' => [\PopCorner\Auth\Register::class, 'handle'],
        'POST /login' => [\PopCorner\Auth\Login::class, 'handle'],
        'POST /logout' => [\PopCorner\Auth\Logout::class, 'handle'],
        'GET /profile' => [\PopCorner\Auth\Profile::class, 'handle'],

        // Content endpoints
        'GET /movies' => [\PopCorner\Content\Movies::class, 'handle'],
        'GET /tv' => [\PopCorner\Content\TV::class, 'handle'],
        'GET /search' => [\PopCorner\Content\Search::class, 'handle'],
        'GET /detail' => [\PopCorner\Content\Detail::class, 'handle'],

        // Ratings endpoints
        'GET /ratings' => [\PopCorner\Ratings\GetRating::class, 'handle'],
        'POST /ratings' => [\PopCorner\Ratings\PostRating::class, 'handle'],
        'DELETE /ratings' => [\PopCorner\Ratings\DeleteRating::class, 'handle'],

        // Reviews endpoints
        'GET /reviews' => [\PopCorner\Reviews\GetReviews::class, 'handle'],
        'POST /reviews' => [\PopCorner\Reviews\PostReview::class, 'handle'],
        'DELETE /reviews' => [\PopCorner\Reviews\DeleteReview::class, 'handle'],

        // Watchlist endpoints (optional)
        'GET /watchlist' => [\PopCorner\Watchlist\GetWatchlist::class, 'handle'],
        'POST /watchlist' => [\PopCorner\Watchlist\PostWatchlist::class, 'handle'],
        'DELETE /watchlist' => [\PopCorner\Watchlist\DeleteWatchlist::class, 'handle'],
    ];

    $routeKey = "$method /$endpoint";

    if (!isset($routes[$routeKey])) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => 'NOT_FOUND',
                'message' => "Endpoint '$routeKey' not found",
            ],
        ]);
        return;
    }

    $handler = $routes[$routeKey];
    $handler[0]::{$handler[1]}();
}

/**
 * JSON response helper
 */
function jsonResponse(mixed $data = null, int $status = 200, string $errorCode = '', string $errorMessage = ''): string
{
    http_response_code($status);

    if ($status >= 400) {
        return json_encode([
            'success' => false,
            'error' => [
                'code' => $errorCode ?: 'ERROR',
                'message' => $errorMessage,
            ],
        ]);
    }

    return json_encode([
        'success' => true,
        'data' => $data,
    ]);
}