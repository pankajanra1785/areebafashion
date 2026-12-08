<?php
declare(strict_types=1);

class Order
{
    public static function create(array $order, array $items): int
    {
        $orderId = Database::insert('orders', $order);
        foreach ($items as $item) {
            $item['order_id'] = $orderId;
            Database::insert('order_items', $item);
            if (!empty($item['product_id'])) {
                $t = Database::table('products');
                Database::query(
                    "UPDATE `$t` SET stock = GREATEST(stock - ?, 0) WHERE id = ?",
                    [(int) $item['qty'], (int) $item['product_id']]
                );
            }
        }
        Database::insert('order_status_logs', [
            'order_id' => $orderId,
            'status' => $order['status'] ?? 'pending',
            'note' => 'Order placed',
            'created_by' => $order['user_id'] ?? null,
        ]);
        return $orderId;
    }

    public static function find(int $id): ?array
    {
        $t = Database::table('orders');
        return Database::fetch("SELECT * FROM `$t` WHERE id = ?", [$id]);
    }

    public static function findByNumber(string $number): ?array
    {
        $t = Database::table('orders');
        return Database::fetch("SELECT * FROM `$t` WHERE order_number = ?", [$number]);
    }

    public static function items(int $orderId): array
    {
        $t = Database::table('order_items');
        return Database::fetchAll("SELECT * FROM `$t` WHERE order_id = ?", [$orderId]);
    }

    public static function logs(int $orderId): array
    {
        $t = Database::table('order_status_logs');
        return Database::fetchAll("SELECT * FROM `$t` WHERE order_id = ? ORDER BY id ASC", [$orderId]);
    }

    public static function updateStatus(int $id, string $status, ?string $note = null, ?int $by = null): void
    {
        Database::update('orders', ['status' => $status], 'id = :wid', ['wid' => $id]);
        Database::insert('order_status_logs', [
            'order_id' => $id,
            'status' => $status,
            'note' => $note,
            'created_by' => $by,
        ]);
    }

    public static function all(?string $status = null): array
    {
        $t = Database::table('orders');
        if ($status) {
            return Database::fetchAll("SELECT * FROM `$t` WHERE status = ? ORDER BY id DESC", [$status]);
        }
        return Database::fetchAll("SELECT * FROM `$t` ORDER BY id DESC LIMIT 200");
    }

    public static function forUser(int $userId): array
    {
        $t = Database::table('orders');
        return Database::fetchAll("SELECT * FROM `$t` WHERE user_id = ? ORDER BY id DESC", [$userId]);
    }

    public static function generateNumber(): string
    {
        return 'AF' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }

    public static function stats(): array
    {
        $t = Database::table('orders');
        $today = Database::fetch(
            "SELECT COUNT(*) AS c, COALESCE(SUM(total),0) AS s FROM `$t`
             WHERE DATE(created_at) = CURDATE() AND status NOT IN ('cancelled')"
        );
        $week = Database::fetch(
            "SELECT COUNT(*) AS c, COALESCE(SUM(total),0) AS s FROM `$t`
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status NOT IN ('cancelled')"
        );
        $pending = Database::fetch("SELECT COUNT(*) AS c FROM `$t` WHERE status = 'pending'");
        return [
            'today_orders' => (int) ($today['c'] ?? 0),
            'today_sales' => (float) ($today['s'] ?? 0),
            'week_orders' => (int) ($week['c'] ?? 0),
            'week_sales' => (float) ($week['s'] ?? 0),
            'pending' => (int) ($pending['c'] ?? 0),
        ];
    }
}
