<?php
class OrderController {
    private static function loadItems(array $orderIds): array {
        if (empty($orderIds)) return [];
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = Database::get()->prepare("
            SELECT oi.*, p.name AS p_name, p.description AS p_description, p.price AS p_price,
                   p.image_url AS p_image_url, p.category_id AS p_category_id,
                   p.rating AS p_rating, p.available AS p_available
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id IN ($placeholders)
        ");
        $stmt->execute($orderIds);

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $grouped[(int)$row['order_id']][] = [
                'id' => (int) $row['id'],
                'productId' => (int) $row['product_id'],
                'quantity' => (int) $row['quantity'],
                'unitPrice' => (float) $row['unit_price'],
                'product' => ProductController::normalize([
                    'id' => $row['product_id'],
                    'name' => $row['p_name'],
                    'description' => $row['p_description'],
                    'price' => $row['p_price'],
                    'image_url' => $row['p_image_url'],
                    'category_id' => $row['p_category_id'],
                    'rating' => $row['p_rating'],
                    'available' => $row['p_available'],
                ]),
            ];
        }
        return $grouped;
    }

    private static function formatOrder(array $order, array $items): array {
        return [
            'id' => (int) $order['id'],
            'userId' => (int) $order['user_id'],
            'subtotal' => (float)($order['subtotal'] ?? $order['total']),
            'discount' => (float)($order['discount'] ?? 0),
            'total' => (float) $order['total'],
            'couponCode' => $order['coupon_code'] ?? null,
            'status' => $order['status'],
            'createdAt' => $order['created_at'],
            'items' => $items,
        ];
    }

    public static function list(): void {
        $userId = Auth::requireUser();
        $stmt = Database::get()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$userId]);
        $orders = $stmt->fetchAll();
        $items = self::loadItems(array_column($orders, 'id'));
        Response::json(array_map(fn($o) => self::formatOrder($o, $items[(int)$o['id']] ?? []), $orders));
    }

    public static function create(array $body): void {
        $userId = Auth::requireUser();
        $pdo = Database::get();

        $stmt = $pdo->prepare('
            SELECT c.product_id, c.quantity, p.price
            FROM cart_items c JOIN products p ON p.id = c.product_id
            WHERE c.user_id = ?
        ');
        $stmt->execute([$userId]);
        $cart = $stmt->fetchAll();
        if (empty($cart)) Response::error('Cart is empty');

        $subtotal = 0;
        foreach ($cart as $row) $subtotal += $row['quantity'] * (float)$row['price'];

        $discount = 0;
        $couponCode = null;
        if (!empty($body['couponCode'])) {
            $coupon = CouponController::findValidCoupon($body['couponCode'], $subtotal);
            if (!$coupon) Response::error('Invalid or expired coupon', 400);
            $discount = CouponController::calculateDiscount($coupon, $subtotal);
            $couponCode = $coupon['code'];
        }

        $total = max(0, $subtotal - $discount);
        $orderId = 0;

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO orders (user_id, subtotal, discount, total, coupon_code, status)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $userId,
                number_format($subtotal, 2, '.', ''),
                number_format($discount, 2, '.', ''),
                number_format($total, 2, '.', ''),
                $couponCode,
                'pending',
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $insert = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
            foreach ($cart as $row) {
                $insert->execute([$orderId, $row['product_id'], $row['quantity'], $row['price']]);
            }

            if ($couponCode) {
                $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE code = ?')
                    ->execute([$couponCode]);
            }

            $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$userId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Failed to create order: ' . $e->getMessage(), 500);
        }

        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            $order = [
                'id' => $orderId, 'user_id' => $userId,
                'subtotal' => $subtotal, 'discount' => $discount,
                'total' => $total, 'coupon_code' => $couponCode,
                'status' => 'pending', 'created_at' => date('Y-m-d H:i:s'),
            ];
        }

        $items = self::loadItems([$orderId]);
        Response::json(self::formatOrder($order, $items[$orderId] ?? []), 201);
    }

    public static function get(int $id): void {
        $userId = Auth::requireUser();
        $stmt = Database::get()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $order = $stmt->fetch();
        if (!$order) Response::error('Order not found', 404);
        $items = self::loadItems([$id]);
        Response::json(self::formatOrder($order, $items[$id] ?? []));
    }
}