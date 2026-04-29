<?php
class FavoriteController
{
    public static function list(): void
    {
        $userId = Auth::requireUser();
        $stmt = Database::get()->prepare('
            SELECT p.* FROM favorites f
            JOIN products p ON p.id = f.product_id
            WHERE f.user_id = ?
        ');
        $stmt->execute([$userId]);
        Response::json(array_map([ProductController::class, 'normalize'], $stmt->fetchAll()));
    }

    public static function add(array $body): void
    {
        $userId = Auth::requireUser();
        $productId = (int) ($body['productId'] ?? 0);
        if (!$productId) Response::error('productId required');

        $pdo = Database::get();
        $stmt = $pdo->prepare('INSERT IGNORE INTO favorites (user_id, product_id) VALUES (?, ?)');
        $stmt->execute([$userId, $productId]);

        $stmt = $pdo->prepare('SELECT id, user_id, product_id FROM favorites WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
        $fav = $stmt->fetch();

        Response::json([
            'id' => (int) $fav['id'],
            'userId' => (int) $fav['user_id'],
            'productId' => (int) $fav['product_id'],
        ], 201);
    }

    public static function remove(int $productId): void
    {
        $userId = Auth::requireUser();
        $stmt = Database::get()->prepare('DELETE FROM favorites WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
        Response::noContent();
    }
}
