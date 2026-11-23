<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        $dsn = getenv('AGRIGREEN_DSN') ?: '';
        // Older Windows launchers may still export the retired local-file setting.
        if ($dsn === '' || str_starts_with($dsn, 'sqlite:')) {
            $dsn = 'mysql:host=127.0.0.1;port=3306;dbname=agrigreen;charset=utf8mb4';
        }
        if (!str_starts_with($dsn, 'mysql:')) {
            throw new RuntimeException('AgriGreen requiert PDO MySQL.');
        }
        return self::$connection ??= self::connect($dsn);
    }

    public static function connect(string $dsn): PDO
    {
        return new PDO($dsn, getenv('AGRIGREEN_DB_USER') ?: 'root', getenv('AGRIGREEN_DB_PASSWORD') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}

function database(): PDO
{
    return Database::getConnection();
}
