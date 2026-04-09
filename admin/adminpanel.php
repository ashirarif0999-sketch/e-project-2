<?php
$page = $_GET['page'] ?? 'dashboard';
$page_title = 'Admin Panel';

require_once '../includes/db.php';
require_once '../includes/functions.php';

// Handle login page separately
if ($page === 'login') {
    // Check if already logged in
    if (is_admin_logged_in()) {
        redirect('adminpanel.php?page=dashboard');
    }

    // Handle login
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = clean($_POST['username']);
        $password = $_POST['password'];

        if (empty($username) || empty($password)) {
            set_flash('error', 'Please fill in all fields.');
        } else {
            try {
                $stmt = $pdo->prepare("SELECT admin_id, username, password, full_name FROM admin WHERE username = ?");
                $stmt->execute([$username]);
                $admin = $stmt->fetch();

                if ($admin && md5($password) === $admin['password']) {
                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_name'] = $admin['full_name'];

                    set_flash('success', 'Welcome back, ' . $admin['full_name'] . '!');
                    redirect('adminpanel.php?page=dashboard');
                } else {
                    set_flash('error', 'Invalid username or password.');
                }
            } catch (PDOException $e) {
                set_flash('error', 'Login failed. Please try again.');
            }
        }
    }

    // Login page HTML
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
        <style>
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .login-container {
                background: white;
                border-radius: 15px;
                box-shadow: 0 15px 35px rgba(0,0,0,0.1);
                padding: 40px;
                width: 100%;
                max-width: 400px;
            }
            .login-header {
                text-align: center;
                margin-bottom: 30px;
            }
            .login-header i {
                font-size: 3rem;
                color: #e83e8c;
                margin-bottom: 15px;
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="login-header">
                <i class="fas fa-user-shield"></i>
                <h2>Admin Login</h2>
                <p class="text-muted"><?php echo SITE_NAME; ?></p>
            </div>

            <?php
            $flash = get_flash();
            if ($flash):
            ?>
            <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
                <?php echo $flash['message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label">
                        <i class="fas fa-user"></i> Username
                    </label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </div>
            </form>

            <div class="text-center mt-3">
                <small class="text-muted">
                    Default credentials: admin / admin123
                </small>
            </div>

            <div class="text-center mt-3">
                <a href="<?php echo SITE_URL; ?>/index.php" class="text-decoration-none">
                    <i class="fas fa-arrow-left"></i> Back to Store
                </a>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
    exit;
}

// Require admin login for all other pages
if ($page === 'logout') {
    // Destroy session
    session_destroy();
    // Redirect to login
    set_flash('success', 'You have been logged out successfully.');
    redirect('adminpanel.php?page=login');
}
require_admin();

// Handle delete actions
if ($page === 'category_delete') {
    // Get category ID
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$id) {
        set_flash('error', 'Invalid category ID.');
        redirect('adminpanel.php?page=categories');
    }

    // Check if category exists and get its data
    try {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE cat_id = ?");
        $stmt->execute([$id]);
        $category = $stmt->fetch();

        if (!$category) {
            set_flash('error', 'Category not found.');
            redirect('adminpanel.php?page=categories');
        }
    } catch (PDOException $e) {
        set_flash('error', 'Database error.');
        redirect('adminpanel.php?page=categories');
    }

    // Check if category has products
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE cat_id = ?");
        $stmt->execute([$id]);
        $product_count = $stmt->fetch()['count'];

        if ($product_count > 0) {
            set_flash('error', 'Cannot delete category. It contains ' . $product_count . ' product(s). Please delete or move the products first.');
            redirect('adminpanel.php?page=categories');
        }
    } catch (PDOException $e) {
        set_flash('error', 'Database error.');
        redirect('adminpanel.php?page=categories');
    }

    // Delete the category
    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Delete category
        $stmt = $pdo->prepare("DELETE FROM categories WHERE cat_id = ?");
        $stmt->execute([$id]);

        // Delete category image if exists
        if (!empty($category['image']) && file_exists(UPLOAD_DIR_CATEGORIES . $category['image'])) {
            unlink(UPLOAD_DIR_CATEGORIES . $category['image']);
        }

        $pdo->commit();

        set_flash('success', 'Category deleted successfully.');
    } catch (PDOException $e) {
        $pdo->rollBack();
        set_flash('error', 'Failed to delete category.');
    }

    redirect('adminpanel.php?page=categories');
}

if ($page === 'product_delete') {
    // Get product ID
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$id) {
        set_flash('error', 'Invalid product ID.');
        redirect('adminpanel.php?page=products');
    }

    // Check if product exists and get its data
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE prod_id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) {
            set_flash('error', 'Product not found.');
            redirect('adminpanel.php?page=products');
        }
    } catch (PDOException $e) {
        set_flash('error', 'Database error.');
        redirect('adminpanel.php?page=products');
    }

    // Check if product has been ordered
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM order_items WHERE prod_id = ?");
        $stmt->execute([$id]);
        $order_count = $stmt->fetch()['count'];

        if ($order_count > 0) {
            set_flash('error', 'Cannot delete product. It has been ordered ' . $order_count . ' time(s). You can set it as inactive instead.');
            redirect('adminpanel.php?page=products');
        }
    } catch (PDOException $e) {
        set_flash('error', 'Database error.');
        redirect('adminpanel.php?page=products');
    }

    // Delete the product
    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Delete product
        $stmt = $pdo->prepare("DELETE FROM products WHERE prod_id = ?");
        $stmt->execute([$id]);

        // Delete product image if exists
        if (!empty($product['image']) && file_exists(UPLOAD_DIR_PRODUCTS . $product['image'])) {
            unlink(UPLOAD_DIR_PRODUCTS . $product['image']);
        }

        $pdo->commit();

        set_flash('success', 'Product deleted successfully.');
    } catch (PDOException $e) {
        $pdo->rollBack();
        set_flash('error', 'Failed to delete product.');
    }

    redirect('adminpanel.php?page=products');
}

// Set page title based on page
switch ($page) {
    case 'dashboard':
        $page_title = 'Admin Dashboard';
        break;
    case 'categories':
    case 'category_add':
    case 'category_edit':
    case 'category_delete':
        $page_title = 'Categories';
        break;
    case 'products':
    case 'product_add':
    case 'product_edit':
    case 'product_delete':
        $page_title = 'Products';
        break;
    case 'orders':
    case 'order_view':
        $page_title = 'Orders';
        break;
    case 'customers':
    case 'customer_view':
        $page_title = 'Customers';
        break;
    case 'reports':
        $page_title = 'Reports';
        break;
    case 'backup':
        $page_title = 'Database Backup';
        break;
    case 'maintenance':
        $page_title = 'Database Maintenance';
        break;
    case 'logout':
        $page_title = 'Logout';
        break;
    default:
        $page_title = 'Admin Dashboard';
        $page = 'dashboard';
}

