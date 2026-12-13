<?php
declare(strict_types=1);

final class Db
{
    private PDO $connection;

    public function __construct()
    {
        $host = getenv('RAKURS_DB_HOST') ?: '127.0.0.1';
        $port = getenv('RAKURS_DB_PORT') ?: '3306';
        $database = getenv('RAKURS_DB_NAME') ?: 'rakurs_studio';
        $user = getenv('RAKURS_DB_USER');
        $password = getenv('RAKURS_DB_PASSWORD');

        if ($user === false || $user === '' || $password === false) {
            throw new RuntimeException('Укажите параметры пользователя базы данных.');
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
        $this->connection = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $this->connection->exec("SET time_zone = '+00:00'");
    }

    public function execute(string $sql, array $parameters = []): int
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->rowCount();
    }

    public function insertId(): int
    {
        return (int) $this->connection->lastInsertId();
    }

    public function transaction(callable $work): mixed
    {
        $this->connection->beginTransaction();

        try {
            $result = $work();
            $this->connection->commit();

            return $result;
        } catch (Throwable $error) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $error;
        }
    }

    public function query(string $sql, array $parameters = []): array
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }
}

