<?php
declare(strict_types=1);

class Cart
{
    public static function items(): array
    {
        return $_SESSION['cart'] ?? [];
    }

    public static function add(int $productId, int $qty = 1, ?string $size = null, ?string $color = null): void
    {
        $product = Product::find($productId);
        if (!$product || !(int) $product['status']) {
            return;
        }
        $key = $productId . '_' . ($size ?: '') . '_' . ($color ?: '');
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['qty'] += $qty;
        } else {
            $_SESSION['cart'][$key] = [
                'product_id' => $productId,
                'name' => $product['name'],
                'price' => (float) $product['price'],
                'image' => $product['image'],
                'sku' => $product['sku'],
                'size' => $size,
                'color' => $color,
                'qty' => $qty,
            ];
        }
    }

    public static function update(string $key, int $qty): void
    {
        if ($qty <= 0) {
            unset($_SESSION['cart'][$key]);
            return;
        }
        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['qty'] = $qty;
        }
    }

    public static function remove(string $key): void
    {
        unset($_SESSION['cart'][$key]);
    }

    public static function clear(): void
    {
        $_SESSION['cart'] = [];
    }

    public static function subtotal(): float
    {
        $total = 0.0;
        foreach (self::items() as $item) {
            $total += (float) $item['price'] * (int) $item['qty'];
        }
        return $total;
    }

    public static function shipping(float $subtotal): float
    {
        $freeOver = (float) setting('free_shipping_over', 5000);
        $flat = (float) setting('shipping_flat', 99);
        if ($subtotal <= 0) {
            return 0;
        }
        return $subtotal >= $freeOver ? 0.0 : $flat;
    }

    public static function totals(?string $couponCode = null, ?string $paymentMethod = null): array
    {
        $subtotal = self::subtotal();
        $discount = 0.0;
        $coupon = null;
        $prepaidDiscount = 0.0;
        $codFee = 0.0;

        if ($couponCode) {
            $coupon = Coupon::validate($couponCode, $subtotal);
            if ($coupon) {
                $discount = Coupon::discountAmount($coupon, $subtotal);
            }
        }

        $afterCoupon = max(0, $subtotal - $discount);
        $prepaidPct = (float) setting('prepaid_discount_percent', 5);
        $prepaidFlat = (float) setting('prepaid_discount_flat', 0);
        $codFeeAmt = (float) setting('cod_fee', 49);

        // Estimated savings if customer pays online (for display + checkout)
        $prepaidEstimate = 0.0;
        if ($prepaidPct > 0) {
            $prepaidEstimate += round($afterCoupon * ($prepaidPct / 100), 2);
        }
        if ($prepaidFlat > 0) {
            $prepaidEstimate += $prepaidFlat;
        }
        $prepaidEstimate = min($prepaidEstimate, $afterCoupon);

        $method = $paymentMethod ?: null;
        if ($method === 'razorpay' || $method === 'prepaid' || $method === 'online') {
            $prepaidDiscount = $prepaidEstimate;
        } elseif ($method === 'cod' && $codFeeAmt > 0) {
            $codFee = $codFeeAmt;
        }

        $shipping = self::shipping(max(0, $afterCoupon - $prepaidDiscount));
        $total = max(0, $afterCoupon - $prepaidDiscount + $shipping + $codFee);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount + $prepaidDiscount,
            'coupon_discount' => $discount,
            'prepaid_discount' => $prepaidDiscount,
            'prepaid_estimate' => $prepaidEstimate,
            'cod_fee' => $codFee,
            'cod_fee_amount' => $codFeeAmt,
            'shipping' => $shipping,
            'total' => $total,
            'coupon' => $coupon,
            'prepaid_percent' => $prepaidPct,
        ];
    }

    /** Per-product prepaid price helper for PDP display */
    public static function prepaidPriceFor(float $price): array
    {
        $pct = (float) setting('prepaid_discount_percent', 5);
        $flat = (float) setting('prepaid_discount_flat', 0);
        $save = round($price * ($pct / 100), 2) + $flat;
        $save = min($save, $price);
        $prepaid = max(0, $price - $save);
        $codFee = (float) setting('cod_fee', 49);
        return [
            'prepaid' => $prepaid,
            'save' => $save,
            'cod_total' => $price + $codFee,
            'cod_fee' => $codFee,
            'percent' => $pct,
        ];
    }
}
