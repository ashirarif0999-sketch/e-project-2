<?php
// Database connection for website pages
     require_once '../../../includes/db.php';
     require_once '../../../includes/functions.php';

// Cart is now managed client-side with localStorage

// Function to get featured products
function getFeaturedProducts($limit = 6) {
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT p.prod_id as id, p.prod_name as name, p.price, p.stock, p.image, p.description,
                   c.cat_name as category_name
            FROM products p
            JOIN categories c ON p.cat_id = c.cat_id
            WHERE p.stock > 0
            ORDER BY p.prod_id DESC
            LIMIT $limit
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

$featured_products = getFeaturedProducts();

// Function to get categories with images
function getCategoriesWithImages() {
    global $pdo;
    try {
        $stmt = $pdo->query("
            SELECT cat_id as id, cat_name as name, description 
            FROM categories 
            ORDER BY cat_name 
            LIMIT 4
        ");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

$categories = getCategoriesWithImages();

// Website-specific functions
function getCategories() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT cat_id as id, cat_name as name, description FROM categories ORDER BY cat_name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

?>

<!-- Main landing page for the website -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <title>Beauty Cosmetics Store</title>
     <!-- Fonts -->
     <link rel="stylesheet" href="../css/universal.css">
     <link href="https://fonts.googleapis.com/css2?family=Merriweather:ital,opsz,wght@0,18..144,300..900;1,18..144,300..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Work+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================
           EXISTING STYLES - KEEP UNCHANGED
           ============================================ */
        .main-page {
            padding: 0;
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
       
        .cart-body.has-items {
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 300px;
        }
        .cart-items-wrapper {
            flex: 1;
            overflow-y: auto;
            min-height: 0;
        }
        .cart-total {
            flex-shrink: 0;
            margin-top: auto;
        }
        .checkout-btn {
            flex-shrink: 0;
            margin-top: 10px;
        }

        @media (max-height: 500px) {
            .cart-body.has-items {
                min-height: 250px;
            }
        }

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
        .arrow-circle {
            width: 30px;
            height: 30px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ============================================
           NEW LANDING PAGE STYLES
           ============================================ */
        
        /* CSS Variables */
        :root {
            --primary: #e83e8c;
            --primary-dark: #d63384;
            --secondary: #f8f9fa;
            --text-dark: #1a1a1a;
            --text-body: #4a4a4a;
            --text-muted: #666;
            --white: #ffffff;
            --gray-light: #f5f7fa;
            --transition: all 0.3s ease;
        }

        /* Scroll Reveal Animation */
        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }

        /* ============================================
           HERO SECTION
           ============================================ */
        .hero-section {
            position: relative;
            height: 100vh;
            min-height: 600px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .hero-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            z-index: 1;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0,0,0,0.5) 0%, rgba(0,0,0,0.3) 50%, rgba(232,62,140,0.2) 100%);
            z-index: 2;
        }

        .hero-content {
            position: relative;
            z-index: 3;
            text-align: center;
            padding: 0 20px;
            max-width: 800px;
        }

        .hero-subtitle {
            font-family: 'Work Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.9);
            margin-bottom: 20px;
            display: block;
        }

        .hero-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.5rem, 6vw, 4.5rem);
            font-weight: 600;
            color: var(--white);
            line-height: 1.1;
            margin-bottom: 20px;
        }

        .hero-title em {
            font-style: italic;
            color: var(--primary);
        }

        .hero-description {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.1rem;
            color: rgba(255,255,255,0.9);
            line-height: 1.7;
            margin-bottom: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-cta {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary {
            background: var(--primary);
            color: var(--white);
            padding: 16px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: var(--transition);
            border: 2px solid var(--primary);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(232,62,140,0.3);
        }

        .btn-secondary {
            background: transparent;
            color: var(--white);
            padding: 16px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: var(--transition);
            border: 2px solid rgba(255,255,255,0.5);
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-secondary:hover {
            background: rgba(255,255,255,0.1);
            border-color: var(--white);
            transform: translateY(-2px);
        }

        .scroll-indicator {
            position: absolute;
            bottom: 40px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 3;
            animation: bounce 2s infinite;
        }

        .scroll-indicator i {
            color: var(--white);
            font-size: 24px;
            opacity: 0.7;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateX(-50%) translateY(0); }
            40% { transform: translateX(-50%) translateY(-10px); }
            60% { transform: translateX(-50%) translateY(-5px); }
        }

        /* ============================================
           CATEGORY SHOWCASE SECTION
           ============================================ */
        .category-section {
            padding: 100px 20px;
            background: var(--white);
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-label {
            font-family: 'Work Sans', sans-serif;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--primary);
            margin-bottom: 15px;
            display: block;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 15px;
        }

        .section-subtitle {
            font-family: 'Work Sans', sans-serif;
            font-size: 1rem;
            color: var(--text-muted);
            max-width: 500px;
            margin: 0 auto;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .category-card {
            position: relative;
            height: 450px;
            border-radius: 16px;
            overflow: hidden;
            cursor: pointer;
            transition: var(--transition);
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .category-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .category-card:hover img {
            transform: scale(1.05);
        }

        .category-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to top, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.2) 50%, transparent 100%);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 30px;
            transition: var(--transition);
        }

        .category-card:hover .category-overlay {
            background: linear-gradient(to top, rgba(232,62,140,0.8) 0%, rgba(0,0,0,0.4) 100%);
        }

        .category-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--white);
            margin-bottom: 10px;
        }

        .category-link {
            font-family: 'Work Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--white);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            opacity: 0;
            transform: translateY(10px);
            transition: var(--transition);
        }

        .category-card:hover .category-link {
            opacity: 1;
            transform: translateY(0);
        }

        .category-link i {
            transition: transform 0.3s ease;
        }

        .category-link:hover i {
            transform: translateX(5px);
        }

        /* ============================================
           FEATURED PRODUCTS SECTION
           ============================================ */
        .featured-section {
            padding: 100px 20px;
            background: var(--gray-light);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .product-card {
            position: relative;
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: var(--transition);
            cursor: pointer;
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.12);
        }

        .product-image {
            position: relative;
            height: 320px;
            overflow: hidden;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .sale-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--primary);
            color: var(--white);
            padding: 6px 14px;
            border-radius: 20px;
            font-family: 'Work Sans', sans-serif;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            z-index: 2;
        }

        .quick-add-btn {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%) translateY(20px);
            background: var(--primary);
            color: var(--white);
            padding: 12px 30px;
            border-radius: 50px;
            border: none;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 12px;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            opacity: 0;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .product-card:hover .quick-add-btn {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        .quick-add-btn:hover {
            background: var(--primary-dark);
        }

        .product-details {
            padding: 25px;
        }

        .product-category-tag {
            font-family: 'Work Sans', sans-serif;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--primary);
            margin-bottom: 8px;
        }

        .product-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .product-price {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary);
        }

        .product-price .original {
            font-size: 0.9rem;
            color: var(--text-muted);
            text-decoration: line-through;
            margin-left: 10px;
            font-weight: 400;
        }

        .view-all-btn {
            text-align: center;
            margin-top: 50px;
        }

        /* ============================================
           BRAND VALUES / PHILOSOPHY SECTION
           ============================================ */
        .philosophy-section {
            padding: 100px 20px;
            background: var(--white);
        }

        .philosophy-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 80px;
            max-width: 1200px;
            margin: 0 auto;
            align-items: center;
        }

        .philosophy-image {
            position: relative;
        }

        .philosophy-image img {
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        }

        .philosophy-image::before {
            content: '';
            position: absolute;
            top: -20px;
            left: -20px;
            width: 100%;
            height: 100%;
            border: 2px solid var(--primary);
            border-radius: 20px;
            z-index: -1;
        }

        .philosophy-content {
            padding: 20px 0;
        }

        .philosophy-text {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.05rem;
            color: var(--text-body);
            line-height: 1.8;
            margin-bottom: 40px;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
        }

        .value-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }

        .value-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .value-icon i {
            color: var(--white);
            font-size: 20px;
        }

        .value-content h4 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .value-content p {
            font-family: 'Work Sans', sans-serif;
            font-size: 0.9rem;
            color: var(--text-muted);
            line-height: 1.5;
        }

        /* ============================================
           PROMOTIONAL BANNER SECTION
           ============================================ */
        .promo-banner {
            position: relative;
            padding: 100px 20px;
            background: linear-gradient(135deg, var(--primary) 0%, #ff6b9d 50%, var(--primary-dark) 100%);
            overflow: hidden;
        }

        .promo-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://images.unsplash.com/photo-1556228720-195a672e8a03?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') center/cover;
            opacity: 0.15;
        }

        .promo-content {
            position: relative;
            z-index: 2;
            text-align: center;
            max-width: 700px;
            margin: 0 auto;
        }

        .promo-label {
            font-family: 'Work Sans', sans-serif;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.9);
            margin-bottom: 15px;
            display: block;
        }

        .promo-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 600;
            color: var(--white);
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .promo-text {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.1rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 35px;
            line-height: 1.6;
        }

        .promo-btn {
            background: var(--white);
            color: var(--primary);
            padding: 16px 45px;
            border-radius: 50px;
            text-decoration: none;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border: none;
            cursor: pointer;
        }

        .promo-btn:hover {
            background: var(--text-dark);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        /* ============================================
           TESTIMONIALS SECTION
           ============================================ */
        .testimonials-section {
            padding: 100px 20px;
            background: var(--gray-light);
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .testimonial-card {
            background: var(--white);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: var(--transition);
        }

        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }

        .testimonial-stars {
            color: #ffc107;
            font-size: 16px;
            margin-bottom: 20px;
        }

        .testimonial-text {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            font-style: italic;
            color: var(--text-dark);
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .author-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }

        .author-info h4 {
            font-family: 'Work Sans', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 3px;
        }

        .author-info p {
            font-family: 'Work Sans', sans-serif;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        /* ============================================
           INSTAGRAM / SOCIAL FEED SECTION
           ============================================ */
        .instagram-section {
            padding: 100px 20px;
            background: var(--white);
        }

        .instagram-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 10px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .instagram-item {
            position: relative;
            aspect-ratio: 1;
            overflow: hidden;
            cursor: pointer;
        }

        .instagram-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .instagram-item:hover img {
            transform: scale(1.1);
        }

        .instagram-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(232,62,140,0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: var(--transition);
        }

        .instagram-item:hover .instagram-overlay {
            opacity: 1;
        }

        .instagram-overlay i {
            color: var(--white);
            font-size: 28px;
        }

        .instagram-cta {
            text-align: center;
            margin-top: 40px;
        }

        .instagram-cta a {
            font-family: 'Work Sans', sans-serif;
            font-size: 14px;
            font-weight: 600;
            color: var(--primary);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
        }

        .instagram-cta a:hover {
            color: var(--primary-dark);
            gap: 15px;
        }

        /* ============================================
           NEWSLETTER SECTION
           ============================================ */
        .newsletter-section {
            padding: 80px 20px;
            background: var(--text-dark);
        }

        .newsletter-container {
            max-width: 600px;
            margin: 0 auto;
            text-align: center;
        }

        .newsletter-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            font-weight: 600;
            color: var(--white);
            margin-bottom: 15px;
        }

        .newsletter-text {
            font-family: 'Work Sans', sans-serif;
            font-size: 1rem;
            color: rgba(255,255,255,0.7);
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .newsletter-form {
            display: flex;
            gap: 15px;
            max-width: 500px;
            margin: 0 auto;
        }

        .newsletter-input {
            flex: 1;
            padding: 16px 25px;
            border: 2px solid rgba(255,255,255,0.2);
            border-radius: 50px;
            background: rgba(255,255,255,0.05);
            color: var(--white);
            font-family: 'Work Sans', sans-serif;
            font-size: 15px;
            outline: none;
            transition: var(--transition);
        }

        .newsletter-input::placeholder {
            color: rgba(255,255,255,0.5);
        }

        .newsletter-input:focus {
            border-color: var(--primary);
            background: rgba(255,255,255,0.1);
        }

        .newsletter-btn {
            padding: 16px 35px;
            background: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 50px;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            transition: var(--transition);
            white-space: nowrap;
        }

        .newsletter-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .newsletter-note {
            font-family: 'Work Sans', sans-serif;
            font-size: 12px;
            color: rgba(255,255,255,0.5);
            margin-top: 20px;
        }

        /* ============================================
           RESPONSIVE STYLES
           ============================================ */
        @media (max-width: 1024px) {
            .category-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .category-card {
                height: 350px;
            }
            
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .philosophy-container {
                grid-template-columns: 1fr;
                gap: 50px;
            }
            
            .philosophy-image::before {
                display: none;
            }
            
            .testimonials-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .instagram-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 768px) {
            .hero-section {
                min-height: 500px;
            }
            
            .hero-cta {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-primary, .btn-secondary {
                width: 100%;
                max-width: 280px;
                justify-content: center;
            }
            
            .category-grid {
                grid-template-columns: 1fr;
            }
            
            .category-card {
                height: 300px;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .values-grid {
                grid-template-columns: 1fr;
            }
            
            .testimonials-grid {
                grid-template-columns: 1fr;
            }
            
            .instagram-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .newsletter-form {
                flex-direction: column;
            }
            
            .newsletter-btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .category-section,
            .featured-section,
            .philosophy-section,
            .testimonials-section,
            .instagram-section {
                padding: 60px 15px;
            }
            
            .promo-banner {
                padding: 60px 15px;
            }
            
            .testimonial-card {
                padding: 25px;
            }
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
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-pinterest-p"></i></a>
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

        <div class="nav-logo">beauty</div>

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

    <!-- ============================================
         NEW LANDING PAGE CONTENT
         ============================================ -->
    <main class="main-page">
        
        <!-- HERO SECTION -->
        <section class="hero-section">
            <div class="hero-bg"></div>
            <div class="hero-overlay"></div>
            <div class="hero-content">
                <span class="hero-subtitle reveal">Premium Beauty Essentials</span>
                <h1 class="hero-title reveal">True to Yourself, <em>Kind to Nature</em></h1>
                <p class="hero-description reveal">Discover our curated collection of clean, conscious beauty products that nourish your skin while respecting the planet. Experience the harmony between nature and science.</p>
                <div class="hero-cta reveal">
                    <a href="products.php" class="btn-primary">
                        <i class="fas fa-shopping-bag"></i>
                        Shop Now
                    </a>
                    <a href="#philosophy" class="btn-secondary">
                        <i class="fas fa-heart"></i>
                        Our Story
                    </a>
                </div>
            </div>
            <div class="scroll-indicator">
                <i class="fas fa-chevron-down"></i>
            </div>
        </section>

        <!-- CATEGORY SHOWCASE SECTION -->
        <section class="category-section">
            <div class="section-header reveal">
                <span class="section-label">Explore</span>
                <h2 class="section-title">Shop by Category</h2>
                <p class="section-subtitle">Find the perfect products for your beauty routine</p>
            </div>
            <div class="category-grid">
                <div class="category-card reveal">
                    <img src="https://images.unsplash.com/photo-1570194065650-d99fb4b38b15?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Face Care" loading="lazy">
                    <div class="category-overlay">
                        <h3 class="category-name">Face Care</h3>
                        <a href="products.php?category=1" class="category-link">
                            Explore Face Care <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <div class="category-card reveal">
                    <img src="https://images.unsplash.com/photo-1556228578-0d85b1a4d571?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Body Care" loading="lazy">
                    <div class="category-overlay">
                        <h3 class="category-name">Body Care</h3>
                        <a href="products.php?category=2" class="category-link">
                            Explore Body Care <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <div class="category-card reveal">
                    <img src="https://images.unsplash.com/photo-1527799820374-dcf8d9d4a388?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Hair Care" loading="lazy">
                    <div class="category-overlay">
                        <h3 class="category-name">Hair Care</h3>
                        <a href="products.php?category=3" class="category-link">
                            Explore Hair Care <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <div class="category-card reveal">
                    <img src="https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Essential Oils" loading="lazy">
                    <div class="category-overlay">
                        <h3 class="category-name">Essential Oils</h3>
                        <a href="products.php?category=4" class="category-link">
                            Explore Oils <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- FEATURED PRODUCTS SECTION -->
        <section class="featured-section">
            <div class="section-header reveal">
                <span class="section-label">Bestsellers</span>
                <h2 class="section-title">Our Most Loved Products</h2>
                <p class="section-subtitle">Discover what our customers can't stop raving about</p>
            </div>
            <div class="products-grid">
                <?php if (!empty($featured_products)): ?>
                    <?php foreach ($featured_products as $index => $product): ?>
                        <div class="product-card reveal" style="transition-delay: <?php echo $index * 0.1; ?>s">
                            <div class="product-image">
                                <?php if ($product['image']): ?>
                                    <?php if (filter_var($product['image'], FILTER_VALIDATE_URL)): ?>
                                        <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                                    <?php elseif (file_exists('../../../uploads/products/' . $product['image'])): ?>
                                        <img src="../../../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                                    <?php else: ?>
                                        <img src="https://images.unsplash.com/photo-1620916566398-39f1143ab7be?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                                    <?php endif; ?>
                                <?php else: ?>
                                    <img src="https://images.unsplash.com/photo-1620916566398-39f1143ab7be?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                                <?php endif; ?>
                                <button class="quick-add-btn" onclick="event.stopPropagation(); addToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>', <?php echo $product['price']; ?>, '<?php echo $product['image'] ? (filter_var($product['image'], FILTER_VALIDATE_URL) ? $product['image'] : '../../../uploads/products/' . $product['image']) : 'https://via.placeholder.com/60x60?text=No+Img'; ?>', this)">
                                    <i class="fas fa-plus"></i> Add to Cart
                                </button>
                            </div>
                            <div class="product-details">
                                <span class="product-category-tag"><?php echo htmlspecialchars($product['category_name']); ?></span>
                                <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="product-price">$<?php echo number_format($product['price'], 2); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Fallback products if database is empty -->
                    <div class="product-card reveal">
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Hydrating Face Serum" loading="lazy">
                            <span class="sale-badge">Sale</span>
                            <button class="quick-add-btn" onclick="event.stopPropagation(); addToCart(1, 'Hydrating Face Serum', 49.99, 'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Face Care</span>
                            <h3 class="product-name">Hydrating Face Serum</h3>
                            <p class="product-price">$49.99 <span class="original">$65.00</span></p>
                        </div>
                    </div>
                    <div class="product-card reveal">
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1556228720-195a672e8a03?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Nourishing Body Lotion" loading="lazy">
                            <button class="quick-add-btn" onclick="event.stopPropagation(); addToCart(2, 'Nourishing Body Lotion', 34.99, 'https://images.unsplash.com/photo-1556228720-195a672e8a03?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Body Care</span>
                            <h3 class="product-name">Nourishing Body Lotion</h3>
                            <p class="product-price">$34.99</p>
                        </div>
                    </div>
                    <div class="product-card reveal">
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1527799820374-dcf8d9d4a388?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Repair Hair Mask" loading="lazy">
                            <button class="quick-add-btn" onclick="event.stopPropagation(); addToCart(3, 'Repair Hair Mask', 42.99, 'https://images.unsplash.com/photo-1527799820374-dcf8d9d4a388?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Hair Care</span>
                            <h3 class="product-name">Repair Hair Mask</h3>
                            <p class="product-price">$42.99</p>
                        </div>
                    </div>
                    <div class="product-card reveal">
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Lavender Essential Oil" loading="lazy">
                            <span class="sale-badge">Sale</span>
                            <button class="quick-add-btn" onclick="event.stopPropagation(); addToCart(4, 'Lavender Essential Oil', 28.99, 'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Essential Oils</span>
                            <h3 class="product-name">Lavender Essential Oil</h3>
                            <p class="product-price">$28.99 <span class="original">$38.00</span></p>
                        </div>
                    </div>
                    <div class="product-card reveal">
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1571781926291-c477ebfd024b?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Vitamin C Brightening Cream" loading="lazy">
                            <button class="quick-add-btn" onclick="event.stopPropagation(); addToCart(5, 'Vitamin C Brightening Cream', 56.99, 'https://images.unsplash.com/photo-1571781926291-c477ebfd024b?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Face Care</span>
                            <h3 class="product-name">Vitamin C Brightening Cream</h3>
                            <p class="product-price">$56.99</p>
                        </div>
                    </div>
                    <div class="product-card reveal">
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1598440947619-2c35fc9aa908?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Rosehip Facial Oil" loading="lazy">
                            <button class="quick-add-btn" onclick="event.stopPropagation(); addToCart(6, 'Rosehip Facial Oil', 45.99, 'https://images.unsplash.com/photo-1598440947619-2c35fc9aa908?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Face Care</span>
                            <h3 class="product-name">Rosehip Facial Oil</h3>
                            <p class="product-price">$45.99</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="view-all-btn reveal">
                <a href="products.php" class="btn-primary">
                    View All Products <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </section>

        <!-- BRAND VALUES / PHILOSOPHY SECTION -->
        <section class="philosophy-section" id="philosophy">
            <div class="philosophy-container">
                <div class="philosophy-image reveal">
                    <img src="https://images.unsplash.com/photo-1556228578-0d85b1a4d571?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Natural Beauty Products" loading="lazy">
                </div>
                <div class="philosophy-content reveal">
                    <span class="section-label">Our Philosophy</span>
                    <h2 class="section-title">Beauty That Cares</h2>
                    <p class="philosophy-text">
                        We believe that true beauty comes from within and is enhanced by products that respect both your skin and our planet. Our carefully curated collection features only the finest natural and organic ingredients, sourced ethically and crafted with love. Every product tells a story of sustainability, transparency, and uncompromising quality.
                    </p>
                    <div class="values-grid">
                        <div class="value-item">
                            <div class="value-icon">
                                <i class="fas fa-leaf"></i>
                            </div>
                            <div class="value-content">
                                <h4>Natural Ingredients</h4>
                                <p>100% plant-based formulas</p>
                            </div>
                        </div>
                        <div class="value-item">
                            <div class="value-icon">
                                <i class="fas fa-paw"></i>
                            </div>
                            <div class="value-content">
                                <h4>Cruelty-Free</h4>
                                <p>Never tested on animals</p>
                            </div>
                        </div>
                        <div class="value-item">
                            <div class="value-icon">
                                <i class="fas fa-recycle"></i>
                            </div>
                            <div class="value-content">
                                <h4>Eco-Packaging</h4>
                                <p>Sustainable & recyclable</p>
                            </div>
                        </div>
                        <div class="value-item">
                            <div class="value-icon">
                                <i class="fas fa-truck"></i>
                            </div>
                            <div class="value-content">
                                <h4>Free Shipping</h4>
                                <p>On orders over $50</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PROMOTIONAL BANNER SECTION -->
        <section class="promo-banner">
            <div class="promo-content reveal">
                <span class="promo-label">Limited Time Offer</span>
                <h2 class="promo-title">Get 20% Off Your First Order</h2>
                <p class="promo-text">Join thousands of happy customers who have discovered the power of clean beauty. Use code WELCOME20 at checkout.</p>
                <a href="products.php" class="promo-btn">
                    Claim Your Offer <i class="fas fa-gift"></i>
                </a>
            </div>
        </section>

        <!-- TESTIMONIALS SECTION -->
        <section class="testimonials-section">
            <div class="section-header reveal">
                <span class="section-label">Testimonials</span>
                <h2 class="section-title">What Our Customers Say</h2>
                <p class="section-subtitle">Real reviews from real beauty enthusiasts</p>
            </div>
            <div class="testimonials-grid">
                <div class="testimonial-card reveal">
                    <div class="testimonial-stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">"The hydrating serum has completely transformed my skincare routine. My skin feels so much softer and more radiant. I can't recommend it enough!"</p>
                    <div class="testimonial-author">
                        <img src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Sarah M." class="author-avatar" loading="lazy">
                        <div class="author-info">
                            <h4>Sarah Mitchell</h4>
                            <p>Verified Buyer</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card reveal">
                    <div class="testimonial-stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">"Finally, a brand that delivers on its promises! The natural ingredients make such a difference. My sensitive skin has never looked better."</p>
                    <div class="testimonial-author">
                        <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Emily R." class="author-avatar" loading="lazy">
                        <div class="author-info">
                            <h4>Emily Rodriguez</h4>
                            <p>Verified Buyer</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card reveal">
                    <div class="testimonial-stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <p class="testimonial-text">"Love the eco-friendly packaging and fast shipping. The essential oils are pure and smell amazing. This is now my go-to beauty store!"</p>
                    <div class="testimonial-author">
                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Jessica T." class="author-avatar" loading="lazy">
                        <div class="author-info">
                            <h4>Jessica Thompson</h4>
                            <p>Verified Buyer</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- INSTAGRAM / SOCIAL FEED SECTION -->
        <section class="instagram-section">
            <div class="section-header reveal">
                <span class="section-label">@beauty</span>
                <h2 class="section-title">Follow Us on Instagram</h2>
                <p class="section-subtitle">Get inspired by our daily beauty tips and behind-the-scenes</p>
            </div>
            <div class="instagram-grid">
                <div class="instagram-item reveal">
                    <img src="https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay">
                        <i class="fab fa-instagram"></i>
                    </div>
                </div>
                <div class="instagram-item reveal">
                    <img src="https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay">
                        <i class="fab fa-instagram"></i>
                    </div>
                </div>
                <div class="instagram-item reveal">
                    <img src="https://images.unsplash.com/photo-1512496015851-a90fb38ba796?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay">
                        <i class="fab fa-instagram"></i>
                    </div>
                </div>
                <div class="instagram-item reveal">
                    <img src="https://images.unsplash.com/photo-1571781926291-c477ebfd024b?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay">
                        <i class="fab fa-instagram"></i>
                    </div>
                </div>
                <div class="instagram-item reveal">
                    <img src="https://images.unsplash.com/photo-1556228578-0d85b1a4d571?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay">
                        <i class="fab fa-instagram"></i>
                    </div>
                </div>
                <div class="instagram-item reveal">
                    <img src="https://images.unsplash.com/photo-1598440947619-2c35fc9aa908?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay">
                        <i class="fab fa-instagram"></i>
                    </div>
                </div>
            </div>
            <div class="instagram-cta reveal">
                <a href="https://instagram.com" target="_blank">
                    Follow @beauty <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </section>

        <!-- NEWSLETTER SECTION -->
        <section class="newsletter-section">
            <div class="newsletter-container reveal">
                <h2 class="newsletter-title">Join Our Beauty Community</h2>
                <p class="newsletter-text">Subscribe to get exclusive offers, beauty tips, and be the first to know about new arrivals. Plus, get 10% off your first order!</p>
                <form class="newsletter-form" onsubmit="return false;">
                    <input type="email" class="newsletter-input" placeholder="Enter your email address" required>
                    <button type="submit" class="newsletter-btn">Subscribe</button>
                </form>
                <p class="newsletter-note">No spam, only beauty. Unsubscribe anytime.</p>
            </div>
        </section>

    </main>

    <!-- FOOTER -->
    <footer>
        <div class="footer-grid">
            <div class="footer-col">
                <h4>Categories</h4>
                <ul>
                    <li><a href="#">Bath & Body</a></li>
                    <li><a href="#">Body Care</a></li>
                    <li><a href="#">Face Care</a></li>
                    <li><a href="#">Hair Care</a></li>
                    <li><a href="#">Hand Care</a></li>
                    <li><a href="#">Essential oils</a></li>
                    <li><a href="#">Sale %</a></li>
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
        // ============================================
        // EXISTING CART JAVASCRIPT - KEEP UNCHANGED
        // ============================================
        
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
                    <a href="products.php"><button class="browse-btn" onclick="closeAllDrawers()">
                        BROWSE PRODUCTS
                        <div class="arrow-circle"><i class="fas fa-arrow-right"></i></div>
                    </button></a>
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

        // ============================================
        // NEW JAVASCRIPT - SCROLL ANIMATIONS
        // ============================================
        
        // Intersection Observer for scroll reveal animations
        document.addEventListener('DOMContentLoaded', function() {
            const revealElements = document.querySelectorAll('.reveal');
            
            const revealObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                        revealObserver.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });
            
            revealElements.forEach(el => {
                revealObserver.observe(el);
            });
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Newsletter form handler
        document.querySelector('.newsletter-form')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            if (email) {
                alert('Thank you for subscribing! Check your email for your 10% discount code.');
                this.reset();
            }
        });
    </script>
    <script src="../js/navbar.js"></script>

</body>
</html>
