<?php
declare(strict_types=1);

class Coupon
{
    public static function findByCode(string $code): ?array
    {
        $t = Database::table('coupons');
        return Database::fetch("SELECT * FROM `$t` WHERE code = ?", [strtoupper(trim($code))]);
    }

    public static function validate(string $code, float $subtotal): ?array
    {
        $coupon = self::findByCode($code);
        if (!$coupon || !(int) $coupon['status']) {
            return null;
        }
        if ($coupon['starts_at'] && strtotime($coupon['starts_at']) > time()) {
            return null;
        }
        if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
            return null;
        }
        if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            return null;
        }
        if ($subtotal < (float) $coupon['min_order']) {
            return null;
        }
        return $coupon;
    }

    public static function discountAmount(array $coupon, float $subtotal): float
    {
        if ($coupon['type'] === 'percent') {
            return round($subtotal * ((float) $coupon['value'] / 100), 2);
        }
        return min($subtotal, (float) $coupon['value']);
    }

    public static function all(): array
    {
        $t = Database::table('coupons');
        return Database::fetchAll("SELECT * FROM `$t` ORDER BY id DESC");
    }

    public static function save(array $data, ?int $id = null): int
    {
        $data['code'] = strtoupper($data['code']);
        if ($id) {
            Database::update('coupons', $data, 'id = :wid', ['wid' => $id]);
            return $id;
        }
        return Database::insert('coupons', $data);
    }

    public static function incrementUse(int $id): void
    {
        $t = Database::table('coupons');
        Database::query("UPDATE `$t` SET used_count = used_count + 1 WHERE id = ?", [$id]);
    }

    /**
     * Active coupons for storefront with eligibility vs current bag subtotal.
     * @return list<array{coupon:array,eligible:bool,reason:?string,save:float,label:string}>
     */
    public static function offersForCart(float $subtotal, ?string $appliedCode = null): array
    {
        $t = Database::table('coupons');
        $rows = Database::fetchAll(
            "SELECT * FROM `$t` WHERE status = 1
             AND (starts_at IS NULL OR starts_at <= NOW())
             AND (expires_at IS NULL OR expires_at >= NOW())
             ORDER BY min_order ASC, id ASC"
        );
        $out = [];
        $applied = $appliedCode ? strtoupper(trim($appliedCode)) : null;
        foreach ($rows as $c) {
            if ($c['usage_limit'] !== null && (int) $c['used_count'] >= (int) $c['usage_limit']) {
                continue;
            }
            $min = (float) $c['min_order'];
            $eligible = $subtotal >= $min;
            $save = $eligible ? self::discountAmount($c, $subtotal) : self::discountAmount($c, max($subtotal, $min));
            $label = $c['type'] === 'percent'
                ? ((int) $c['value']) . '% OFF'
                : money((float) $c['value']) . ' OFF';
            $reason = null;
            if (!$eligible) {
                $need = max(0, $min - $subtotal);
                $reason = 'Add ' . money($need) . ' more (min order ' . money($min) . ')';
            }
            $out[] = [
                'coupon' => $c,
                'code' => (string) $c['code'],
                'eligible' => $eligible,
                'reason' => $reason,
                'save' => $save,
                'label' => $label,
                'applied' => $applied === strtoupper((string) $c['code']),
                'min_order' => $min,
            ];
        }
        return $out;
    }
}
