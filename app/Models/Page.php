<?php
declare(strict_types=1);

class Page
{
    public static function findBySlug(string $slug): ?array
    {
        $t = Database::table('pages');
        return Database::fetch("SELECT * FROM `$t` WHERE slug = ? AND status = 1", [$slug]);
    }

    public static function all(): array
    {
        $t = Database::table('pages');
        return Database::fetchAll("SELECT * FROM `$t` ORDER BY title ASC");
    }

    public static function save(array $data, ?int $id = null): int
    {
        if ($id) {
            Database::update('pages', $data, 'id = :wid', ['wid' => $id]);
            return $id;
        }
        return Database::insert('pages', $data);
    }
}
