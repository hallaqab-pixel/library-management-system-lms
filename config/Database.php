<?php
/**
 * Database Connection Manager
 * Establishes a reusable PDO connection to the MySQL database.
 * Uses prepared statements and exception error handling by default.
 */
class Database
{
    private static ?PDO $connection = null;

    // Default XAMPP local MySQL configuration
    private const DB_HOST = '127.0.0.1';
    private const DB_NAME = 'lms_db';
    private const DB_USER = 'root';
    private const DB_PASS = '';
    private const DB_CHARSET = 'utf8mb4';

    /**
     * Returns the active PDO instance, initializing it on first call.
     *
     * @return PDO
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                self::DB_HOST,
                self::DB_NAME,
                self::DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$connection = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
            } catch (PDOException $e) {
                http_response_code(500);
                die('Database connection failed. Please check config/Database.php and ensure MySQL is running.');
            }
        }

        return self::$connection;
    }
}
