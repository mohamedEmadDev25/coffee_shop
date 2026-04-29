<?php
class RatingController {
    private static function refreshProductRating(int $productId): void {
        $pdo = Database::get();
        $stmt = $pdo->prepare('SELECT AVG(rating) AS avg FROM ratings WHERE product_id = ?');
        $stmt->execute([$productId]);
        $avg = (float)($stmt->fetch()['avg'] ?? 0);
        $update = $pdo->prepare('UPDATE products SET rating = ? WHERE id = ?');
        $update->execute([number_format($avg, 2, '.', ''), $productId]);
    }

    public static function listForProduct(int $productId): void {
        $stmt = Database::get()->prepare('
            SELECT r.*, u.name AS user_name
            FROM ratings r JOIN users u ON u.id = r.user_id
            WHERE r.product_id = ?
            ORDER BY r.created_at DESC
        ');
        $stmt->execute([$productId]);
        $rows = $stmt->fetchAll();
        Response::json(array_map(fn($r) => [
            'id' => (int)$r['id'],
            'userId' => (int)$r['user_id'],
            'userName' => $r['user_name'],
            'rating' => (int)$r['rating'],
            'comment' => $r['comment'],
            'createdAt' => $r['created_at'],
        ], $rows));
    }

    public static function add(int $productId, array $body): void {
        $userId = Auth::requireUser();
        $rating = (int)($body['rating'] ?? 0);
        $comment = trim($body['comment'] ?? '');
        if ($rating < 1 || $rating > 5) Response::error('Rating must be between 1 and 5');

        $pdo = Database::get();
        $stmt = $pdo->prepare('
            INSERT INTO ratings (user_id, product_id, rating, comment)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)
        ');
        $stmt->execute([$userId, $productId, $rating, $comment]);
        self::refreshProductRating($productId);
        Response::json(['saved' => true], 201);
    }

    public static function remove(int $productId): void {
        $userId = Auth::requireUser();
        $stmt = Database::get()->prepare('DELETE FROM ratings WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
        self::refreshProductRating($productId);
        Response::noContent();
    }
}