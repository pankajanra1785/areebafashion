<?php
declare(strict_types=1);

class User
{
    public static function find(int $id): ?array
    {
        $t = Database::table('users');
        return Database::fetch("SELECT * FROM `$t` WHERE id = ?", [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        $t = Database::table('users');
        return Database::fetch("SELECT * FROM `$t` WHERE email = ?", [$email]);
    }

    public static function create(array $data): int
    {
        if (isset($data['password']) && !str_starts_with($data['password'], '$2y$')) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        return Database::insert('users', $data);
    }

    public static function randomPassword(int $length = 10): string
    {
        $length = max(8, min(32, $length));
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }
        return $out;
    }

    public static function verify(string $email, string $password): ?array
    {
        $user = self::findByEmail($email);
        if (!$user || !(int) $user['status']) {
            return null;
        }
        if (!password_verify($password, $user['password'])) {
            return null;
        }
        return $user;
    }

    public static function customers(): array
    {
        $t = Database::table('users');
        return Database::fetchAll("SELECT * FROM `$t` WHERE role = 'customer' ORDER BY id DESC");
    }

    /** Admin panel users (admin / shop_manager / staff) — not storefront customers. */
    public static function team(): array
    {
        $t = Database::table('users');
        return Database::fetchAll(
            "SELECT id, name, email, phone, role, status, created_at FROM `$t`
             WHERE role IN ('admin','shop_manager','staff')
             ORDER BY FIELD(role,'admin','shop_manager','staff'), id DESC"
        );
    }

    public static function update(int $id, array $data): void
    {
        if (isset($data['password'])) {
            $pass = (string) $data['password'];
            if ($pass === '') {
                unset($data['password']);
            } elseif (!str_starts_with($pass, '$2y$')) {
                $data['password'] = password_hash($pass, PASSWORD_DEFAULT);
            }
        }
        if ($data === []) {
            return;
        }
        Database::update('users', $data, 'id = :wid', ['wid' => $id]);
    }

    public static function all(): array
    {
        $t = Database::table('users');
        return Database::fetchAll("SELECT id, name, email, phone, role, status, created_at FROM `$t` ORDER BY id DESC");
    }
}
