<?php
require_once __DIR__ . '/db.php';

// Fetch all products
try {
    $stmt = $db->query("SELECT * FROM products ORDER BY id ASC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopSphere - Premium Luxury E-Commerce Store</title>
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
                <span class="logo-accent-shop"><i class="fa-solid fa-gem me-2" style="color: var(--accent-gold);"></i>SHOP</span><span class="logo-light-shop">SPHERE</span>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="admin.php" class="btn btn-outline-shop btn-sm"><i class="fa-solid fa-user-tie me-1"></i> Admin Console</a>
                <button class="btn btn-cart-shop position-relative" type="button" data-bs-toggle="offcanvas" data-bs-target="#cartPanel">
                    <i class="fa-solid fa-bag-shopping fs-5"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="cartCountBadge">0</span>
                </button>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container my-5">
        
        <!-- Header -->
        <div class="row align-items-center mb-5">
            <div class="col-md-9">
                <h1 class="welcome-text-shop">Curated Elite Collections</h1>
                <p class="subtitle-text-shop">Experience premium engineering and luxury designs, backed by automated SQLite transactional checks.</p>
            </div>
        </div>

        <!-- Success/Error Banners -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert success-banner-shop p-3 mb-4 d-flex align-items-center" role="alert">
                <i class="fa-solid fa-circle-check fs-5 me-3"></i>
                <div>
                    <?php 
                        if($_GET['success'] === 'checkout') echo "Congratulations! Your luxury order transaction has been processed and confirmed.";
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger bg-danger bg-opacity-10 border-danger border-opacity-20 text-danger p-3 mb-4 d-flex align-items-center" role="alert">
                <i class="fa-solid fa-circle-exclamation fs-5 me-3"></i>
                <div>
                    <?php 
                        if($_GET['error'] === 'transaction_failed') echo "Transaction Error: " . htmlspecialchars($_GET['msg']);
                        else echo "Checkout Error: Missing parameter data. Please try again.";
                    ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Products Catalog Grid -->
        <div class="row g-4">
            <?php foreach ($products as $p): 
                $isOut = ($p['stock_count'] <= 0);
                $isLow = ($p['stock_count'] > 0 && $p['stock_count'] <= 3);
            ?>
                <div class="col-lg-3 col-md-6">
                    <div class="product-card-shop">
                        <div class="product-img-box">
                            <i class="fa-solid <?php echo htmlspecialchars($p['image_url']); ?> product-img-placeholder"></i>
                        </div>
                        <div class="product-body-shop">
                            <div>
                                <h4 class="product-title-shop"><?php echo htmlspecialchars($p['name']); ?></h4>
                                <p class="product-desc-shop"><?php echo htmlspecialchars($p['description']); ?></p>
                                
                                <div class="product-meta-row">
                                    <span class="product-price-tag">$<?php echo number_format($p['price'], 2); ?></span>
                                    
                                    <?php if ($isOut): ?>
                                        <span class="stock-badge-shop stock-empty">Out of Stock</span>
                                    <?php elseif ($isLow): ?>
                                        <span class="stock-badge-shop stock-low">Only <?php echo $p['stock_count']; ?> Left</span>
                                    <?php else: ?>
                                        <span class="stock-badge-shop stock-ok">In Stock (<?php echo $p['stock_count']; ?>)</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <button class="btn btn-emerald-shop w-100 py-2.5" 
                                    onclick="addToCart(<?php echo $p['id']; ?>, '<?php echo addslashes($p['name']); ?>', <?php echo $p['price']; ?>, <?php echo $p['stock_count']; ?>, '<?php echo $p['image_url']; ?>')"
                                    <?php echo $isOut ? 'disabled' : ''; ?>>
                                <i class="fa-solid fa-cart-plus me-2"></i><?php echo $isOut ? 'Unavailable' : 'Add To Cart'; ?>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>

    <!-- Sliding Cart Offcanvas Drawer -->
    <div class="offcanvas offcanvas-end text-bg-dark shopping-offcanvas-shop" tabindex="-1" id="cartPanel">
        <div class="offcanvas-header border-bottom-shop">
            <h5 class="offcanvas-title font-outfit fw-bold text-gold-shop"><i class="fa-solid fa-bag-shopping me-2"></i>Shopping Cart Bag</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column justify-content-between">
            <div>
                <p class="small text-muted-shop mb-3">Review your items before proceeding with the secure transaction.</p>
                <div class="d-flex flex-column gap-2" id="cartItemsList">
                    <!-- Populated dynamically via JS -->
                </div>
            </div>

            <div class="pt-4 border-top-shop">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted-shop">Bag Total:</span>
                    <span class="fw-bold fs-4 text-gold-shop" id="cartTotalCost">$0.00</span>
                </div>
                
                <!-- Checkout Form -->
                <form action="action.php?action=place_order" method="POST" id="checkoutForm">
                    <input type="hidden" name="cart_items_json" id="cartItemsJson">
                    <div class="mb-3">
                        <label class="form-label-shop small text-muted-shop">Recipient Name</label>
                        <input type="text" name="customer_name" class="form-control-poll w-100" placeholder="Enter Full Name" required>
                    </div>
                    <button type="submit" class="btn btn-primary-shop w-100 py-3" id="btnSubmitCheckout" disabled><i class="fa-solid fa-lock me-2"></i>Confirm Transaction</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap & Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let cart = [];

        document.addEventListener("DOMContentLoaded", () => {
            loadCart();
            renderCart();
            setupFormHandler();
        });

        function loadCart() {
            const saved = localStorage.getItem('shopsphere_cart');
            if (saved) {
                cart = JSON.parse(saved);
            }
        }

        function saveCart() {
            localStorage.setItem('shopsphere_cart', JSON.stringify(cart));
        }

        function addToCart(id, name, price, maxStock, image) {
            const existing = cart.find(item => item.id === id);
            
            if (existing) {
                if (existing.qty >= maxStock) {
                    alert(`For structural limits, you cannot buy more than our active inventory (${maxStock} units) for: ${name}`);
                    return;
                }
                existing.qty++;
            } else {
                cart.push({
                    id: id,
                    name: name,
                    price: price,
                    qty: 1,
                    maxStock: maxStock,
                    image: image
                });
            }

            saveCart();
            renderCart();

            // Auto open Cart Drawer
            new bootstrap.Offcanvas(document.getElementById('cartPanel')).show();
        }

        function renderCart() {
            const list = document.getElementById('cartItemsList');
            list.innerHTML = '';
            
            let total = 0;
            let count = 0;

            if (cart.length === 0) {
                list.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fa-solid fa-bag-shopping fs-2 text-muted-shop mb-2"></i>
                        <p class="text-muted-shop small">Your shopping cart bag is empty.</p>
                    </div>
                `;
                document.getElementById('btnSubmitCheckout').disabled = true;
            } else {
                cart.forEach((item, idx) => {
                    total += item.price * item.qty;
                    count += item.qty;

                    const row = document.createElement('div');
                    row.className = 'cart-item-shop';
                    row.innerHTML = `
                        <div>
                            <div class="cart-item-name">${item.name}</div>
                            <div class="cart-item-price">$${(item.price * item.qty).toFixed(2)}</div>
                        </div>
                        <div class="cart-quantity-controls">
                            <button class="btn-qty-shop" onclick="updateQty(${idx}, -1)"><i class="fa-solid fa-minus"></i></button>
                            <span class="small fw-semibold px-1">${item.qty}</span>
                            <button class="btn-qty-shop" onclick="updateQty(${idx}, 1)"><i class="fa-solid fa-plus"></i></button>
                        </div>
                    `;
                    list.appendChild(row);
                });
                document.getElementById('btnSubmitCheckout').disabled = false;
            }

            document.getElementById('cartCountBadge').innerText = count;
            document.getElementById('cartTotalCost').innerText = `$${total.toFixed(2)}`;
            
            // Populate hidden inputs for transaction submit
            document.getElementById('cartItemsJson').value = JSON.stringify(cart);
        }

        function updateQty(idx, shift) {
            const item = cart[idx];
            if (shift > 0 && item.qty >= item.maxStock) {
                alert(`Insufficient stock. You cannot purchase more than ${item.maxStock} items.`);
                return;
            }

            item.qty += shift;

            if (item.qty <= 0) {
                cart.splice(idx, 1);
            }

            saveCart();
            renderCart();
        }

        function setupFormHandler() {
            document.getElementById('checkoutForm').addEventListener('submit', () => {
                // Clear cart locally on checkout submit success
                localStorage.removeItem('shopsphere_cart');
            });
        }
    </script>
</body>
</html>
