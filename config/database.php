<?php
/**
 * Secure PDO database connection.
 * Usage: $pdo = getDB();  (singleton)
 */

require_once __DIR__ . '/config.php';

if (!defined('PDO_LOADED')) {

    function getDB(): PDO
    {
        static $pdo = null;
        if ($pdo === null) {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT         => false,
            ];
            try {
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if (ENVIRONMENT === 'development') {
                    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
                }
                error_log('DB connection error: ' . $e->getMessage());
                http_response_code(500);
                die('We are experiencing technical difficulties. Please try again later.');
            }
        }
        return $pdo;
    }

    define('PDO_LOADED', true);
}