// Handle POST requests based on page
switch ($page) {
    case 'category_add':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = clean($_POST['name']);
            $description = clean($_POST['description']);

            // Validation
            $errors = [];
            if (empty($name)) {
                $errors[] = 'Category name is required.';
            }

            // Check if category name already exists
            if (!empty($name)) {
                try {
                    $stmt = $pdo->prepare("SELECT cat_id FROM categories WHERE cat_name = ?");
                    $stmt->execute([$name]);
                    if ($stmt->fetch()) {
                        $errors[] = 'Category name already exists.';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Database error occurred.';
                }
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO categories (cat_name, description) VALUES (?, ?)");
                    $stmt->execute([$name, $description]);

                    set_flash('success', 'Category added successfully.');
                    redirect('adminpanel.php?page=categories');
                } catch (PDOException $e) {
                    set_flash('error', 'Failed to add category.');
                }
            } else {
                set_flash('error', implode('<br>', $errors));
            }
        }
        break;

    case 'category_edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)$_POST['id'];
            $name = clean($_POST['name']);
            $description = clean($_POST['description']);

            // Validation
            $errors = [];
            if (empty($name)) {
                $errors[] = 'Category name is required.';
            }

            // Check if category name already exists (excluding current category)
            if (!empty($name)) {
                try {
                    $stmt = $pdo->prepare("SELECT cat_id FROM categories WHERE cat_name = ? AND cat_id != ?");
                    $stmt->execute([$name, $id]);
                    if ($stmt->fetch()) {
                        $errors[] = 'Category name already exists.';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Database error occurred.';
                }
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("UPDATE categories SET cat_name = ?, description = ? WHERE cat_id = ?");
                    $stmt->execute([$name, $description, $id]);

                    set_flash('success', 'Category updated successfully.');
                    redirect('adminpanel.php?page=categories');
                } catch (PDOException $e) {
                    set_flash('error', 'Failed to update category.');
                }
            } else {
                set_flash('error', implode('<br>', $errors));
            }
        }
        break;

    case 'product_add':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $category_id = (int)$_POST['category_id'];
            $name = clean($_POST['name']);
            $description = clean($_POST['description']);
            $price = (float)$_POST['price'];
            $stock = (int)$_POST['stock'];

            // Validation
            $errors = [];
            if (empty($category_id)) {
                $errors[] = 'Please select a category.';
            }
            if (empty($name)) {
                $errors[] = 'Product name is required.';
            }
            if ($price <= 0) {
                $errors[] = 'Price must be greater than 0.';
            }
            if ($stock < 0) {
                $errors[] = 'Stock cannot be negative.';
            }

            // Handle image upload
            $image_name = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($_FILES['image']['type'], $allowed_types)) {
                    $errors[] = 'Only JPEG, PNG, and GIF images are allowed.';
                } elseif ($_FILES['image']['size'] > $max_size) {
                    $errors[] = 'Image size must be less than 5MB.';
                } else {
                    $image_name = time() . '_' . basename($_FILES['image']['name']);
                    $upload_path = UPLOAD_DIR_PRODUCTS . $image_name;

                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $errors[] = 'Failed to upload image.';
                    }
                }
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO products (cat_id, prod_name, description, price, image, stock) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$category_id, $name, $description, $price, $image_name, $stock]);

                    set_flash('success', 'Product added successfully.');
                    redirect('adminpanel.php?page=products');
                } catch (PDOException $e) {
                    if (!empty($image_name) && file_exists(UPLOAD_DIR_PRODUCTS . $image_name)) {
                        unlink(UPLOAD_DIR_PRODUCTS . $image_name);
                    }
                    set_flash('error', 'Failed to add product.');
                }
            } else {
                set_flash('error', implode('<br>', $errors));
            }
        }
        break;

    case 'product_edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)$_POST['id'];
            $category_id = (int)$_POST['category_id'];
            $name = clean($_POST['name']);
            $description = clean($_POST['description']);
            $price = (float)$_POST['price'];
            $stock = (int)$_POST['stock'];

            // Validation
            $errors = [];
            if (empty($category_id)) {
                $errors[] = 'Please select a category.';
            }
            if (empty($name)) {
                $errors[] = 'Product name is required.';
            }
            if ($price <= 0) {
                $errors[] = 'Price must be greater than 0.';
            }
            if ($stock < 0) {
                $errors[] = 'Stock cannot be negative.';
            }

            // Handle image upload
            $image_name = $_POST['current_image']; // Keep existing image by default
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($_FILES['image']['type'], $allowed_types)) {
                    $errors[] = 'Only JPEG, PNG, and GIF images are allowed.';
                } elseif ($_FILES['image']['size'] > $max_size) {
                    $errors[] = 'Image size must be less than 5MB.';
                } else {
                    $new_image_name = time() . '_' . basename($_FILES['image']['name']);
                    $upload_path = UPLOAD_DIR_PRODUCTS . $new_image_name;

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        // Delete old image if exists
                        if (!empty($_POST['current_image']) && file_exists(UPLOAD_DIR_PRODUCTS . $_POST['current_image'])) {
                            unlink(UPLOAD_DIR_PRODUCTS . $_POST['current_image']);
                        }
                        $image_name = $new_image_name;
                    } else {
                        $errors[] = 'Failed to upload image.';
                    }
                }
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("UPDATE products SET cat_id = ?, prod_name = ?, description = ?, price = ?, image = ?, stock = ?, updated_at = NOW() WHERE prod_id = ?");
                    $stmt->execute([$category_id, $name, $description, $price, $image_name, $stock, $id]);

                    set_flash('success', 'Product updated successfully.');
                    redirect('adminpanel.php?page=products');
                } catch (PDOException $e) {
                    // Clean up new image if update failed
                    if ($image_name !== $_POST['current_image'] && !empty($image_name) && file_exists(UPLOAD_DIR_PRODUCTS . $image_name)) {
                        unlink(UPLOAD_DIR_PRODUCTS . $image_name);
                    }
                    set_flash('error', 'Failed to update product.');
                }
            } else {
                set_flash('error', implode('<br>', $errors));
            }
        }
        break;

    case 'orders':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['status'])) {
            $order_id = (int)$_POST['order_id'];
            $status = clean($_POST['status']);

            $valid_statuses = ['pending', 'completed', 'cancelled'];
            if (!in_array($status, $valid_statuses)) {
                set_flash('error', 'Invalid status.');
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
                    $stmt->execute([$status, $order_id]);
                    set_flash('success', 'Order status updated successfully.');
                } catch (PDOException $e) {
                    set_flash('error', 'Failed to update order status.');
                }
            }
            redirect('adminpanel.php?page=orders');
        }
        break;

    case 'backup':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['backup'])) {
            try {
                // Get all tables
                $tables = [];
                $stmt = $pdo->query("SHOW TABLES");
                while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                    $tables[] = $row[0];
                }

                $backup_content = "-- ============================================\n";
                $backup_content .= "-- Jenny's Cosmetics & Imitation Jewelry\n";
                $backup_content .= "-- Database Backup - " . date('Y-m-d H:i:s') . "\n";
                $backup_content .= "-- ============================================\n\n";

                foreach ($tables as $table) {
                    // Get table structure
                    $stmt = $pdo->query("SHOW CREATE TABLE `$table`");
                    $create_table = $stmt->fetch(PDO::FETCH_ASSOC);
                    $backup_content .= "-- Table structure for `$table`\n";
                    $backup_content .= $create_table['Create Table'] . ";\n\n";

                    // Get table data
                    $stmt = $pdo->query("SELECT * FROM `$table`");
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if (!empty($rows)) {
                        $backup_content .= "-- Data for `$table`\n";
                        foreach ($rows as $row) {
                            $values = [];
                            foreach ($row as $value) {
                                $values[] = $pdo->quote($value);
                            }
                            $backup_content .= "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n";
                        }
                        $backup_content .= "\n";
                    }
                }

                // Create backup file
                $backup_filename = 'jenny_store_backup_' . date('Y-m-d_H-i-s') . '.sql';
                $backup_path = '../backups/' . $backup_filename;

                // Create backups directory if it doesn't exist
                if (!is_dir('../backups')) {
                    mkdir('../backups', 0755, true);
                }

                // Save backup file
                if (file_put_contents($backup_path, $backup_content)) {
                    // Force download
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="' . $backup_filename . '"');
                    header('Content-Length: ' . filesize($backup_path));
                    readfile($backup_path);

                    // Clean up file after download (optional)
                    // unlink($backup_path);

                    exit;
                } else {
                    set_flash('error', 'Failed to create backup file.');
                }

            } catch (PDOException $e) {
                set_flash('error', 'Backup failed: ' . $e->getMessage());
            }
        }
        break;
}

// Get dashboard stats if needed
$stats = ['categories' => 0, 'products' => 0, 'orders' => 0, 'customers' => 0];
$recent_orders = [];
if ($page === 'dashboard') {
    try {
        // Total categories
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
        $stats['categories'] = $stmt->fetch()['total'];

        // Total products
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
        $stats['products'] = $stmt->fetch()['total'];

        // Total orders
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
        $stats['orders'] = $stmt->fetch()['total'];

        // Total customers
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM customers");
        $stats['customers'] = $stmt->fetch()['total'];

        // Recent orders
        $stmt = $pdo->query("SELECT o.order_id, c.name, o.total_amount, o.status, o.order_date
                            FROM orders o
                            JOIN customers c ON o.cust_id = c.cust_id
                            ORDER BY o.order_date DESC LIMIT 5");
        $recent_orders = $stmt->fetchAll();

    } catch (PDOException $e) {
        // Keep default values set above
        $recent_orders = [];
    }
}

// Get categories data if needed
$categories = [];
$search = '';
$status_filter = '';
if ($page === 'categories') {
    // Handle search and filtering
    $search = isset($_GET['search']) ? clean($_GET['search']) : '';
    $status_filter = isset($_GET['status']) ? clean($_GET['status']) : '';

    // Build query
    $query = "SELECT * FROM categories WHERE 1=1";
    $params = [];

    if (!empty($search)) {
        $query .= " AND (name LIKE ? OR description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($status_filter !== '') {
        $query .= " AND status = ?";
        $params[] = $status_filter;
    }

    $query .= " ORDER BY cat_name";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $categories = $stmt->fetchAll();
    } catch (PDOException $e) {
        $categories = [];
    }
}

