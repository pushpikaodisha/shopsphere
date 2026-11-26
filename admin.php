<?php
session_start();
require_once __DIR__ . '/db.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['shopsphere_admin']);
    header("Location: admin.php");
    exit;
}

$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($user === 'admin' && $pass === 'shopsphere123') {
        $_SESSION['shopsphere_admin'] = true;
        header("Location: admin.php");
        exit;
    }
    $loginError = 'Invalid administrator credentials.';
}

if (empty($_SESSION['shopsphere_admin'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopSphere - Admin Console Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="shop-sphere-theme d-flex align-items-center min-vh-100">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="glass-card-shop p-4 rounded-4">
                    <div class="text-center mb-4">
                        <h2 class="font-outfit text-white"><i class="fa-solid fa-gem text-gold-shop me-2"></i>Admin Console</h2>
                        <p class="text-muted-shop small mb-0">Sign in to manage catalog inventory &amp; orders.</p>
                    </div>
                    <?php if ($loginError): ?>
                        <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($loginError); ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <input type="hidden" name="admin_login" value="1">
                        <div class="mb-3">
                            <label class="form-label-shop small">Username</label>
                            <input type="text" name="username" class="form-control-poll" value="admin" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label-shop small">Password</label>
                            <input type="password" name="password" class="form-control-poll" placeholder="Enter admin password" required>
                        </div>
                        <button type="submit" class="btn btn-emerald-shop w-100 mb-3">Sign In</button>
                    </form>
                    <div class="text-center small text-muted-shop">
                        Demo credentials: <code>admin</code> / <code>shopsphere123</code> &bull; <a href="index.php" class="text-gold-shop">Back to Store</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php
exit;
endif;

// Fetch all products
try {
    $prodStmt = $db->query("SELECT * FROM products ORDER BY id DESC");
    $products = $prodStmt->fetchAll();
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}

// Fetch all orders with product joins
try {
    $orderStmt = $db->query("SELECT orders.*, products.name as product_name, products.image_url as product_image FROM orders JOIN products ON orders.product_id = products.id ORDER BY orders.id DESC");
    $orders = $orderStmt->fetchAll();
} catch (PDOException $e) {
    // If table newly cleared or products deleted
    $orders = [];
}

// Compute Metrics
$totalRevenue = 0.0;
$totalOrders = count($orders);

foreach ($orders as $ord) {
    $totalRevenue += $ord['total_price'];
}

$averageOrder = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0.0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopSphere - Admin Inventory & Sales Console</title>
    <!-- Google Fonts: Inter & Outfit -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="shop-sphere-theme">

    <!-- Top Sticky Bar -->
    <nav class="navbar navbar-dark pt-3 pb-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="fa-solid fa-store me-3 text-muted-shop fs-5"></i>
                <span class="logo-accent-shop"><i class="fa-solid fa-gem me-2" style="color: var(--accent-gold);"></i>ADMIN</span><span class="logo-light-shop">CONSOLE</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-emerald-shop btn-sm" data-bs-toggle="modal" data-bs-target="#addProductModal"><i class="fa-solid fa-plus me-1"></i> Add Product</button>
                <a href="admin.php?logout=1" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container my-5">
        
        <!-- Header -->
        <div class="row align-items-center mb-5">
            <div class="col-md-9">
                <h1 class="welcome-text-shop">Enterprise Dashboard</h1>
                <p class="subtitle-text-shop">Control inventory stocks, monitor real-time gross performance revenues, and check client orders logs.</p>
            </div>
        </div>

        <!-- Success/Error Banners -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert success-banner-shop p-3 mb-4 d-flex align-items-center" role="alert">
                <i class="fa-solid fa-circle-check fs-5 me-3"></i>
                <div>
                    <?php 
                        if($_GET['success'] === 'created') echo "Product added successfully! Catalog inventory synced.";
                        elseif($_GET['success'] === 'updated') echo "Product details updated successfully in SQLite database.";
                        elseif($_GET['success'] === 'deleted') echo "Product deleted successfully from the inventory logs.";
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- METRICS TILES ROW -->
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="admin-metric-card">
                    <span class="metric-subtitle">GROSS SALES VOLUME</span>
                    <div class="admin-metric-val text-gold-shop">$<?php echo number_format($totalRevenue, 2); ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="admin-metric-card">
                    <span class="metric-subtitle">TOTAL COMPLETED ORDERS</span>
                    <div class="admin-metric-val text-emerald-shop"><?php echo $totalOrders; ?> Orders</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="admin-metric-card">
                    <span class="metric-subtitle">AVERAGE ORDER VALUE</span>
                    <div class="admin-metric-val text-white">$<?php echo number_format($averageOrder, 2); ?></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            
            <!-- LEFT PANEL: Dynamic Product Inventory Table (CRUD) -->
            <div class="col-lg-8">
<?php
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
                <h3 class="font-outfit fw-bold text-white mb-3"><i class="fa-solid fa-boxes-stacked text-gold-shop me-2"></i>Product Catalog Inventory</h3>
                <div class="table-responsive">
                    <table class="table table-glass-shop align-middle">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): 
                                $isOut = ($p['stock_count'] <= 0);
                                $isLow = ($p['stock_count'] > 0 && $p['stock_count'] <= 3);
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="px-3 py-2 bg-dark rounded border border-secondary"><i class="fa-solid <?php echo htmlspecialchars($p['image_url']); ?> text-gold-shop"></i></div>
                                            <div>
                                                <div class="fw-bold text-white"><?php echo htmlspecialchars($p['name']); ?></div>
                                                <div class="text-muted-shop small" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo htmlspecialchars($p['description']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="fw-semibold text-gold-shop">$<?php echo number_format($p['price'], 2); ?></td>
                                    <td>
                                        <?php if ($isOut): ?>
                                            <span class="stock-badge-shop stock-empty">Out of Stock</span>
                                        <?php elseif ($isLow): ?>
                                            <span class="stock-badge-shop stock-low">Low Stock (<?php echo $p['stock_count']; ?>)</span>
                                        <?php else: ?>
                                            <span class="stock-badge-shop stock-ok">In Stock (<?php echo $p['stock_count']; ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            <button class="btn btn-outline-shop btn-sm py-1.5 px-3" onclick="openEditModal(<?php echo $p['id']; ?>, '<?php echo addslashes($p['name']); ?>', '<?php echo addslashes($p['description']); ?>', <?php echo $p['price']; ?>, '<?php echo $p['image_url']; ?>', <?php echo $p['stock_count']; ?>)"><i class="fa-regular fa-pen-to-square"></i></button>
                                            <button class="btn btn-outline-danger btn-sm py-1.5 px-3 border-danger border-opacity-30 text-danger" onclick="confirmDelete(this, <?php echo $p['id']; ?>)"><i class="fa-solid fa-trash-can"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- RIGHT PANEL: Client Orders Log -->
            <div class="col-lg-4">
                <h3 class="font-outfit fw-bold text-white mb-3"><i class="fa-solid fa-list-check text-emerald-shop me-2"></i>Recent Transaction Logs</h3>
                <div class="d-flex flex-column gap-3" style="max-height: 520px; overflow-y: auto; padding-right: 5px;">
                    <?php if (empty($orders)): ?>
                        <div class="glass-card-shop text-center py-5">
                            <i class="fa-solid fa-receipt fs-2 text-muted-shop mb-2"></i>
                            <p class="text-muted-shop small">No orders recorded yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <div class="glass-card-shop p-3 border border-secondary border-opacity-20">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold text-white small"><?php echo htmlspecialchars($ord['customer_name']); ?></span>
                                    <span class="text-gold-shop fw-semibold small">$<?php echo number_format($ord['total_price'], 2); ?></span>
                                </div>
                                <div class="d-flex align-items-center gap-2 small text-muted-shop mb-1">
                                    <i class="fa-solid <?php echo htmlspecialchars($ord['product_image']); ?> text-xs text-secondary"></i>
                                    <span><?php echo htmlspecialchars($ord['product_name']); ?> (x<?php echo $ord['quantity']; ?>)</span>
                                </div>
                                <div class="text-muted-shop tiny mt-2 d-flex justify-content-between">
                                    <span>Ref: #ORD-<?php echo $ord['id']; ?></span>
                                    <span><?php echo date('M d, H:i', strtotime($ord['order_date'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </div>

    <!-- ADD PRODUCT MODAL -->
    <div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-shop">
                <div class="modal-header border-bottom-shop">
                    <h5 class="modal-title font-outfit text-white fw-bold"><i class="fa-solid fa-circle-plus text-gold-shop me-2"></i>Add New Catalog Product</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action.php?action=add_product" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <div class="modal-body text-start">
                        <div class="mb-3">
                            <label class="form-label-shop small">Product Name</label>
                            <input type="text" name="name" class="form-control-poll" placeholder="e.g. Apex Mechanical Keyboard" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-shop small">Product Description</label>
                            <textarea name="description" class="form-control-poll" rows="3" placeholder="Provide product specifications..."></textarea>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label-shop small">Price ($)</label>
                                <input type="number" name="price" step="0.01" min="0.01" class="form-control-poll" placeholder="e.g. 299.99" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label-shop small">Available Stock</label>
                                <input type="number" name="stock_count" min="0" class="form-control-poll" placeholder="e.g. 10" required>
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="form-label-shop small">FontAwesome Icon Class</label>
                            <select name="image_url" class="form-select-flow w-100">
                                <option value="fa-clock">Watch (fa-clock)</option>
                                <option value="fa-headphones">Headphones (fa-headphones)</option>
                                <option value="fa-chair">Chair (fa-chair)</option>
                                <option value="fa-keyboard">Keyboard (fa-keyboard)</option>
                                <option value="fa-box">Default Box (fa-box)</option>
                                <option value="fa-laptop">Laptop (fa-laptop)</option>
                                <option value="fa-mobile-screen">Phone (fa-mobile-screen)</option>
                                <option value="fa-camera">Camera (fa-camera)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-shop btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary-shop btn-sm text-dark">Save Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- EDIT PRODUCT MODAL -->
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modal-content-shop">
                <div class="modal-header border-bottom-shop">
                    <h5 class="modal-title font-outfit text-white fw-bold"><i class="fa-solid fa-pencil text-gold-shop me-2"></i>Modify Product Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="action.php?action=edit_product" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="id" id="editProdId">
                    <div class="modal-body text-start">
                        <div class="mb-3">
                            <label class="form-label-shop small">Product Name</label>
                            <input type="text" name="name" id="editProdName" class="form-control-poll" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-shop small">Product Description</label>
                            <textarea name="description" id="editProdDesc" class="form-control-poll" rows="3"></textarea>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label-shop small">Price ($)</label>
                                <input type="number" name="price" id="editProdPrice" step="0.01" min="0.01" class="form-control-poll" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label-shop small">Available Stock</label>
                                <input type="number" name="stock_count" id="editProdStock" min="0" class="form-control-poll" required>
                            </div>
                        </div>
                        <div class="mt-3">
                            <label class="form-label-shop small">FontAwesome Icon Class</label>
                            <select name="image_url" id="editProdImage" class="form-select-flow w-100">
                                <option value="fa-clock">Watch (fa-clock)</option>
                                <option value="fa-headphones">Headphones (fa-headphones)</option>
                                <option value="fa-chair">Chair (fa-chair)</option>
                                <option value="fa-keyboard">Keyboard (fa-keyboard)</option>
                                <option value="fa-box">Default Box (fa-box)</option>
                                <option value="fa-laptop">Laptop (fa-laptop)</option>
                                <option value="fa-mobile-screen">Phone (fa-mobile-screen)</option>
                                <option value="fa-camera">Camera (fa-camera)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-shop btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary-shop btn-sm text-dark">Update Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="text-center py-4 text-muted-shop border-top-shop">
        <p class="mb-0 small">ShopSphere • Secure SQLite Inventory Dashboard</p>
    </footer>

    <!-- Bootstrap & Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <form id="deleteProductForm" method="POST" class="d-none">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
        </form>
        <script>
        function openEditModal(id, name, desc, price, img, stock) {
            document.getElementById('editProdId').value = id;
            document.getElementById('editProdName').value = name;
            document.getElementById('editProdDesc').value = desc;
            document.getElementById('editProdPrice').value = price;
            document.getElementById('editProdImage').value = img;
            document.getElementById('editProdStock').value = stock;

            const modal = new bootstrap.Modal(document.getElementById('editProductModal'));
            modal.show();
        }

        function confirmDelete(btn, id) {
            if (btn.dataset.armed !== '1') {
                btn.dataset.armed = '1';
                btn.innerHTML = 'Confirm?';
                setTimeout(() => {
                    btn.dataset.armed = '0';
                    btn.innerHTML = '<i class="fa-solid fa-trash-can"></i>';
                }, 3000);
                return;
            }
            const form = document.getElementById('deleteProductForm');
            form.action = `action.php?action=delete_product&id=${id}`;
            form.submit();
        }
    </script>
</body>
</html>
