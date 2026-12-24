<?php
// One category and its products: api/catalogue.php?category=minerals
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/respond.php';

$slug = trim((string)($_GET['category'] ?? ''));
$category = null;
$products = [];

try {
    if ($slug !== '') {
        $stmt = db()->prepare("SELECT * FROM product_categories WHERE slug = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$slug]);
        $category = $stmt->fetch() ?: null;

        if ($category) {
            $stmt = db()->prepare("SELECT * FROM products WHERE category_id = ? AND is_active = 1 ORDER BY sort_order, product_name");
            $stmt->execute([$category['id']]);
            $products = $stmt->fetchAll();
        }
    }
    send_json(['category' => $category, 'products' => $products]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    send_json(['error' => 'Database error'], 500);
}