// Get category data for edit
$category = null;
if ($page === 'category_edit') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$id) {
        set_flash('error', 'Invalid category ID.');
        redirect('adminpanel.php?page=categories');
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE cat_id = ?");
        $stmt->execute([$id]);
        $category = $stmt->fetch();

        if (!$category) {
            set_flash('error', 'Category not found.');
            redirect('adminpanel.php?page=categories');
        }
    } catch (PDOException $e) {
        set_flash('error', 'Database error.');
        redirect('adminpanel.php?page=categories');
    }
}

// Get products data if needed
$products = [];
$product_categories = [];
$product_search = '';
$product_category_filter = 0;
$product_status_filter = '';
if ($page === 'products') {
    // Handle search and filtering
    $product_search = isset($_GET['search']) ? clean($_GET['search']) : '';
    $product_category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
    $product_status_filter = isset($_GET['status']) ? clean($_GET['status']) : '';

    // Get categories for filter dropdown
    try {
        $product_categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
    } catch (PDOException $e) {
        $product_categories = [];
    }

    // Build query
    $query = "SELECT p.*, c.cat_name as category_name FROM products p JOIN categories c ON p.cat_id = c.cat_id WHERE 1=1";
    $params = [];

    if (!empty($product_search)) {
        $query .= " AND (p.prod_name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$product_search%";
        $params[] = "%$product_search%";
    }

    if ($product_category_filter > 0) {
        $query .= " AND p.cat_id = ?";
        $params[] = $product_category_filter;
    }

    $query .= " ORDER BY p.created_at DESC";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $products = $stmt->fetchAll();
    } catch (PDOException $e) {
        $products = [];
    }
}

// Get product data for edit
$product = null;
if ($page === 'product_edit') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$id) {
        set_flash('error', 'Invalid product ID.');
        redirect('adminpanel.php?page=products');
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE prod_id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product) {
            set_flash('error', 'Product not found.');
            redirect('adminpanel.php?page=products');
        }
    } catch (PDOException $e) {
        set_flash('error', 'Database error.');
        redirect('adminpanel.php?page=products');
    }

    // Get categories for dropdown
    try {
        $product_categories = $pdo->query("SELECT cat_id, cat_name FROM categories ORDER BY cat_name")->fetchAll();
    } catch (PDOException $e) {
        $product_categories = [];
    }
}

// Get categories for product add
if ($page === 'product_add') {
    try {
        $product_categories = $pdo->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY name")->fetchAll();
    } catch (PDOException $e) {
        $product_categories = [];
    }
}

// Get orders data if needed
$orders = [];
$order_search = '';
$order_status_filter = '';
$order_date_from = '';
$order_date_to = '';
$total_orders = 0;
$total_revenue = 0;
if ($page === 'orders') {
    // Handle search and filtering
    $order_search = isset($_GET['search']) ? clean($_GET['search']) : '';
    $order_status_filter = isset($_GET['status']) ? clean($_GET['status']) : '';
    $order_date_from = isset($_GET['date_from']) ? clean($_GET['date_from']) : '';
    $order_date_to = isset($_GET['date_to']) ? clean($_GET['date_to']) : '';

    // Build query
    $query = "SELECT o.*, c.name as customer_name, c.email as customer_email
              FROM orders o
              JOIN customers c ON o.cust_id = c.cust_id WHERE 1=1";
    $params = [];

    if (!empty($order_search)) {
        $query .= " AND (c.name LIKE ? OR c.email LIKE ? OR o.order_id = ?)";
        $params[] = "%$order_search%";
        $params[] = "%$order_search%";
        $params[] = $order_search;
    }

    if (!empty($order_status_filter)) {
        $query .= " AND o.status = ?";
        $params[] = $order_status_filter;
    }

    if (!empty($order_date_from)) {
        $query .= " AND DATE(o.order_date) >= ?";
        $params[] = $order_date_from;
    }

    if (!empty($order_date_to)) {
        $query .= " AND DATE(o.order_date) <= ?";
        $params[] = $order_date_to;
    }

    $query .= " ORDER BY o.order_date DESC";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        // Calculate totals
        $total_orders = count($orders);
        $total_revenue = 0;
        foreach ($orders as $order) {
            $total_revenue += $order['total_amount'];
        }
    } catch (PDOException $e) {
        $orders = [];
    }
}

// Get order data for view
$order = null;
$order_items = [];
if ($page === 'order_view') {
    $order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$order_id) {
        set_flash('error', 'Invalid order ID.');
        redirect('adminpanel.php?page=orders');
    }

    try {
        $stmt = $pdo->prepare("SELECT o.*, c.name, c.email, c.address, c.work_phone, c.cell_no, c.dob
                              FROM orders o
                              JOIN customers c ON o.cust_id = c.cust_id
                              WHERE o.order_id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();

        if (!$order) {
            set_flash('error', 'Order not found.');
            redirect('adminpanel.php?page=orders');
        }

        // Get order items
        $stmt = $pdo->prepare("SELECT oi.*, p.prod_name as product_name, p.image as product_image
                              FROM order_items oi
                              JOIN products p ON oi.prod_id = p.prod_id
                              WHERE oi.order_id = ?");
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll();

    } catch (PDOException $e) {
        set_flash('error', 'Database error.');
        redirect('adminpanel.php?page=orders');
    }
}

// Handle order status update from view page
if ($page === 'order_view' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $status = clean($_POST['status']);
    $valid_statuses = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];

    if (!in_array($status, $valid_statuses)) {
        set_flash('error', 'Invalid status.');
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $order_id]);
            set_flash('success', 'Order status updated successfully.');
            // Refresh order data
            $order['status'] = $status;
        } catch (PDOException $e) {
            set_flash('error', 'Failed to update order status.');
        }
    }
}

// Get customers data if needed
$customers = [];
$customer_search = '';
$total_customers = 0;
$total_customer_orders = 0;
$total_customer_revenue = 0;
if ($page === 'customers') {
    // Handle search
    $customer_search = isset($_GET['search']) ? clean($_GET['search']) : '';

    // Build query
    $query = "SELECT c.*,
                     COUNT(o.order_id) as total_orders,
                     COALESCE(SUM(o.total_amount), 0) as total_spent,
                     MAX(o.order_date) as last_order_date
              FROM customers c
              LEFT JOIN orders o ON c.cust_id = o.cust_id";
    $params = [];

    if (!empty($customer_search)) {
        $query .= " WHERE (c.name LIKE ? OR c.email LIKE ? OR c.cell_no LIKE ?)";
        $params[] = "%$customer_search%";
        $params[] = "%$customer_search%";
        $params[] = "%$customer_search%";
    }

    $query .= " GROUP BY c.cust_id ORDER BY c.created_at DESC";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $customers = $stmt->fetchAll();

        // Calculate totals
        $total_customers = count($customers);
        $total_customer_orders = 0;
        $total_customer_revenue = 0;
        foreach ($customers as $customer) {
            $total_customer_orders += $customer['total_orders'];
            $total_customer_revenue += $customer['total_spent'];
        }
    } catch (PDOException $e) {
        $customers = [];
    }
}

// Get customer data for view
$customer = null;
$customer_orders = [];
if ($page === 'customer_view') {
    $customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$customer_id) {
        set_flash('error', 'Invalid customer ID.');
        redirect('adminpanel.php?page=customers');
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE cust_id = ?");
        $stmt->execute([$customer_id]);
        $customer = $stmt->fetch();

        if (!$customer) {
            set_flash('error', 'Customer not found.');
            redirect('adminpanel.php?page=customers');
        }

        // Get customer orders
        $stmt = $pdo->prepare("SELECT o.*, COUNT(oi.item_id) as item_count
                              FROM orders o
                              LEFT JOIN order_items oi ON o.order_id = oi.order_id
                              WHERE o.cust_id = ?
                              GROUP BY o.order_id
                              ORDER BY o.order_date DESC");
        $stmt->execute([$customer_id]);
        $customer_orders = $stmt->fetchAll();

        // Calculate customer stats
        $customer_total_orders = count($customer_orders);
        $customer_total_spent = 0;
        $customer_total_items = 0;
        foreach ($customer_orders as $ord) {
            $customer_total_spent += $ord['total_amount'];
            $customer_total_items += $ord['item_count'];
        }

    } catch (PDOException $e) {
        set_flash('error', 'Database error.');
        redirect('adminpanel.php?page=customers');
    }
}

