<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $pdo = null;
    private static string $prefix = 'af_';

    public static function setPdo(PDO $pdo, string $prefix = 'af_'): void
    {
        self::$pdo = $pdo;
        self::$prefix = $prefix;
    }

    public static function pdo(): PDO
    {
        if (!self::$pdo) {
            throw new RuntimeException('Database not connected.');
        }
        return self::$pdo;
    }

    public static function prefix(): string
    {
        return self::$prefix;
    }

    public static function table(string $name): string
    {
        return self::$prefix . $name;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row ?: null;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $placeholders = array_map(fn($c) => ':' . $c, $cols);
        $sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            self::table($table),
            implode('`,`', $cols),
            implode(',', $placeholders)
        );
        self::query($sql, $data);
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        foreach (array_keys($data) as $col) {
            $sets[] = "`$col` = :$col";
        }
        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE %s',
            self::table($table),
            implode(', ', $sets),
            $where
        );
        $stmt = self::query($sql, array_merge($data, $whereParams));
        return $stmt->rowCount();
    }

    public static function delete(string $table, string $where, array $params = []): int
    {
        $sql = sprintf('DELETE FROM `%s` WHERE %s', self::table($table), $where);
        return self::query($sql, $params)->rowCount();
    }
}
