<?php

/**
 * PopCorner Database Migration Runner
 *
 * Usage: php migrate.php
 *
 * This script reads the SQL migration file and executes it against the database.
 */

require_once __DIR__ . '/vendor/autoload.php';

// Load environment variables from .env file
$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            // Remove inline comments
            if (strpos($value, '#') !== false) {
                $value = trim(substr($value, 0, strpos($value, '#')));
            }
            // Remove surrounding quotes
            $value = trim($value, '"\'');
            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

use PopCorner\Database\Connection;

try {
    echo "Connecting to database...\n";
    $db = Connection::getInstance();

    echo "Reading migration file...\n";
    $sql = file_get_contents(__DIR__ . '/migrations/001_create_tables.sql');

    if ($sql === false) {
        throw new RuntimeException('Failed to read migration file');
    }

    echo "Executing migration...\n";

    // Split by semicolon but be careful with function definitions
    $statements = [];
    $current = '';
    $inFunction = false;
    $lines = explode("\n", $sql);

    foreach ($lines as $line) {
        $trimmed = trim($line);

        // Skip comments
        if (str_starts_with($trimmed, '--')) {
            continue;
        }

        $current .= $line . "\n";

        // Check for function start
        if (strpos($trimmed, 'CREATE OR REPLACE FUNCTION') !== false ||
            strpos($trimmed, 'CREATE FUNCTION') !== false) {
            $inFunction = true;
        }

        // Check for function end
        if ($inFunction && strpos($trimmed, '$$ language') !== false) {
            $inFunction = false;
            $statements[] = $current;
            $current = '';
            continue;
        }

        // If not in function, split by semicolon
        if (!$inFunction && str_ends_with($trimmed, ';')) {
            $statements[] = $current;
            $current = '';
        }
    }

    // Add any remaining
    if (trim($current) !== '') {
        $statements[] = $current;
    }

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement === '') continue;

        try {
            $db->getPdo()->exec($statement);
            echo "  ✓ Executed: " . substr($statement, 0, 60) . (strlen($statement) > 60 ? '...' : '') . "\n";
        } catch (PDOException $e) {
            // Check if it's a "already exists" error which is OK
            $errorCode = $e->getCode();
            $errorMsg = $e->getMessage();

            if (strpos($errorMsg, 'already exists') !== false ||
                strpos($errorMsg, 'duplicate') !== false ||
                $errorCode === '42P07') { // duplicate_table
                echo "  ⊙ Skipped (already exists): " . substr($statement, 0, 60) . "...\n";
            } else {
                throw $e;
            }
        }
    }

    echo "\n✓ Migration completed successfully!\n";

} catch (Throwable $e) {
    echo "\n✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}