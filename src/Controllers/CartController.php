<?php
class CartController
{
    private static function cartItemRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'productId' => (int) $row['product_id'],
            'quantity' => (int) $row['quantity'],
            'product' => ProductController::normalize([
                'id' => $row['p_id'],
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

    private static function selectSql(): string
    {
        return '
            SELECT c.id, c.product_id, c.quantity,
                   p.id AS p_id, p.name AS p_name, p.description AS p_description,
                   p.price AS p_price, p.image_url AS p_image_url,
                   p.category_id AS p_category_id, p.rating AS p_rating, p.available AS p_available
            FROM cart_items c
            JOIN products p ON p.id = c.product_id
        ';
    }

    public static function list(): void
    {
        $userId = Auth::requireUser();
        $stmt = Database::get()->prepare(self::selectSql() . ' WHERE c.user_id = ?');
        $stmt->execute([$userId]);
        Response::json(array_map([self::class, 'cartItemRow'], $stmt->fetchAll()));
    }

    public static function add(array $body): void
    {
        $userId = Auth::requireUser();
        $productId = (int) ($body['productId'] ?? 0);
        $quantity = max(1, (int) ($body['quantity'] ?? 1));
        if (!$productId) Response::error('productId required');

        $pdo = Database::get();
        $stmt = $pdo->prepare('SELECT id FROM products WHERE id = ?');
        $stmt->execute([$productId]);
        if (!$stmt->fetch()) Response::error('Product not found', 404);

        $stmt = $pdo->prepare('
            INSERT INTO cart_items (user_id, product_id, quantity)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
        ');
        $stmt->execute([$userId, $productId, $quantity]);

        $stmt = $pdo->prepare(self::selectSql() . ' WHERE c.user_id = ? AND c.product_id = ?');
        $stmt->execute([$userId, $productId]);
        Response::json(self::cartItemRow($stmt->fetch()), 201);
    }

    public static function update(int $id, array $body): void
    {
        $userId = Auth::requireUser();
        $quantity = max(1, (int) ($body['quantity'] ?? 0));

        $pdo = Database::get();
        $stmt = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$quantity, $id, $userId]);
        if ($stmt->rowCount() === 0) Response::error('Cart item not found', 404);

        $stmt = $pdo->prepare(self::selectSql() . ' WHERE c.id = ?');
        $stmt->execute([$id]);
        Response::json(self::cartItemRow($stmt->fetch()));
    }

    public static function remove(int $id): void
    {
        $userId = Auth::requireUser();
        $stmt = Database::get()->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        Response::noContent();
    }
}
