<?php
class StoreController
{
    private static function normalize(array $s): array
    {
        $s['id'] = (int) $s['id'];
        $s['latitude'] = (float) $s['latitude'];
        $s['longitude'] = (float) $s['longitude'];
        return $s;
    }

    public static function list(): void
    {
        $rows = Database::get()->query('SELECT * FROM stores ORDER BY id')->fetchAll();
        Response::json(array_map([self::class, 'normalize'], $rows));
    }

    public static function get(int $id): void
    {
        $stmt = Database::get()->prepare('SELECT * FROM stores WHERE id = ?');
        $stmt->execute([$id]);
        $store = $stmt->fetch();
        if (!$store) Response::error('Store not found', 404);
        Response::json(self::normalize($store));
    }
}
