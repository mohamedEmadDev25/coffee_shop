<?php
class Auth {
    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    public static function signToken(int $userId): string {
        $config = require __DIR__ . '/../config.php';
        $secret = $config['jwt_secret'];
        $ttl = $config['jwt_ttl_seconds'];

        $header = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::base64UrlEncode(json_encode([
            'sub' => $userId,
            'iat' => time(),
            'exp' => time() + $ttl,
        ]));
        $signature = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $secret, true)
        );
        return "$header.$payload.$signature";
    }

    public static function verifyToken(string $token): ?int {
        $config = require __DIR__ . '/../config.php';
        $secret = $config['jwt_secret'];

        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        [$header, $payload, $signature] = $parts;

        $expected = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", $secret, true)
        );
        if (!hash_equals($expected, $signature)) return null;

        $data = json_decode(self::base64UrlDecode($payload), true);
        if (!is_array($data)) return null;
        if (!isset($data['exp']) || $data['exp'] < time()) return null;
        if (!isset($data['sub'])) return null;

        return (int) $data['sub'];
    }

    public static function requireUser(): int {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        if (!str_starts_with($auth, 'Bearer ')) {
            Response::error('Unauthorized', 401);
        }
        $token = substr($auth, 7);
        $userId = self::verifyToken($token);
        if ($userId === null) {
            Response::error('Invalid token', 401);
        }
        return $userId;
    }

    public static function requireAdmin(): int {
        $userId = self::requireUser();
        $stmt = Database::get()->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user || $user['role'] !== 'admin') {
            Response::error('Admin access only', 403);
        }
        return $userId;
    }
}