// Get reports data if needed
$top_products = [];
$top_customers = [];
$sales_summary = [];
if ($page === 'reports') {
    // Get Top 10 Best Selling Products
    try {
        $stmt = $pdo->query("
            SELECT p.prod_id, p.prod_name, c.cat_name, SUM(oi.quantity) as total_sold, SUM(oi.price_at_purchase * oi.quantity) as total_revenue
            FROM products p
            JOIN categories c ON p.cat_id = c.cat_id
            JOIN order_items oi ON p.prod_id = oi.prod_id
            JOIN orders o ON oi.order_id = o.order_id
            WHERE o.status = 'completed'
            GROUP BY p.prod_id, p.prod_name, c.cat_name
            ORDER BY total_sold DESC
            LIMIT 10
        ");
        $top_products = $stmt->fetchAll();
    } catch (PDOException $e) {
        $top_products = [];
    }

    // Get Top 10 Customers
    try {
        $stmt = $pdo->query("
            SELECT c.cust_id, c.name, c.email, c.cell_no, COUNT(o.order_id) as total_orders, COALESCE(SUM(o.total_amount), 0) as total_spent
            FROM customers c
            LEFT JOIN orders o ON c.cust_id = o.cust_id
            WHERE o.status = 'completed' OR o.order_id IS NULL
            GROUP BY c.cust_id, c.name, c.email, c.cell_no
            ORDER BY total_spent DESC
            LIMIT 10
        ");
        $top_customers = $stmt->fetchAll();
    } catch (PDOException $e) {
        $top_customers = [];
    }

    // Get sales summary
    try {
        // Today's sales
        $stmt = $pdo->prepare("SELECT COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue
                              FROM orders WHERE DATE(order_date) = CURDATE() AND status = 'completed'");
        $stmt->execute();
        $sales_summary['today'] = $stmt->fetch();

        // This week's sales
        $stmt = $pdo->prepare("SELECT COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue
                              FROM orders WHERE YEARWEEK(order_date) = YEARWEEK(CURDATE()) AND status = 'completed'");
        $stmt->execute();
        $sales_summary['week'] = $stmt->fetch();

        // This month's sales
        $stmt = $pdo->prepare("SELECT COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue
                              FROM orders WHERE YEAR(order_date) = YEAR(CURDATE()) AND MONTH(order_date) = MONTH(CURDATE()) AND status = 'completed'");
        $stmt->execute();
        $sales_summary['month'] = $stmt->fetch();

        // All time sales
        $stmt = $pdo->query("SELECT COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue FROM orders WHERE status = 'completed'");
        $sales_summary['all'] = $stmt->fetch();

    } catch (PDOException $e) {
        $sales_summary = [
            'today' => ['orders' => 0, 'revenue' => 0],
            'week' => ['orders' => 0, 'revenue' => 0],
            'month' => ['orders' => 0, 'revenue' => 0],
            'all' => ['orders' => 0, 'revenue' => 0]
        ];
    }
}

// Get backup data if needed
$backups = [];
if ($page === 'backup') {
    $backup_dir = '../backups';
    if (is_dir($backup_dir)) {
        $files = scandir($backup_dir);
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
                $file_path = $backup_dir . '/' . $file;
                $backups[] = [
                    'filename' => $file,
                    'size' => filesize($file_path),
                    'date' => date('Y-m-d H:i:s', filemtime($file_path))
                ];
            }
        }
        // Sort by date descending
        usort($backups, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
    }
}

// Get maintenance data if needed
$message = '';
$message_type = '';
$maintenance_stats = ['tables' => [], 'total_size' => 0];
if ($page === 'maintenance') {
    // Get database statistics
    try {
        // Table sizes
        $stmt = $pdo->query("
            SELECT
                table_name,
                ROUND((data_length + index_length) / 1024 / 1024, 2) as size_mb,
                table_rows
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
            ORDER BY (data_length + index_length) DESC
        ");
        $maintenance_stats['tables'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Total database size
        $stmt = $pdo->query("
            SELECT
                ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as total_size_mb
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
        ");
        $maintenance_stats['total_size'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_size_mb'];

    } catch (PDOException $e) {
        // Keep default values set above
    }
}

// Handle maintenance POST
if ($page === 'maintenance' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            case 'optimize':
                // Optimize all tables
                $tables = [];
                $stmt = $pdo->query("SHOW TABLES");
                while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                    $tables[] = $row[0];
                }

                $optimized_tables = [];
                foreach ($tables as $table) {
                    $pdo->exec("OPTIMIZE TABLE `$table`");
                    $optimized_tables[] = $table;
                }

                $message = 'Successfully optimized ' . count($optimized_tables) . ' tables.';
                $message_type = 'success';
                break;

            case 'clear_old_logs':
                // Clear old session data or logs (if any)
                $message = 'Maintenance completed. No old logs to clear.';
                $message_type = 'info';
                break;

            case 'check_integrity':
                // Check database integrity
                $stmt = $pdo->query("CHECK TABLE categories, products, customers, orders, order_items, admin");
                $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $issues = [];
                foreach ($results as $result) {
                    if ($result['Msg_type'] === 'error') {
                        $issues[] = $result['Table'] . ': ' . $result['Msg_text'];
                    }
                }

                if (empty($issues)) {
                    $message = 'Database integrity check passed. No issues found.';
                    $message_type = 'success';
                } else {
                    $message = 'Database integrity issues found: ' . implode('; ', $issues);
                    $message_type = 'warning';
                }
                break;

            case 'clear_sample_data':
                // Clear sample data (be careful!)
                if (isset($_POST['confirm_clear'])) {
                    $pdo->beginTransaction();

                    // Only clear if there are sample records
                    $stmt = $pdo->query("SELECT COUNT(*) FROM orders");
                    $order_count = $stmt->fetchColumn();

                    if ($order_count == 0) {
                        // Clear sample products and categories
                        $pdo->exec("DELETE FROM products WHERE id <= 13"); // Sample products
                        $pdo->exec("DELETE FROM categories WHERE id <= 6"); // Sample categories

                        $pdo->commit();
                        $message = 'Sample data cleared successfully.';
                        $message_type = 'success';
                    } else {
                        $pdo->rollBack();
                        $message = 'Cannot clear sample data. Orders exist in the system.';
                        $message_type = 'error';
                    }
                } else {
                    $message = 'Please confirm that you want to clear sample data.';
                    $message_type = 'warning';
                }
                break;
        }
    } catch (PDOException $e) {
        $message = 'Maintenance action failed: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Include header
include '../includes/admin_header.php';
?>

<div class="row">
    <!-- Sidebar -->
    <div class="col-md-3">
        <div class="admin-sidebar p-3">
            <h5 class="mb-3"><i class="fas fa-tachometer-alt"></i> Dashboard</h5>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?php echo $page === 'dashboard' ? 'active' : ''; ?>" href="adminpanel.php?page=dashboard">
                        <i class="fas fa-home"></i> Overview
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo in_array($page, ['categories', 'category_add', 'category_edit']) ? 'active' : ''; ?>" href="adminpanel.php?page=categories">
                        <i class="fas fa-tags"></i> Categories
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo in_array($page, ['products', 'product_add', 'product_edit']) ? 'active' : ''; ?>" href="adminpanel.php?page=products">
                        <i class="fas fa-box"></i> Products
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo in_array($page, ['orders', 'order_view']) ? 'active' : ''; ?>" href="adminpanel.php?page=orders">
                        <i class="fas fa-shopping-cart"></i> Orders
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo in_array($page, ['customers', 'customer_view']) ? 'active' : ''; ?>" href="adminpanel.php?page=customers">
                        <i class="fas fa-users"></i> Customers
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $page === 'reports' ? 'active' : ''; ?>" href="adminpanel.php?page=reports">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $page === 'backup' ? 'active' : ''; ?>" href="adminpanel.php?page=backup">
                        <i class="fas fa-database"></i> Backup
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $page === 'maintenance' ? 'active' : ''; ?>" href="adminpanel.php?page=maintenance">
                        <i class="fas fa-tools"></i> Maintenance
                    </a>
                </li>
                <li class="nav-item mt-3">
                    <a class="nav-link text-danger" href="adminpanel.php?page=adminpanel&action=logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <div class="col-md-9">
        <?php
        // Content based on page
        switch ($page) {
            case 'dashboard':
                // Dashboard content
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!</h2>
                    <small class="text-muted"><?php echo date('l, F j, Y'); ?></small>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-tags fa-2x text-primary mb-2"></i>
                                <h4><?php echo $stats['categories']; ?></h4>
                                <p class="text-muted mb-0">Categories</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-box fa-2x text-success mb-2"></i>
                                <h4><?php echo $stats['products']; ?></h4>
                                <p class="text-muted mb-0">Products</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-shopping-cart fa-2x text-warning mb-2"></i>
                                <h4><?php echo $stats['orders']; ?></h4>
                                <p class="text-muted mb-0">Orders</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-users fa-2x text-info mb-2"></i>
                                <h4><?php echo $stats['customers']; ?></h4>
                                <p class="text-muted mb-0">Customers</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-clock"></i> Recent Orders</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_orders)): ?>
                            <p class="text-muted">No orders yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Order #</th>
                                            <th>Customer</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_orders as $order): ?>
                                        <tr>
                                            <td><?php echo $order['id']; ?></td>
                                            <td><?php echo htmlspecialchars($order['name']); ?></td>
                                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td>
                                                <span class="badge bg-<?php
                                                    echo $order['status'] === 'pending' ? 'warning' :
                                                         ($order['status'] === 'confirmed' ? 'info' :
                                                         ($order['status'] === 'shipped' ? 'primary' :
                                                         ($order['status'] === 'delivered' ? 'success' : 'secondary')));
                                                ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
                break;

            case 'categories':
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-tags"></i> Categories</h2>
                    <a href="adminpanel.php?page=category_add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Category
                    </a>
                </div>

                <!-- Search and Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <input type="hidden" name="page" value="categories">
                            <div class="col-md-6">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search"
                                       value="<?php echo htmlspecialchars($search); ?>" placeholder="Search categories...">
                            </div>
                            <div class="col-md-4">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Active</option>
                                    <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-outline-primary me-2">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                                <a href="adminpanel.php?page=categories" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Categories Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($categories)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No categories found</h5>
                                <p class="text-muted">Get started by adding your first category.</p>
                                <a href="adminpanel.php?page=category_add" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Category
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): ?>
                                        <tr>
                                            <td><?php echo $category['cat_id']; ?></td>
                                            <td><?php echo htmlspecialchars($category['cat_name']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($category['description'], 0, 50)); ?>...</td>
                                            <td><?php echo date('M j, Y', strtotime($category['created_at'])); ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="adminpanel.php?page=category_edit&id=<?php echo $category['cat_id']; ?>"
                                                       class="btn btn-outline-primary" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="adminpanel.php?page=category_delete&id=<?php echo $category['cat_id']; ?>"
                                                       class="btn btn-outline-danger"
                                                       onclick="return confirmDelete('Are you sure you want to delete this category? This will also delete all associated products.')"
                                                       title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3">
                                <small class="text-muted">
                                    Showing <?php echo count($categories); ?> categories
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
                break;

            case 'category_add':
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-plus"></i> Add Category</h2>
                    <a href="adminpanel.php?page=categories" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Categories
                    </a>
                </div>

                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Category Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" required
                                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                        <div class="form-text">Enter a unique category name.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="4"
                                                  placeholder="Describe this category..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                                    </div>
                                </div>


                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Category
                                </button>
                                <a href="adminpanel.php?page=categories" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                // Image preview
                document.getElementById('image').addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    const preview = document.getElementById('image-preview');
                    const previewImg = document.getElementById('preview-img');

                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            previewImg.src = e.target.result;
                            preview.style.display = 'block';
                        };
                        reader.readAsDataURL(file);
                    } else {
                        preview.style.display = 'none';
                    }
                });
                </script>
                <?php
                break;

            case 'category_edit':
                if (!$category) {
                    echo '<h2>Category not found</h2>';
                    break;
                }
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-edit"></i> Edit Category</h2>
                    <a href="adminpanel.php?page=categories" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Categories
                    </a>
                </div>

                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="id" value="<?php echo $category['cat_id']; ?>">
                            <div class="mb-3">
                                <label for="name" class="form-label">Category Name *</label>
                                <input type="text" class="form-control" id="name" name="name" required
                                       value="<?php echo htmlspecialchars($category['cat_name']); ?>">
                                <div class="form-text">Enter a unique category name.</div>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="4"
                                          placeholder="Describe this category..."><?php echo htmlspecialchars($category['description']); ?></textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Category
                                </button>
                                <a href="adminpanel.php?page=categories" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                // Image preview for new uploads
                document.getElementById('image').addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    const preview = document.getElementById('image-preview');
                    const previewImg = document.getElementById('preview-img');

                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            // Create new preview for uploaded file
                            const newPreview = document.createElement('div');
                            newPreview.className = 'border rounded p-2';
                            newPreview.innerHTML = '<label class="form-label">New Image Preview:</label>' +
                                                 '<img src="' + e.target.result + '" alt="Preview" class="img-fluid rounded">';
                            preview.parentNode.insertBefore(newPreview, preview.nextSibling);
                        };
                        reader.readAsDataURL(file);
                    }
                });
                </script>
                <?php
                break;

            case 'products':
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-box"></i> Products</h2>
                    <a href="adminpanel.php?page=product_add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Product
                    </a>
                </div>

                <!-- Search and Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <input type="hidden" name="page" value="products">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search"
                                       value="<?php echo htmlspecialchars($product_search); ?>" placeholder="Search products...">
                            </div>
                            <div class="col-md-3">
                                <label for="category" class="form-label">Category</label>
                                <select class="form-select" id="category" name="category">
                                    <option value="">All Categories</option>
                                    <?php foreach ($product_categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $product_category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="1" <?php echo $product_status_filter === '1' ? 'selected' : ''; ?>>Active</option>
                                    <option value="0" <?php echo $product_status_filter === '0' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-outline-primary me-2">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                                <a href="adminpanel.php?page=products" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Products Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($products)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-box fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No products found</h5>
                                <p class="text-muted">Get started by adding your first product.</p>
                                <a href="adminpanel.php?page=product_add" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Product
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Image</th>
                                            <th>Name</th>
                                            <th>Category</th>
                                            <th>Price</th>
                                            <th>Stock</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td>
                                                <?php if ($product['image'] && file_exists(UPLOAD_DIR_PRODUCTS . $product['image'])): ?>
                                                    <img src="<?php echo SITE_URL; ?>/uploads/products/<?php echo htmlspecialchars($product['image']); ?>"
                                                         alt="Product" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                                         style="width: 50px; height: 50px;">
                                                        <i class="fas fa-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($product['prod_name']); ?></td>
                                            <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $product['stock'] > 0 ? 'success' : 'danger'; ?>">
                                                    <?php echo $product['stock']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="adminpanel.php?page=product_edit&id=<?php echo $product['prod_id']; ?>"
                                                       class="btn btn-outline-primary" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="adminpanel.php?page=product_delete&id=<?php echo $product['prod_id']; ?>"
                                                       class="btn btn-outline-danger"
                                                       onclick="return confirmDelete('Are you sure you want to delete this product?')"
                                                       title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3">
                                <small class="text-muted">
                                    Showing <?php echo count($products); ?> products
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
                break;

            case 'product_add':
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-plus"></i> Add Product</h2>
                    <a href="adminpanel.php?page=products" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </div>

                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="category_id" class="form-label">Category *</label>
                                            <select class="form-select" id="category_id" name="category_id" required>
                                                <option value="">Select Category</option>
                                                <?php foreach ($product_categories as $category): ?>
                                                    <option value="<?php echo $category['cat_id']; ?>"
                                                            <?php echo isset($_POST['category_id']) && $_POST['category_id'] == $category['cat_id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($category['cat_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="name" class="form-label">Product Name *</label>
                                            <input type="text" class="form-control" id="name" name="name" required
                                                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="4"
                                                  placeholder="Describe this product..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="price" class="form-label">Price ($) *</label>
                                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required
                                                   value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="stock" class="form-label">Stock Quantity</label>
                                            <input type="number" class="form-control" id="stock" name="stock" min="0"
                                                   value="<?php echo isset($_POST['stock']) ? htmlspecialchars($_POST['stock']) : '0'; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="image" class="form-label">Product Image</label>
                                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                        <div class="form-text">
                                            Upload a product image (JPEG, PNG, GIF). Max 5MB.<br>
                                            Recommended size: 500x500px
                                        </div>
                                    </div>

                                    <div id="image-preview" class="mb-3" style="display: none;">
                                        <label class="form-label">Image Preview:</label>
                                        <div class="border rounded p-2">
                                            <img id="preview-img" src="" alt="Preview" class="img-fluid rounded">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Product
                                </button>
                                <a href="adminpanel.php?page=products" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                // Image preview
                document.getElementById('image').addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    const preview = document.getElementById('image-preview');
                    const previewImg = document.getElementById('preview-img');

                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            previewImg.src = e.target.result;
                            preview.style.display = 'block';
                        };
                        reader.readAsDataURL(file);
                    } else {
                        preview.style.display = 'none';
                    }
                });
                </script>
                <?php
                break;

            case 'product_edit':
                if (!$product) {
                    echo '<h2>Product not found</h2>';
                    break;
                }
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-edit"></i> Edit Product</h2>
                    <a href="adminpanel.php?page=products" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </div>

                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id" value="<?php echo $product['prod_id']; ?>">
                            <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($product['image']); ?>">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="category_id" class="form-label">Category *</label>
                                        <select class="form-select" id="category_id" name="category_id" required>
                                            <option value="">Select Category</option>
                                            <?php foreach ($product_categories as $category): ?>
                                                <option value="<?php echo $category['cat_id']; ?>"
                                                        <?php echo $product['cat_id'] == $category['cat_id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($category['cat_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Product Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" required
                                               value="<?php echo htmlspecialchars($product['prod_name']); ?>">
                                    </div>

                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="4"
                                                  placeholder="Describe this product..."><?php echo htmlspecialchars($product['description']); ?></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="price" class="form-label">Price ($) *</label>
                                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required
                                                   value="<?php echo htmlspecialchars($product['price']); ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="stock" class="form-label">Stock Quantity</label>
                                            <input type="number" class="form-control" id="stock" name="stock" min="0"
                                                   value="<?php echo htmlspecialchars($product['stock']); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="image" class="form-label">Product Image</label>
                                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                        <div class="form-text">
                                            Upload a new product image (JPEG, PNG, GIF). Max 5MB.<br>
                                            Leave empty to keep current image.
                                        </div>
                                    </div>

                                    <div id="image-preview" class="mb-3">
                                        <label class="form-label">Current Image:</label>
                                        <div class="border rounded p-2">
                                            <?php if (!empty($product['image']) && file_exists(UPLOAD_DIR_PRODUCTS . $product['image'])): ?>
                                                <img src="<?php echo SITE_URL; ?>/uploads/products/<?php echo htmlspecialchars($product['image']); ?>"
                                                     alt="Current image" class="img-fluid rounded">
                                            <?php else: ?>
                                                <div class="text-center text-muted py-4">
                                                    <i class="fas fa-image fa-3x"></i>
                                                    <p>No image uploaded</p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Product
                                </button>
                                <a href="adminpanel.php?page=products" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <script>
                // Image preview for new uploads
                document.getElementById('image').addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    const preview = document.getElementById('image-preview');
                    const previewImg = document.getElementById('preview-img');

                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            // Create new preview for uploaded file
                            const newPreview = document.createElement('div');
                            newPreview.className = 'border rounded p-2';
                            newPreview.innerHTML = '<label class="form-label">New Image Preview:</label>' +
                                                 '<img src="' + e.target.result + '" alt="Preview" class="img-fluid rounded">';
                            preview.parentNode.insertBefore(newPreview, preview.nextSibling);
                        };
                        reader.readAsDataURL(file);
                    }
                });
                </script>
                <?php
                break;

            case 'orders':
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-shopping-cart"></i> Orders</h2>
                    <div>
                        <span class="badge bg-info fs-6 me-2"><?php echo $total_orders; ?> Orders</span>
                        <span class="badge bg-success fs-6">$<?php echo number_format($total_revenue, 2); ?> Total</span>
                    </div>
                </div>

                <!-- Search and Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <input type="hidden" name="page" value="orders">
                            <div class="col-md-3">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search"
                                       value="<?php echo htmlspecialchars($order_search); ?>"
                                       placeholder="Order ID, Customer name, Email">
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?php echo $order_status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo $order_status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="shipped" <?php echo $order_status_filter === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                    <option value="delivered" <?php echo $order_status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="cancelled" <?php echo $order_status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="date_from" class="form-label">From Date</label>
                                <input type="date" class="form-control" id="date_from" name="date_from"
                                       value="<?php echo htmlspecialchars($order_date_from); ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="date_to" class="form-label">To Date</label>
                                <input type="date" class="form-control" id="date_to" name="date_to"
                                       value="<?php echo htmlspecialchars($order_date_to); ?>">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-outline-primary me-2">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                                <a href="adminpanel.php?page=orders" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($orders)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No orders found</h5>
                                <p class="text-muted">Orders will appear here once customers start placing them.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Order #</th>
                                            <th>Customer</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $ord): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo $ord['order_id']; ?></strong>
                                            </td>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($ord['customer_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($ord['customer_email']); ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <strong class="text-success">$<?php echo number_format($ord['total_amount'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="order_id" value="<?php echo $ord['order_id']; ?>">
                                                    <select name="status" class="form-select form-select-sm d-inline-block w-auto"
                                                            onchange="this.form.submit()">
                                                        <option value="pending" <?php echo $ord['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="completed" <?php echo $ord['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                        <option value="cancelled" <?php echo $ord['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                    </select>
                                                </form>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($ord['order_date'])); ?></td>
                                            <td>
                                                <a href="adminpanel.php?page=order_view&id=<?php echo $ord['order_id']; ?>"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3 d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    Showing <?php echo count($orders); ?> orders
                                </small>
                                <div>
                                    <strong>Total Revenue: $<?php echo number_format($total_revenue, 2); ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
                break;

            case 'order_view':
                if (!$order) {
                    echo '<h2>Order not found</h2>';
                    break;
                }
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-receipt"></i> Order #<?php echo $order['id']; ?></h2>
                    <a href="adminpanel.php?page=orders" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Orders
                    </a>
                </div>

                <div class="row">
                    <!-- Order Info -->
                    <div class="col-md-8">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-info-circle"></i> Order Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Order Date:</strong> <?php echo date('F j, Y \a\t g:i A', strtotime($order['order_date'])); ?></p>
                                        <p><strong>Order Total:</strong> <span class="text-success fs-5">$<?php echo number_format($order['total_amount'], 2); ?></span></p>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label"><strong>Status:</strong></label>
                                            <form method="POST" class="d-inline">
                                                <select name="status" class="form-select d-inline-block w-auto"
                                                        onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                    <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Order Items -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-shopping-bag"></i> Order Items</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($order_items as $item): ?>
                                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                        <div class="me-3">
                                            <?php if ($item['product_image'] && file_exists(UPLOAD_DIR_PRODUCTS . $item['product_image'])): ?>
                                                <img src="<?php echo SITE_URL; ?>/uploads/products/<?php echo htmlspecialchars($item['product_image']); ?>"
                                                     alt="Product" class="rounded" style="width: 60px; height: 60px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                                     style="width: 60px; height: 60px;">
                                                    <i class="fas fa-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                                            <small class="text-muted">
                                                Quantity: <?php echo $item['quantity']; ?> × $<?php echo number_format($item['unit_price'], 2); ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <strong>$<?php echo number_format($item['total_price'], 2); ?></strong>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Info -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-user"></i> Customer Information</h5>
                            </div>
                            <div class="card-body">
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($order['name']); ?></p>
                                <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($order['email']); ?>"><?php echo htmlspecialchars($order['email']); ?></a></p>
                                <p><strong>Cell Phone:</strong> <?php echo htmlspecialchars($order['cell_no']); ?></p>
                                <?php if (!empty($order['work_phone'])): ?>
                                    <p><strong>Work Phone:</strong> <?php echo htmlspecialchars($order['work_phone']); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($order['dob'])): ?>
                                    <p><strong>Date of Birth:</strong> <?php echo date('M j, Y', strtotime($order['dob'])); ?></p>
                                <?php endif; ?>
                                <p><strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($order['address'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                break;

            case 'customers':
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-users"></i> Customers</h2>
                    <div>
                        <span class="badge bg-info fs-6 me-2"><?php echo $total_customers; ?> Customers</span>
                        <span class="badge bg-success fs-6">$<?php echo number_format($total_customer_revenue, 2); ?> Total Spent</span>
                    </div>
                </div>

                <!-- Search -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <input type="hidden" name="page" value="customers">
                            <div class="col-md-8">
                                <label for="search" class="form-label">Search Customers</label>
                                <input type="text" class="form-control" id="search" name="search"
                                       value="<?php echo htmlspecialchars($customer_search); ?>"
                                       placeholder="Search by name, email, or phone number">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-outline-primary me-2">
                                    <i class="fas fa-search"></i> Search
                                </button>
                                <a href="adminpanel.php?page=customers" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i> Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Customers Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($customers)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No customers found</h5>
                                <p class="text-muted">Customers will appear here once they place orders.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Name</th>
                                            <th>Contact</th>
                                            <th>Orders</th>
                                            <th>Total Spent</th>
                                            <th>Last Order</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($customers as $cust): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($cust['name']); ?></strong>
                                                <?php if (!empty($cust['dob'])): ?>
                                                    <br><small class="text-muted">Born: <?php echo date('M j, Y', strtotime($cust['dob'])); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div>
                                                    <a href="mailto:<?php echo htmlspecialchars($cust['email']); ?>" class="text-decoration-none">
                                                        <?php echo htmlspecialchars($cust['email']); ?>
                                                    </a><br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($cust['cell_no']); ?>
                                                        <?php if (!empty($cust['work_phone'])): ?>
                                                            <br><i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($cust['work_phone']); ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo $cust['total_orders']; ?> orders</span>
                                            </td>
                                            <td>
                                                <strong class="text-success">$<?php echo number_format($cust['total_spent'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <?php if ($cust['last_order_date']): ?>
                                                    <?php echo date('M j, Y', strtotime($cust['last_order_date'])); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">No orders</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="adminpanel.php?page=customer_view&id=<?php echo $cust['cust_id']; ?>"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3 d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    Showing <?php echo count($customers); ?> customers
                                </small>
                                <div>
                                    <strong>Total Orders: <?php echo $total_customer_orders; ?> | Total Revenue: $<?php echo number_format($total_customer_revenue, 2); ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
                break;

            case 'customer_view':
                if (!$customer) {
                    echo '<h2>Customer not found</h2>';
                    break;
                }
                // Calculate customer stats
                $customer_total_orders = count($customer_orders);
                $customer_total_spent = 0;
                $customer_total_items = 0;
                foreach ($customer_orders as $ord) {
                    $customer_total_spent += $ord['total_amount'];
                    $customer_total_items += $ord['item_count'];
                }
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-user"></i> Customer Details</h2>
                    <a href="adminpanel.php?page=customers" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Customers
                    </a>
                </div>

                <div class="row">
                    <!-- Customer Info -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-id-card"></i> Personal Information</h5>
                            </div>
                            <div class="card-body">
                                <h4><?php echo htmlspecialchars($customer['name']); ?></h4>
                                <p class="text-muted mb-3">Customer since <?php echo date('F Y', strtotime($customer['created_at'])); ?></p>

                                <div class="mb-2">
                                    <strong><i class="fas fa-envelope"></i> Email:</strong><br>
                                    <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>">
                                        <?php echo htmlspecialchars($customer['email']); ?>
                                    </a>
                                </div>

                                <div class="mb-2">
                                    <strong><i class="fas fa-phone"></i> Cell Phone:</strong><br>
                                    <?php echo htmlspecialchars($customer['cell_no']); ?>
                                </div>

                                <?php if (!empty($customer['work_phone'])): ?>
                                    <div class="mb-2">
                                        <strong><i class="fas fa-briefcase"></i> Work Phone:</strong><br>
                                        <?php echo htmlspecialchars($customer['work_phone']); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($customer['dob'])): ?>
                                    <div class="mb-2">
                                        <strong><i class="fas fa-birthday-cake"></i> Date of Birth:</strong><br>
                                        <?php echo date('F j, Y', strtotime($customer['dob'])); ?>
                                        (<?php echo date_diff(date_create($customer['dob']), date_create('today'))->y; ?> years old)
                                    </div>
                                <?php endif; ?>

                                <div class="mb-2">
                                    <strong><i class="fas fa-map-marker-alt"></i> Address:</strong><br>
                                    <?php echo nl2br(htmlspecialchars($customer['address'])); ?>
                                </div>

                                <?php if (!empty($customer['category'])): ?>
                                    <div class="mb-2">
                                        <strong><i class="fas fa-tag"></i> Category:</strong><br>
                                        <?php echo htmlspecialchars($customer['category']); ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($customer['remarks'])): ?>
                                    <div class="mb-2">
                                        <strong><i class="fas fa-sticky-note"></i> Remarks:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($customer['remarks'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Customer Stats -->
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-chart-bar"></i> Customer Statistics</h5>
                            </div>
                            <div class="card-body text-center">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <h3 class="text-primary"><?php echo $customer_total_orders; ?></h3>
                                            <small class="text-muted">Total Orders</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <h3 class="text-success">$<?php echo number_format($customer_total_spent, 2); ?></h3>
                                            <small class="text-muted">Total Spent</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <h3 class="text-info"><?php echo $customer_total_items; ?></h3>
                                            <small class="text-muted">Items Bought</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="mb-3">
                                            <h3 class="text-warning">$<?php echo $customer_total_orders > 0 ? number_format($customer_total_spent / $customer_total_orders, 2) : '0.00'; ?></h3>
                                            <small class="text-muted">Avg Order</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order History -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-history"></i> Order History</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($customer_orders)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-shopping-cart fa-2x text-muted mb-2"></i>
                                        <p class="text-muted">No orders yet</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Order #</th>
                                                    <th>Date</th>
                                                    <th>Items</th>
                                                    <th>Amount</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($customer_orders as $ord): ?>
                                                <tr>
                                                    <td><strong><?php echo $ord['order_id']; ?></strong></td>
                                                    <td><?php echo date('M j, Y', strtotime($ord['order_date'])); ?></td>
                                                    <td><?php echo $ord['item_count']; ?> items</td>
                                                    <td><strong>$<?php echo number_format($ord['total_amount'], 2); ?></strong></td>
                                                    <td>
                                                        <span class="badge bg-<?php
                                                            echo $ord['status'] === 'pending' ? 'warning' :
                                                                 ($ord['status'] === 'completed' ? 'success' : 'secondary');
                                                        ?>">
                                                            <?php echo ucfirst($ord['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="adminpanel.php?page=order_view&id=<?php echo $ord['order_id']; ?>"
                                                           class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-eye"></i> View
                                                        </a>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="mt-3">
                                        <strong>Total Orders: <?php echo $customer_total_orders; ?> | Total Spent: $<?php echo number_format($customer_total_spent, 2); ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                break;

            case 'reports':
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-chart-bar"></i> Sales Reports</h2>
                    <button onclick="window.print()" class="btn btn-outline-primary">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                </div>

                <!-- Sales Summary -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center border-primary">
                            <div class="card-body">
                                <i class="fas fa-calendar-day fa-2x text-primary mb-2"></i>
                                <h4><?php echo $sales_summary['today']['orders']; ?></h4>
                                <p class="text-muted mb-1">Today's Orders</p>
                                <small class="text-success">$<?php echo number_format($sales_summary['today']['revenue'], 2); ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center border-info">
                            <div class="card-body">
                                <i class="fas fa-calendar-week fa-2x text-info mb-2"></i>
                                <h4><?php echo $sales_summary['week']['orders']; ?></h4>
                                <p class="text-muted mb-1">This Week</p>
                                <small class="text-success">$<?php echo number_format($sales_summary['week']['revenue'], 2); ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center border-success">
                            <div class="card-body">
                                <i class="fas fa-calendar-alt fa-2x text-success mb-2"></i>
                                <h4><?php echo $sales_summary['month']['orders']; ?></h4>
                                <p class="text-muted mb-1">This Month</p>
                                <small class="text-success">$<?php echo number_format($sales_summary['month']['revenue'], 2); ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center border-warning">
                            <div class="card-body">
                                <i class="fas fa-chart-line fa-2x text-warning mb-2"></i>
                                <h4><?php echo $sales_summary['all']['orders']; ?></h4>
                                <p class="text-muted mb-1">All Time</p>
                                <small class="text-success">$<?php echo number_format($sales_summary['all']['revenue'], 2); ?></small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top 10 Best Selling Products -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-trophy"></i> Top 10 Best Selling Products</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($top_products)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-box-open fa-2x text-muted mb-2"></i>
                                <p class="text-muted">No sales data available yet</p>
                                <small class="text-muted">Products will appear here once orders are placed</small>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Rank</th>
                                            <th>Product</th>
                                            <th>Category</th>
                                            <th>Units Sold</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $rank = 1; ?>
                                        <?php foreach ($top_products as $product): ?>
                                        <tr>
                                            <td>
                                                <?php if ($rank <= 3): ?>
                                                    <i class="fas fa-medal text-<?php echo $rank === 1 ? 'warning' : ($rank === 2 ? 'secondary' : 'danger'); ?>"></i>
                                                    <strong><?php echo $rank; ?></strong>
                                                <?php else: ?>
                                                    <?php echo $rank; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($product['prod_name']); ?></td>
                                            <td><?php echo htmlspecialchars($product['cat_name']); ?></td>
                                            <td><strong><?php echo number_format($product['total_sold']); ?></strong></td>
                                            <td><strong class="text-success">$<?php echo number_format($product['total_revenue'], 2); ?></strong></td>
                                        </tr>
                                        <?php $rank++; ?>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Top 10 Customers -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-star"></i> Top 10 Customers</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($top_customers)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-users fa-2x text-muted mb-2"></i>
                                <p class="text-muted">No customer data available yet</p>
                                <small class="text-muted">Customers will appear here once orders are placed</small>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Rank</th>
                                            <th>Customer</th>
                                            <th>Contact</th>
                                            <th>Orders</th>
                                            <th>Total Spent</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $rank = 1; ?>
                                        <?php foreach ($top_customers as $customer): ?>
                                        <tr>
                                            <td>
                                                <?php if ($rank <= 3): ?>
                                                    <i class="fas fa-crown text-<?php echo $rank === 1 ? 'warning' : ($rank === 2 ? 'secondary' : 'danger'); ?>"></i>
                                                    <strong><?php echo $rank; ?></strong>
                                                <?php else: ?>
                                                    <?php echo $rank; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($customer['name']); ?></td>
                                            <td>
                                                <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($customer['email']); ?>
                                                </a><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($customer['cell_no']); ?></small>
                                            </td>
                                            <td><strong><?php echo number_format($customer['total_orders']); ?></strong></td>
                                            <td><strong class="text-success">$<?php echo number_format($customer['total_spent'], 2); ?></strong></td>
                                        </tr>
                                        <?php $rank++; ?>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <style>
                @media print {
                    .admin-sidebar, .btn, .card-header .btn {
                        display: none !important;
                    }
                    .card {
                        border: 1px solid #dee2e6 !important;
                        box-shadow: none !important;
                    }
                    .table th, .table td {
                        border: 1px solid #dee2e6 !important;
                    }
                }
                </style>
                <?php
                break;

            case 'backup':
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-database"></i> Database Backup</h2>
                </div>

                <!-- Create Backup -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-download"></i> Create Database Backup</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Backup Information:</strong> This will create a complete backup of your database including all tables, data, and structure.
                            The backup file will be downloaded automatically to your computer.
                        </div>

                        <form method="POST">
                            <div class="d-flex gap-2">
                                <button type="submit" name="backup" class="btn btn-success">
                                    <i class="fas fa-download"></i> Create & Download Backup
                                </button>
                            </div>
                        </form>

                        <div class="mt-3">
                            <small class="text-muted">
                                <strong>Backup includes:</strong> Categories, Products, Customers, Orders, Order Items, Admin accounts, and Site settings
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Existing Backups -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-history"></i> Previous Backups</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($backups)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-file-archive fa-2x text-muted mb-2"></i>
                                <p class="text-muted">No backup files found</p>
                                <small class="text-muted">Create your first backup using the button above</small>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Backup File</th>
                                            <th>Size</th>
                                            <th>Date Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($backups as $backup): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($backup['filename']); ?></td>
                                            <td><?php echo number_format($backup['size'] / 1024, 1); ?> KB</td>
                                            <td><?php echo $backup['date']; ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="../backups/<?php echo urlencode($backup['filename']); ?>"
                                                       class="btn btn-outline-primary" download>
                                                        <i class="fas fa-download"></i> Download
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3">
                                <small class="text-muted">
                                    Showing <?php echo count($backups); ?> backup files
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Restore Information -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5><i class="fas fa-upload"></i> Restore Database</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Important:</strong> To restore a backup, you need to manually import the SQL file into your database using phpMyAdmin or MySQL command line.
                            This action will overwrite existing data.
                        </div>

                        <h6>Steps to restore:</h6>
                        <ol>
                            <li>Download a backup file from the list above</li>
                            <li>Open phpMyAdmin in your browser</li>
                            <li>Select the "jenny_store" database</li>
                            <li>Click "Import" in the top menu</li>
                            <li>Choose the downloaded backup file</li>
                            <li>Click "Go" to import</li>
                        </ol>
                    </div>
                </div>
                <?php
                break;

            case 'maintenance':
                ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-tools"></i> Database Maintenance</h2>
                </div>

                <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Database Statistics -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar"></i> Database Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                        <div class="text-center">
                            <h4 class="text-primary"><?php echo $maintenance_stats['total_size']; ?> MB</h4>
                            <small class="text-muted">Total Database Size</small>
                        </div>
                            </div>
                            <div class="col-md-9">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Table</th>
                                                <th>Records</th>
                                                <th>Size (MB)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($maintenance_stats['tables'] as $table): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($table['table_name']); ?></td>
                                                <td><?php echo number_format($table['table_rows']); ?></td>
                                                <td><?php echo $table['size_mb']; ?> MB</td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Maintenance Actions -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-wrench"></i> Optimization Tools</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <h6>Optimize Database Tables</h6>
                                    <p class="text-muted small">Reorganizes table data and indexes for better performance.</p>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="optimize">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fas fa-wrench"></i> Optimize Tables
                                        </button>
                                    </form>
                                </div>

                                <hr>

                                <div class="mb-3">
                                    <h6>Check Database Integrity</h6>
                                    <p class="text-muted small">Verifies that all tables are not corrupted.</p>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="check_integrity">
                                        <button type="submit" class="btn btn-info btn-sm">
                                            <i class="fas fa-check-circle"></i> Check Integrity
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-trash-alt"></i> Cleanup Tools</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <h6>Clear Old Logs</h6>
                                    <p class="text-muted small">Removes old system logs and temporary data.</p>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="clear_old_logs">
                                        <button type="submit" class="btn btn-warning btn-sm">
                                            <i class="fas fa-broom"></i> Clear Logs
                                        </button>
                                    </form>
                                </div>

                                <hr>

                                <div class="mb-3">
                                    <h6>Clear Sample Data</h6>
                                    <p class="text-muted small">Removes pre-loaded sample categories and products.</p>
                                    <div class="alert alert-danger p-2 small">
                                        <strong>Warning:</strong> This action cannot be undone and will only work if no orders exist.
                                    </div>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="clear_sample_data">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="confirm_clear" name="confirm_clear" required>
                                            <label class="form-check-label small" for="confirm_clear">
                                                I understand this will permanently delete sample data
                                            </label>
                                        </div>
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="fas fa-trash"></i> Clear Sample Data
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Information -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle"></i> System Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>PHP Information</h6>
                                <ul class="list-unstyled small">
                                    <li><strong>Version:</strong> <?php echo PHP_VERSION; ?></li>
                                    <li><strong>Memory Limit:</strong> <?php echo ini_get('memory_limit'); ?></li>
                                    <li><strong>Max Upload Size:</strong> <?php echo ini_get('upload_max_filesize'); ?></li>
                                    <li><strong>Max Post Size:</strong> <?php echo ini_get('post_max_size'); ?></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>MySQL Information</h6>
                                <ul class="list-unstyled small">
                                    <li><strong>Version:</strong> <?php echo $pdo->getAttribute(PDO::ATTR_SERVER_VERSION); ?></li>
                                    <li><strong>Database:</strong> <?php echo DB_NAME; ?></li>
                                    <li><strong>Host:</strong> <?php echo DB_HOST; ?></li>
                                    <li><strong>Connection:</strong> <?php echo $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS); ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                break;

            default:
                echo '<h2>Page not found</h2>';
        }
        ?>
    </div>
</div>

<?php include '../includes/admin_footer.php'; ?>