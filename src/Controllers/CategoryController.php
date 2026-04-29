<?php
class CategoryController
{
    public static function list(): void
    {
        $rows = Database::get()->query('SELECT * FROM categories ORDER BY id')->fetchAll();
        Response::json($rows);
    }

    public static function products(int $categoryId): void
    {
        $stmt = Database::get()->prepare('SELECT * FROM products WHERE category_id = ?');
        $stmt->execute([$categoryId]);
        Response::json(array_map(["ProductController"::class, 'normalize'], $stmt->fetchAll()));
    }
}
