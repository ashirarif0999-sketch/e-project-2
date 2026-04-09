<?php
// Database connection for website pages
require_once '../../../includes/db.php';
require_once '../../../includes/functions.php';

// Cart now managed client-side with localStorage

// Website-specific functions
function getCategories() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT cat_id as id, cat_name as name, description FROM categories ORDER BY FIELD(cat_id, 4,1,2,3)");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

function getProducts($category_id = null) {
    global $pdo;
    try {
        if ($category_id) {
            $stmt = $pdo->prepare("
                SELECT p.prod_id as id, p.prod_name as name, p.price, p.stock, p.image, p.description,
                       c.cat_name as category_name
                FROM products p
                JOIN categories c ON p.cat_id = c.cat_id
                WHERE p.cat_id = ? AND p.stock > 0
                ORDER BY p.prod_name
            ");
            $stmt->execute([$category_id]);
        } else {
            $stmt = $pdo->query("
                SELECT p.prod_id as id, p.prod_name as name, p.price, p.stock, p.image, p.description,
                       c.cat_name as category_name
                FROM products p
                JOIN categories c ON p.cat_id = c.cat_id
                WHERE p.stock > 0
                ORDER BY p.prod_name
            ");
        }
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}



$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = isset($_GET['search']) ? clean($_GET['search']) : '';

$products = [];
$categories = getCategories();
$current_category = null;

if ($category_id) {
    $products = getProducts($category_id);
    $current_category = array_filter($categories, function($cat) use ($category_id) {
        return $cat['id'] == $category_id;
    });
    $current_category = reset($current_category);
} elseif ($search) {
    // Implement search functionality
    try {
        $stmt = $pdo->prepare("
            SELECT p.prod_id as id, p.prod_name as name, p.price, p.stock, p.image, p.description,
                   c.cat_name as category_name
            FROM products p
            JOIN categories c ON p.cat_id = c.cat_id
            WHERE p.stock > 0 AND (p.prod_name LIKE ? OR p.description LIKE ? OR c.cat_name LIKE ?)
        ");
        $search_term = "%$search%";
        $stmt->execute([$search_term, $search_term, $search_term]);
        $products = $stmt->fetchAll();
    } catch (PDOException $e) {
        $products = [];
    }
} else {
    $products = getProducts();
}

$page_title = $current_category ? $current_category['name'] : ($search ? "Search Results for '$search'" : 'All Products');
?>

<!-- Products listing page -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Beauty Cosmetics Store</title>
    <link rel="stylesheet" href="../css/universal.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;1,400&family=Work+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .products-page {
            padding: 80px 0 40px;
        }
        .products-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .product-categories-header-dropdown {
            margin-bottom: 20px;
            font-size: 1.5rem;
            font-weight: 500;
            color: #333;
        }
        .product-categories-header{
            text-align:center;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 12px;
            padding:12px;
            margin-bottom: 40px;
        }
       
        
        
        .add-to-cart-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #e83e8c;
            color: white;
            border: none;
            border-radius: 8px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: all 0.3s ease;
        }
        .add-to-cart-btn.loading {
            opacity: 0.6;
            cursor: not-allowed;
            animation: spin 1s linear infinite;
        }
        .add-to-cart-btn.success {
            background: #28a745;
            opacity: 1;
        }
        .add-to-cart-btn.success i {
            display: none;
        }
        .add-to-cart-btn.success::after {
            content: '✓';
            font-weight: bold;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .product-card:hover .add-to-cart-btn {
            opacity: 1;
        }
        .product-info {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.9);
            padding: 20px;
        }
        .product-info h3 {
            margin: 0 0 8px 0;
            font-size: 18px;
            font-weight: 600;
        }
        .category {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .price {
            font-size: 20px;
            font-weight: 700;
            color: #e83e8c;
            margin-bottom: 8px;
        }
        .stock {
            font-size: 12px;
            color: #666;
        }
        .filters {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 40px;
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 10px 20px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .filter-btn.active, .filter-btn:hover {
            border-color: #e83e8c;
            color: #e83e8c;
        }
        .cart-body.has-items {
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 300px;
        }
        .cart-items-wrapper {
            flex: 1;
            overflow-y: auto;
            min-height: 0; /* Allow flex item to shrink below content size */
        }
        .cart-items {
            /* Container for cart items - no overflow here */
        }
        .cart-total {
            flex-shrink: 0;
            margin-top: auto;
        }
        .checkout-btn {
            flex-shrink: 0;
            margin-top: 10px;
        }

        /* Responsive adjustments for small screens */
        @media (max-height: 500px) {
            .cart-body.has-items {
                min-height: 250px;
            }
        }

        /* Mobile responsive adjustments */
        @media (max-width: 768px) {
            .cart-body.has-items {
                min-height: 200px;
            }
            .cart-items-wrapper {
                flex: 1;
            }
        }
        .cart-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
       
        .item-details {
            flex: 1;
        }
        .item-details h4 {
            margin: 0 0 5px 0;
            font-size: 16px;
        }
        .item-details p {
            margin: 2px 0;
            font-size: 14px;
            color: #666;
        }
        .subtotal {
            font-weight: bold;
            color: #000 !important;
        }
      
        
        .remove-btn:hover {
            background: #f0f0f0;
            color: #666;
        }
        .cart-total {
            padding: 15px;
            border-top: 2px solid #eee;
            text-align: center;
            font-size: 18px;
        }
        .checkout-btn {
            background: #e83e8c;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 25px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 600;
            margin: 15px;
            transition: background 0.3s ease;
        }
        .checkout-btn:hover {
            background: #d63384;
        }
        
    </style>
</head>
<body>

  <!-- OVERLAY -->
    <div class="overlay" id="overlay" onclick="closeAllDrawers()"></div>

    <!-- MOBILE SIDEBAR -->
    <div class="drawer sidebar-drawer" id="sidebar">
        <div class="sidebar-header">
            <i class="fa-solid fa-xmark" onclick="closeAllDrawers()"></i>
            <div class="brand">true.kind.</div>
        </div>
        <div class="sidebar-links">
            <a href="products.php">Shop</a>
            <a href="#">Philosophy</a>
            <a href="#">Gallery</a>
            <a href="#">Journal</a>
            <a href="#">Sign Up/Login</a>
        </div>
        <div class="sidebar-footer">
            <div class="social-circles">
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-pinterest-p"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-facebook-f"></i></a>
            </div>
            <div class="contact-info">
                <strong>CONTACT US</strong>
                truekind@seventurns.in<br>
                +91 89399 97071
            </div>
        </div>
    </div>

    <!-- CART DRAWER -->
    <div class="drawer cart-drawer" id="cart-drawer">
        <div class="drawer-header">
            <h2>Cart<sup>(0)</sup></h2>
            <i class="fa-solid fa-xmark" onclick="closeAllDrawers()"></i>
        </div>
        <div class="cart-body" id="cart-body">
            <!-- Content will be injected instantly by JavaScript -->
        </div>
    </div>

    <!-- NAVBAR -->
    <nav class="navbar" id="navbar">
        <!-- Mobile Left Icons -->
        <div class="mobile-icons-left">
            <i class="fas fa-bars" onclick="openSidebar()"></i>
            <i class="fas fa-search search-trigger" onclick="toggleSearch(event)"></i>
        </div>

        <a href="index.php"><div class="nav-logo">beauty</div></a>

        <div class="nav-center" id="nav-center">
            <ul class="nav-links" id="nav-links">
                <li class="has-dropdown">Shop
                    <!-- Mega Menu Dropdown -->
                    <div class="dropdown-menu">
                        <div class="dropdown-categories-wrapper-1">
                        <a href="products.php"><div class="product-categories-header-dropdown" onmouseover="updateMegaImg('https://img.freepik.com/free-vector/cosmetics-shop-with-products-makeup-skincare-perfume-shelves-cartoon-interior-beauty-store-with-cashbox-counter-showcases-with-lotion-bottles-skin-care-goods-lipsticks_107791-4377.jpg?semt=ais_incoming&w=740&q=80')">Go to Shop <i class="fas fa-arrow-right"></i></div></a>
                        <div class="dropdown-categories">
                            <a href="products.php?category=1"><div onmouseover="updateMegaImg('https://www.makeupcityshop.com/cdn/shop/products/maybelline---color-sensational-liquid-matte-lipstick---the-nudes-collection---nu-08---nude-shot.jpg?v=1651132915')">Lipsticks</div></a>
                            <a href="products.php?category=2"><div onmouseover="updateMegaImg('https://www.thesmallthingsblog.com/wp-content/uploads/2020/03/medium-foundations-3.jpg')">Foundation</div></a>
                            <a href="products.php?category=3"><div onmouseover="updateMegaImg('https://asavir.pk/wp-content/uploads/2024/02/IMG_20220906_170020.jpg')">Imitation Jewelery</div></a>
                        </div>
                        </div>
                        <div class="dropdown-image-container">
                            <img id="mega-img" src="https://img.freepik.com/free-vector/cosmetics-shop-with-products-makeup-skincare-perfume-shelves-cartoon-interior-beauty-store-with-cashbox-counter-showcases-with-lotion-bottles-skin-care-goods-lipsticks_107791-4377.jpg?semt=ais_incoming&w=740&q=80" alt="Category Preview">
                        </div>
                    </div>
                </li>
                <li>Sale</li>
                <li>About Us</li>
            </ul>
            
            <!-- Search Input (Hidden by default) -->
            <div class="search-container" id="search-container">
                <input type="text" placeholder="Search for products, categories..." id="search-input">
            </div>
        </div>

        <div class="nav-icons">
            <i class="fas fa-search desktop-search search-trigger" onclick="toggleSearch(event)"></i>
            <div class="user-avatar">A</div>
            <i class="fas fa-shopping-bag" onclick="openCart()"></i>
        </div>
    </nav>

    <!-- Mobile Search Bar -->
    <div class="search-container-mob">
        <input type="text" placeholder="Search for products, categories..." id="search-input-mob">
    </div>

    <main class="products-page">
        <div class="container">
            <div class="products-header">
                <h1><?php echo htmlspecialchars($page_title); ?></h1>
                <p>Discover our premium beauty products</p>
            </div>

            <!-- Product Categories Header -->
            <h2 class="product-categories-header">Product Categories</h2>

            <!-- Category Filters -->
            <div class="filters">
                <button class="filter-btn <?php echo !$category_id && !$search ? 'active' : ''; ?>" onclick="window.location.href='products.php'">
                    All Products
                </button>
                <?php foreach ($categories as $cat): ?>
                    <button class="filter-btn <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>"
                            onclick="window.location.href='products.php?category=<?php echo $cat['id']; ?>'">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Products Grid -->
            <div class="products-grid">
                <?php if (empty($products)): ?>
                    <div class="no-products" style="grid-column: 1 / -1; text-align: center; padding: 60px 20px;">
                        <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                        <h3>No products found</h3>
                        <p><?php echo $search ? 'Try a different search term' : 'Products will be available soon'; ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if ($product['image']): ?>
                                    <?php if (filter_var($product['image'], FILTER_VALIDATE_URL)): ?>
                                        <img src="<?php echo htmlspecialchars($product['image']); ?>"
                                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php elseif (file_exists(UPLOAD_DIR_PRODUCTS . $product['image'])): ?>
                                        <img src="<?php echo SITE_URL; ?>/uploads/products/<?php echo htmlspecialchars($product['image']); ?>"
                                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/300x300?text=No+Image" alt="No Image">
                                    <?php endif; ?>
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/300x300?text=No+Image" alt="No Image">
                                <?php endif; ?>
                                <button class="add-to-cart-btn" onclick="event.stopPropagation(); addToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>', <?php echo $product['price']; ?>, '<?php echo $product['image'] ? (filter_var($product['image'], FILTER_VALIDATE_URL) ? $product['image'] : '../../../uploads/products/' . $product['image']) : 'https://via.placeholder.com/60x60?text=No+Img'; ?>', this)">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="category"><?php echo htmlspecialchars($product['category_name']); ?></p>
                                <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                                <p class="stock">Stock: <?php echo $product['stock']; ?> available</p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer>
        <div class="footer-grid">
            <div class="footer-col">
                <h4>Categories</h4>
                <ul>
                    <?php $categories = getCategories(); ?>
                    <?php foreach ($categories as $cat): ?>
                        <li><a href="products.php?category=<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="products.php?sale=1">Sale</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Customer Service</h4>
                <ul>
                    <li><a href="#">FAQ</a></li>
                    <li><a href="#">Shipping</a></li>
                    <li><a href="#">Contact</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Information</h4>
                <ul>
                    <li><a href="#">Return and Refunds</a></li>
                    <li><a href="#">Legal Area</a></li>
                    <li><a href="#">About us</a></li>
                    <li><a href="#">Theme Features</a></li>
                </ul>
            </div>
            <div class="footer-col" style="flex: 1.5;">
                <h4>About Us</h4>
                <p>We could not have created this demo without the help of an amazing source of content and products. Visit our about page to find out where all the products used in this demo came from.</p>
                <a href="#" class="underlined">About us</a>
            </div>
        </div>

        <div class="footer-bottom-bar">
            <div class="region-selector">
                🇸🇪 SE / SEK <i class="fas fa-chevron-down" style="font-size: 10px; margin-left: 5px;"></i>
            </div>
            <div class="footer-socials">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-pinterest-p"></i></a>
            </div>
            <div class="payment-icons">
                <!-- Using FontAwesome CC icons as placeholders for the actual images in the screenshot -->
                <i class="fab fa-cc-visa" style="color: #fff; font-size: 24px;"></i>
                <i class="fab fa-cc-mastercard" style="color: #fff; font-size: 24px;"></i>
                <i class="fab fa-cc-amex" style="color: #fff; font-size: 24px;"></i>
                <i class="fab fa-cc-paypal" style="color: #fff; font-size: 24px;"></i>
                <i class="fab fa-cc-discover" style="color: #fff; font-size: 24px;"></i>
            </div>
        </div>

        <div class="big-beauty-text">
            <h1>beauty</h1>
        </div>
    </footer>

    <script>
        // Unified client-side cart management using localStorage
        let cart = [];
        try {
            const cartData = localStorage.getItem('beauty_cart');
            cart = cartData ? JSON.parse(cartData) : [];
        } catch (error) {
            console.error('Error loading cart from localStorage:', error);
            cart = [];
        }

        // Save & update functions
        function saveCart() {
            localStorage.setItem('beauty_cart', JSON.stringify(cart));
            updateCartCount();
            updateCartDisplay();
        }

        // Add to cart (instant update)
        window.addToCart = function(id, name, price, image, button) {
            try {
                if (button && button.disabled) return;

            // Loading state
            if (button) {
                button.disabled = true;
                button.classList.add('loading');
            }

            // Add item to memory
            const existing = cart.find(item => item.id == id);
            if (existing) {
                existing.quantity += 1;
            } else {
                cart.push({
                    id: id,
                    name: name,
                    price: parseFloat(price),
                    image: image || 'https://via.placeholder.com/60x60?text=No+Img',
                    quantity: 1
                });
            }

            // Save and update UI instantly
            saveCart();

            // Success animation
            if (button) {
                setTimeout(() => {
                    button.classList.remove('loading');
                    button.classList.add('success');
                    setTimeout(() => {
                        button.classList.remove('success');
                        button.disabled = false;
                    }, 1500);
                }, 300);
            }
            } catch (error) {
                console.error('Error in addToCart:', error);
                alert('Error adding item to cart: ' + error.message);
                if (button) {
                    button.disabled = false;
                    button.classList.remove('loading');
                }
            }
        }

        // Remove from cart
        window.removeFromCart = function(id) {
            cart = cart.filter(item => item.id != id);
            saveCart();
        }

        // Update badge count
        window.updateCartCount = function() {
            const count = cart.reduce((sum, item) => sum + item.quantity, 0);
            const badge = document.querySelector('.fa-shopping-bag .cart-count');
            const headerSup = document.querySelector('.drawer-header h2 sup');

            // Update Badge
            if (count > 0) {
                if (badge) badge.textContent = count;
                else {
                    const span = document.createElement('span');
                    span.className = 'cart-count';
                    span.textContent = count;
                    document.querySelector('.fa-shopping-bag').appendChild(span);
                }
            } else if (badge) badge.remove();

            // Update Header
            if (headerSup) headerSup.textContent = `(${count})`;
        }

        // Render cart drawer
        window.updateCartDisplay = function() {
            const cartBody = document.getElementById('cart-body');
            if (!cartBody) return;

            if (cart.length === 0) {
                cartBody.classList.remove('has-items');
                cartBody.innerHTML = `
                    <h1>Your cart is <br><em>empty</em></h1>
                    <button class="browse-btn" onclick="closeAllDrawers()">
                        Browse Products Here
                    <div class="arrow-circle"><i class="fas fa-arrow-right"></i></div>
                    </button>
                `;
                return;
            }

            cartBody.classList.add('has-items');
            let total = 0;
            let itemsHtml = '';

            cart.forEach(item => {
                const subtotal = item.price * item.quantity;
                total += subtotal;
                itemsHtml += `
                    <div class="cart-item">
                        <img src="${item.image || 'https://via.placeholder.com/60x60?text=No+Img'}" alt="${item.name}">
                        <div class="item-details">
                            <h4>${item.name}</h4>
                            <p>$${item.price.toFixed(2)} × ${item.quantity}</p>
                            <p class="subtotal">$${subtotal.toFixed(2)}</p>
                        </div>
                        <button onclick="removeFromCart(${item.id})" class="remove-btn"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                `;
            });

            let html = `
                <div class="cart-items-wrapper">
                    
                        ${itemsHtml}
                    
                </div>
                <div class="cart-footer">
                    <div class="cart-total"><strong>Total: $${total.toFixed(2)}</strong></div>
                    <button class="checkout-btn" onclick="window.location.href='checkout.php'">
                        CHECKOUT
                        <div class="arrow-circle"><i class="fas fa-arrow-right"></i></div>
                    </button>
                </div>
            `;
            cartBody.innerHTML = html;
        }

        // Initialize on load
        document.addEventListener('DOMContentLoaded', () => {
            updateCartCount();
            updateCartDisplay();
        });
    </script>
    <script src="../js/navbar.js"></script>
</body>
</html>