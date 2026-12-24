<?php
// Active product divisions and product counts (home page and products page)
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/respond.php';

try {
    $rows = db()->query("
        SELECT c.id, c.category_name, c.slug, c.description, c.image, COUNT(p.id) AS total
        FROM product_categories c
        INNER JOIN products p ON p.category_id = c.id
        WHERE c.is_active = 1
          AND p.is_active = 1
          AND c.slug IN ('minerals', 'petroleum')
        GROUP BY c.id, c.category_name, c.slug, c.description, c.image
        ORDER BY c.category_name
    ")->fetchAll();
    send_json(['categories' => $rows]);
} catch (PDOException $e) {
    error_log($e->getMessage());   // details stay in the server log
    send_json(['error' => 'Database error'], 500);
}
