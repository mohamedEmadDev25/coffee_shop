<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

spl_autoload_register(function ($class) {
    foreach ([__DIR__ . "/../src/$class.php", __DIR__ . "/../src/Controllers/$class.php"] as $file) {
        if (file_exists($file)) { require $file; return; }
    }
});

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$apiPos = strpos($uri, '/api');
$path = $apiPos !== false ? trim(substr($uri, $apiPos + 4), '/') : trim($uri, '/');
$segments = $path === '' ? [] : explode('/', $path);

$body = [];
$raw = file_get_contents('php://input');
if ($raw) {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) $body = $decoded;
}

try {
    if ($method === 'GET' && $path === 'healthz') Response::json(['status' => 'ok']);

    // Auth
    if ($method === 'POST' && $path === 'auth/register') 'AuthController'::register($body);
    if ($method === 'POST' && $path === 'auth/login') 'AuthController'::login($body);
    if ($method === 'GET' && $path === 'auth/me') 'AuthController'::me();

    // Categories
    if ($method === 'GET' && $path === 'categories') CategoryController::list();
    if ($method === 'GET' && count($segments) === 3 && $segments[0] === 'categories' && $segments[2] === 'products') {
        CategoryController::products((int) $segments[1]);
    }

    // Products
    if ($method === 'GET' && $path === 'products') ProductController::list();
    if ($method === 'GET' && $path === 'products/featured') ProductController::featured();
    if ($method === 'GET' && $path === 'products/popular') ProductController::popular();
    if ($method === 'GET' && count($segments) === 2 && $segments[0] === 'products' && is_numeric($segments[1])) {
        ProductController::get((int) $segments[1]);
    }

    // Ratings
    if ($method === 'GET' && count($segments) === 3 && $segments[0] === 'products' && $segments[2] === 'ratings') {
        RatingController::listForProduct((int) $segments[1]);
    }
    if ($method === 'POST' && count($segments) === 3 && $segments[0] === 'products' && $segments[2] === 'ratings') {
        RatingController::add((int) $segments[1], $body);
    }
    if ($method === 'DELETE' && count($segments) === 3 && $segments[0] === 'products' && $segments[2] === 'ratings') {
        RatingController::remove((int) $segments[1]);
    }

    // Favorites
    if ($method === 'GET' && $path === 'favorites') FavoriteController::list();
    if ($method === 'POST' && $path === 'favorites') FavoriteController::add($body);
    if ($method === 'DELETE' && count($segments) === 2 && $segments[0] === 'favorites') {
        FavoriteController::remove((int) $segments[1]);
    }

    // Cart
    if ($method === 'GET' && $path === 'cart') CartController::list();
    if ($method === 'POST' && $path === 'cart') CartController::add($body);
    if ($method === 'PATCH' && count($segments) === 2 && $segments[0] === 'cart') {
        CartController::update((int) $segments[1], $body);
    }
    if ($method === 'DELETE' && count($segments) === 2 && $segments[0] === 'cart') {
        CartController::remove((int) $segments[1]);
    }

    // Orders
    if ($method === 'GET' && $path === 'orders') OrderController::list();
    if ($method === 'POST' && $path === 'orders') OrderController::create($body);
    if ($method === 'GET' && count($segments) === 2 && $segments[0] === 'orders') {
        OrderController::get((int) $segments[1]);
    }

    // Coupons
    if ($method === 'POST' && $path === 'coupons/validate') CouponController::validate($body);

    // Stores
    if ($method === 'GET' && $path === 'stores') StoreController::list();
    if ($method === 'GET' && count($segments) === 2 && $segments[0] === 'stores') {
        StoreController::get((int) $segments[1]);
    }

    // ===== Admin =====
    if ($method === 'POST' && $path === 'admin/products') AdminController::createProduct($body);
    if ($method === 'PATCH' && count($segments) === 3 && $segments[0] === 'admin' && $segments[1] === 'products') {
        AdminController::updateProduct((int)$segments[2], $body);
    }
    if ($method === 'DELETE' && count($segments) === 3 && $segments[0] === 'admin' && $segments[1] === 'products') {
        AdminController::deleteProduct((int)$segments[2]);
    }

    if ($method === 'POST' && $path === 'admin/categories') AdminController::createCategory($body);
    if ($method === 'DELETE' && count($segments) === 3 && $segments[0] === 'admin' && $segments[1] === 'categories') {
        AdminController::deleteCategory((int)$segments[2]);
    }

    if ($method === 'POST' && $path === 'admin/stores') AdminController::createStore($body);
    if ($method === 'DELETE' && count($segments) === 3 && $segments[0] === 'admin' && $segments[1] === 'stores') {
        AdminController::deleteStore((int)$segments[2]);
    }

    if ($method === 'GET' && $path === 'admin/orders') AdminController::listAllOrders();
    if ($method === 'PATCH' && count($segments) === 4 && $segments[0] === 'admin' && $segments[1] === 'orders' && $segments[3] === 'status') {
        AdminController::updateOrderStatus((int)$segments[2], $body);
    }

    if ($method === 'GET' && $path === 'admin/coupons') AdminController::listCoupons();
    if ($method === 'POST' && $path === 'admin/coupons') AdminController::createCoupon($body);
    if ($method === 'DELETE' && count($segments) === 3 && $segments[0] === 'admin' && $segments[1] === 'coupons') {
        AdminController::deleteCoupon((int)$segments[2]);
    }

    Response::error('Not found', 404);
} catch (Throwable $e) {
    Response::error('Server error: ' . $e->getMessage(), 500);
}