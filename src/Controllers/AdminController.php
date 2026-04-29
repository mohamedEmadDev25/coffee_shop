<?php
class AdminController {
    // ===== Products =====
    public static function createProduct(array $body): void {
        Auth::requireAdmin();
        $required = ['name', 'description', 'price', 'imageUrl', 'categoryId'];
        foreach ($required as $f) {
            if (!isset($body[$f])) Response::error("Missing field: $f");
        }
        $stmt = Database::get()->prepare('
            INSERT INTO products (name, description, price, image_url, category_id, rating, available)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $body['name'],
            $body['description'],
            number_format((float)$body['price'], 2, '.', ''),
            $body['imageUrl'],
            (int)$body['categoryId'],
            number_format((float)($body['rating'] ?? 0), 2, '.', ''),
            !empty($body['available']) ? 1 : 0,
        ]);
        Response::json(['id' => (int)Database::get()->lastInsertId()], 201);
    }

    public static function updateProduct(int $id, array $body): void {
        Auth::requireAdmin();
        $fields = [];
        $values = [];
        $map = [
            'name' => 'name', 'description' => 'description',
            'price' => 'price', 'imageUrl' => 'image_url',
            'categoryId' => 'category_id', 'rating' => 'rating',
            'available' => 'available',
        ];
        foreach ($map as $apiKey => $dbCol) {
            if (array_key_exists($apiKey, $body)) {
                $fields[] = "$dbCol = ?";
                $values[] = is_bool($body[$apiKey]) ? ($body[$apiKey] ? 1 : 0) : $body[$apiKey];
            }
        }
        if (empty($fields)) Response::error('No fields to update');
        $values[] = $id;
        $stmt = Database::get()->prepare('UPDATE products SET ' . implode(', ', $fields) . ' WHERE id = ?');
        $stmt->execute($values);
        Response::json(['updated' => true]);
    }

    public static function deleteProduct(int $id): void {
        Auth::requireAdmin();
        $stmt = Database::get()->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
        Response::noContent();
    }

    // ===== Categories =====
    public static function createCategory(array $body): void {
        Auth::requireAdmin();
        if (empty($body['name']) || empty($body['slug']) || empty($body['imageUrl'])) {
            Response::error('name, slug, imageUrl required');
        }
        $stmt = Database::get()->prepare('INSERT INTO categories (name, slug, image_url) VALUES (?, ?, ?)');
        $stmt->execute([$body['name'], $body['slug'], $body['imageUrl']]);
        Response::json(['id' => (int)Database::get()->lastInsertId()], 201);
    }

    public static function deleteCategory(int $id): void {
        Auth::requireAdmin();
        $stmt = Database::get()->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        Response::noContent();
    }

    // ===== Stores =====
    public static function createStore(array $body): void {
        Auth::requireAdmin();
        $required = ['name', 'address', 'latitude', 'longitude', 'imageUrl'];
        foreach ($required as $f) {
            if (!isset($body[$f])) Response::error("Missing field: $f");
        }
        $stmt = Database::get()->prepare('
            INSERT INTO stores (name, address, latitude, longitude, image_url)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $body['name'], $body['address'],
            $body['latitude'], $body['longitude'], $body['imageUrl'],
        ]);
        Response::json(['id' => (int)Database::get()->lastInsertId()], 201);
    }

    public static function deleteStore(int $id): void {
        Auth::requireAdmin();
        $stmt = Database::get()->prepare('DELETE FROM stores WHERE id = ?');
        $stmt->execute([$id]);
        Response::noContent();
    }

    // ===== Orders =====
    public static function listAllOrders(): void {
        Auth::requireAdmin();
        $stmt = Database::get()->prepare('
            SELECT o.*, u.name AS user_name, u.email AS user_email
            FROM orders o JOIN users u ON u.id = o.user_id
            ORDER BY o.created_at DESC
        ');
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $result = array_map(fn($o) => [
            'id' => (int)$o['id'],
            'userId' => (int)$o['user_id'],
            'userName' => $o['user_name'],
            'userEmail' => $o['user_email'],
            'subtotal' => (float)$o['subtotal'],
            'discount' => (float)$o['discount'],
            'total' => (float)$o['total'],
            'couponCode' => $o['coupon_code'],
            'status' => $o['status'],
            'createdAt' => $o['created_at'],
        ], $rows);
        Response::json($result);
    }

    public static function updateOrderStatus(int $id, array $body): void {
        Auth::requireAdmin();
        $allowed = ['pending', 'preparing', 'on_the_way', 'delivered', 'cancelled'];
        $status = $body['status'] ?? '';
        if (!in_array($status, $allowed, true)) {
            Response::error('Invalid status. Allowed: ' . implode(', ', $allowed));
        }
        $stmt = Database::get()->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        Response::json(['status' => $status]);
    }

    // ===== Coupons =====
    public static function listCoupons(): void {
        Auth::requireAdmin();
        $rows = Database::get()->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
        Response::json(array_map(fn($c) => [
            'id' => (int)$c['id'],
            'code' => $c['code'],
            'discountType' => $c['discount_type'],
            'discountValue' => (float)$c['discount_value'],
            'minOrderTotal' => (float)$c['min_order_total'],
            'maxUses' => $c['max_uses'] !== null ? (int)$c['max_uses'] : null,
            'usedCount' => (int)$c['used_count'],
            'expiresAt' => $c['expires_at'],
        ], $rows));
    }

    public static function createCoupon(array $body): void {
        Auth::requireAdmin();
        if (empty($body['code']) || empty($body['discountType']) || !isset($body['discountValue'])) {
            Response::error('code, discountType, discountValue required');
        }
        if (!in_array($body['discountType'], ['percentage', 'fixed'], true)) {
            Response::error('discountType must be percentage or fixed');
        }
        $stmt = Database::get()->prepare('
            INSERT INTO coupons (code, discount_type, discount_value, min_order_total, max_uses, expires_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            strtoupper($body['code']),
            $body['discountType'],
            $body['discountValue'],
            $body['minOrderTotal'] ?? 0,
            $body['maxUses'] ?? null,
            $body['expiresAt'] ?? null,
        ]);
        Response::json(['id' => (int)Database::get()->lastInsertId()], 201);
    }

    public static function deleteCoupon(int $id): void {
        Auth::requireAdmin();
        $stmt = Database::get()->prepare('DELETE FROM coupons WHERE id = ?');
        $stmt->execute([$id]);
        Response::noContent();
    }
}