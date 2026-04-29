<?php
class ProductController
{
    public static function normalize(array $p): array
    {
        $p['id'] = (int) $p['id'];
        $p['category_id'] = (int) $p['category_id'];
        $p['price'] = (float) $p['price'];
        $p['rating'] = (float) $p['rating'];
        $p['available'] = (bool) $p['available'];
        return $p;
    }

    public static function list(): void
    {
        $search = $_GET['search'] ?? '';
        $categoryId = isset($_GET['categoryId']) ? (int) $_GET['categoryId'] : null;

        $sql = 'SELECT * FROM products WHERE 1=1';
        $params = [];
        if ($categoryId) {
            $sql .= ' AND category_id = ?';
            $params[] = $categoryId;
        }
        if ($search !== '') {
            $sql .= ' AND (name LIKE ? OR description LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        $stmt = Database::get()->prepare($sql);
        $stmt->execute($params);
        Response::json(array_map([self::class, 'normalize'], $stmt->fetchAll()));
    }

    public static function featured(): void
    {
        $rows = Database::get()->query('SELECT * FROM products ORDER BY rating DESC LIMIT 6')->fetchAll();
        Response::json(array_map([self::class, 'normalize'], $rows));
    }

    public static function popular(): void
    {
        $rows = Database::get()->query('SELECT * FROM products ORDER BY rating DESC LIMIT 10')->fetchAll();
        Response::json(array_map([self::class, 'normalize'], $rows));
    }

    public static function get(int $id): void
    {
        $stmt = Database::get()->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if (!$product) Response::error('Product not found', 404);
        Response::json(self::normalize($product));
    }
}
