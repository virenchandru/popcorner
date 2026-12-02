<?php

namespace PopCorner\Database;

use PgSql\Connection as PgConnection;
use RuntimeException;
use Throwable;

class Connection
{
    private static ?self $instance = null;
    private PgConnection $conn;

    private function __construct(array $config)
    {
        $host = $config['host'] ?? 'localhost';
        $port = $config['port'] ?? '5432';
        $dbname = $config['dbname'] ?? 'popcorner';
        $user = $config['user'] ?? 'postgres';
        $password = $config['password'] ?? 'postgres';

        $connStr = sprintf(
            'host=%s port=%s dbname=%s user=%s password=%s',
            $this->escapeConnStr((string) $host),
            $this->escapeConnStr((string) $port),
            $this->escapeConnStr((string) $dbname),
            $this->escapeConnStr((string) $user),
            $this->escapeConnStr((string) $password)
        );

        $conn = pg_connect($connStr);
        if ($conn === false) {
            throw new RuntimeException('Database connection failed');
        }

        $this->conn = $conn;
    }

    public static function getInstance(array $config = []): self
    {
        if (self::$instance === null) {
            if (empty($config)) {
                $config = require __DIR__ . '/../../config/database.php';
            }
            self::$instance = new self($config);
        }

        return self::$instance;
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $result = $this->query($sql, $params);
        $row = pg_fetch_assoc($result);
        return $row === false ? null : $row;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $result = $this->query($sql, $params);
        $rows = pg_fetch_all($result);
        return $rows === false ? [] : $rows;
    }

    public function execute(string $sql, array $params = []): int
    {
        $result = $this->query($sql, $params);
        return pg_affected_rows($result);
    }

    public function exec(string $sql): void
    {
        $result = pg_query($this->conn, $sql);
        if ($result === false) {
            throw new RuntimeException('Database query failed: ' . pg_last_error($this->conn));
        }
    }

    public function lastInsertId(?string $name = null): string
    {
        if ($name !== null && $name !== '') {
            $result = pg_query_params($this->conn, 'SELECT CURRVAL($1) AS id', [$name]);
        } else {
            $result = pg_query($this->conn, 'SELECT LASTVAL() AS id');
        }

        if ($result === false) {
            throw new RuntimeException('Failed to get last insert id: ' . pg_last_error($this->conn));
        }

        $row = pg_fetch_assoc($result);
        if ($row === false || !isset($row['id'])) {
            return '';
        }

        return (string) $row['id'];
    }

    public function beginTransaction(): bool
    {
        $result = pg_query($this->conn, 'BEGIN');
        return $result !== false;
    }

    public function commit(): bool
    {
        $result = pg_query($this->conn, 'COMMIT');
        return $result !== false;
    }

    public function rollBack(): bool
    {
        $result = pg_query($this->conn, 'ROLLBACK');
        return $result !== false;
    }

    public function transaction(callable $callback)
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function getConnection(): PgConnection
    {
        return $this->conn;
    }

    private function query(string $sql, array $params = [])
    {
        $sql = $this->convertPlaceholders($sql);
        $params = array_values($params);

        $result = pg_query_params($this->conn, $sql, $params);
        if ($result === false) {
            throw new RuntimeException('Database query failed: ' . pg_last_error($this->conn));
        }

        return $result;
    }

    private function convertPlaceholders(string $sql): string
    {
        $index = 0;
        $converted = preg_replace_callback('/\?/', function () use (&$index): string {
            $index++;
            return '$' . $index;
        }, $sql);

        return $converted ?? $sql;
    }

    private function escapeConnStr(string $value): string
    {
        if ($value === '' || preg_match('/[\s\'\\\\]/', $value)) {
            return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $value) . "'";
        }

        return $value;
    }

    private function __clone() {}

    public function __wakeup(): void
    {
        throw new RuntimeException('Cannot unserialize singleton');
    }
}
