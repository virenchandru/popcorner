<?php

return [
    'name' => $_ENV['SESSION_NAME'] ?? 'popcorner_session',
    'lifetime' => (int)($_ENV['SESSION_LIFETIME'] ?? 7200),
    'secure' => filter_var($_ENV['SESSION_SECURE'] ?? 'false', FILTER_VALIDATE_BOOLEAN),
    'httponly' => filter_var($_ENV['SESSION_HTTPONLY'] ?? 'true', FILTER_VALIDATE_BOOLEAN),
    'samesite' => $_ENV['SESSION_SAMESITE'] ?? 'Lax',
];