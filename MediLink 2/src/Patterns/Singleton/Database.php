<?php

namespace App\Patterns\Singleton;

use PDO;
use PDOException;

/**
 * SINGLETON PATTERN
 *
 * The whole application must share exactly one PDO connection: opening a
 * fresh connection per request/page is fine, but opening one per class that
 * happens to need the database (a common bug in hand-rolled PHP apps) wastes
 * connections and makes transactions span code paths impossible to reason
 * about. Database::getInstance() guarantees a single, lazily-created
 * connection for the life of the request.
 */
final class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    private function __construct()
    {
        try {
            $this->connection = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            // Never leak DSN/credentials in the error shown to the client.
            error_log('MediLink DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('Database connection failed. Check config/config.php and that MySQL is running.');
        }
    }

    // Block clone and unserialize so a second instance can't be produced.
    private function __clone() {}
    public function __wakeup()
    {
        throw new \Exception('Cannot unserialize a singleton.');
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->connection;
    }
}
