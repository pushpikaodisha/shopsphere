<?php
$db_file = __DIR__ . '/database.db';
$db_created = !file_exists($db_file);

try {
    $db = new PDO("sqlite:" . $db_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Initialize Schema if newly created
    if ($db_created || filesize($db_file) === 0) {
        // Create Products Table
        $db->exec("CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            price REAL NOT NULL,
            image_url TEXT,
            stock_count INTEGER DEFAULT 10
        )");

        // Create Orders Table
        $db->exec("CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_name TEXT NOT NULL,
            product_id INTEGER NOT NULL,
            quantity INTEGER NOT NULL,
            total_price REAL NOT NULL,
            order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
        )");

        // Seed some premium luxury items
        $default_products = [
            [
                "name" => "Aero-Glide Chronograph Watch",
                "description" => "Sophisticated mechanical wristwatch featuring precision quartz movements, a sapphire crystal cover, and carbon titanium strap.",
                "price" => 1250.00,
                "image_url" => "fa-clock",
                "stock_count" => 8
            ],
            [
                "name" => "Nebula-X Noise Cancelling Headphones",
                "description" => "Experience auditory bliss with premium dual-chamber acoustic seals, high-definition audio drivers, and active noise cancelation.",
                "price" => 349.99,
                "image_url" => "fa-headphones",
                "stock_count" => 15
            ],
            [
                "name" => "Apex Carbon Ergonomic Chair",
                "description" => "Full structural posture support built using aviation carbon fiber framework, breathable active mesh, and fluid pivot settings.",
                "price" => 899.00,
                "image_url" => "fa-chair",
                "stock_count" => 3 // Low stock highlight test
            ],
            [
                "name" => "Aura Glassmorphic Keyboard Core",
                "description" => "Ultra-slick premium aluminum casing, hot-swappable custom linear switches, and frosted glass dynamic glowing backlight.",
                "price" => 180.00,
                "image_url" => "fa-keyboard",
                "stock_count" => 12
            ]
        ];

        $stmt = $db->prepare("INSERT INTO products (name, description, price, image_url, stock_count) VALUES (?, ?, ?, ?, ?)");
        foreach ($default_products as $p) {
            $stmt->execute([$p['name'], $p['description'], $p['price'], $p['image_url'], $p['stock_count']]);
        }

        // Seed some initial orders to make the admin sales charts instantly active
        $orderStmt = $db->prepare("INSERT INTO orders (customer_name, product_id, quantity, total_price) VALUES (?, ?, ?, ?)");
        $orderStmt->execute(["Jonathan Vance", 2, 1, 349.99]);
        $orderStmt->execute(["Sarah Jenkins", 4, 2, 360.00]);
        
        // Also decrease stock for seeded orders
        $db->exec("UPDATE products SET stock_count = stock_count - 1 WHERE id = 2");
        $db->exec("UPDATE products SET stock_count = stock_count - 2 WHERE id = 4");
    }
} catch (PDOException $e) {
    die("SQLite Connection failed: " . $e->getMessage());
}
?>
