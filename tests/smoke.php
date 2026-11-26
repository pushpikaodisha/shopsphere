<?php
require_once __DIR__ . '/../db.php';
$count = (int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn();
assert($count >= 1, "Expected seeded products in shopsphere");
echo "shopsphere smoke test PASSED (products={$count})\n";
