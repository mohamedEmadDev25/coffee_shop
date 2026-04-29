<?php
class CouponController {
    public static function findValidCoupon(string $code, float $orderTotal): ?array {
        $stmt = Database::get()->prepare('SELECT * FROM coupons WHERE code = ?');
        $stmt->execute([strtoupper($code)]);
        $coupon = $stmt->fetch();
        if (!$coupon) return null;
        if ($coupon['expires_at'] !== null && strtotime($coupon['expires_at']) < time()) return null;
        if ($coupon['max_uses'] !== null && (int)$coupon['used_count'] >= (int)$coupon['max_uses']) return null;
        if ($orderTotal < (float)$coupon['min_order_total']) return null;
        return $coupon;
    }

    public static function calculateDiscount(array $coupon, float $orderTotal): float {
        if ($coupon['discount_type'] === 'percentage') {
            return round($orderTotal * ((float)$coupon['discount_value'] / 100), 2);
        }
        return min((float)$coupon['discount_value'], $orderTotal);
    }

    public static function validate(array $body): void {
        Auth::requireUser();
        if (empty($body['code']) || !isset($body['orderTotal'])) {
            Response::error('code and orderTotal required');
        }
        $coupon = self::findValidCoupon($body['code'], (float)$body['orderTotal']);
        if (!$coupon) Response::error('Invalid or expired coupon', 400);

        $discount = self::calculateDiscount($coupon, (float)$body['orderTotal']);
        Response::json([
            'valid' => true,
            'code' => $coupon['code'],
            'discount' => $discount,
            'newTotal' => max(0, (float)$body['orderTotal'] - $discount),
        ]);
    }
}