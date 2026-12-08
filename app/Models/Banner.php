<?php
declare(strict_types=1);

class Banner
{
    public static function active(): array
    {
        $t = Database::table('banners');
        return Database::fetchAll("SELECT * FROM `$t` WHERE status = 1 ORDER BY sort_order ASC, id ASC");
    }

    public static function all(): array
    {
        $t = Database::table('banners');
        return Database::fetchAll("SELECT * FROM `$t` ORDER BY sort_order ASC, id ASC");
    }

    public static function save(array $data, ?int $id = null): int
    {
        if ($id) {
            Database::update('banners', $data, 'id = :wid', ['wid' => $id]);
            return $id;
        }
        return Database::insert('banners', $data);
    }

    public static function delete(int $id): void
    {
        Database::delete('banners', 'id = ?', [$id]);
    }
}
