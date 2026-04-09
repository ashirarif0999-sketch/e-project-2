<?php
require_once '../../../includes/db.php';
require_once '../../../includes/functions.php';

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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beauty Cosmetics Store</title>
    <link rel="stylesheet" href="../css/universal.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:ital,opsz,wght@0,18..144,300..900;1,18..144,300..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Work+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
    <script src="https://unpkg.com/lenis@1.1.13/dist/lenis.min.js"></script>
    <script>
        window.addEventListener('error', function(e) {
            console.error('Global error:', e.error);
        });

        // Check if libraries loaded
        if (typeof gsap === 'undefined') {
            console.error('GSAP failed to load!');
            // Show content anyway by removing opacity
            document.querySelectorAll('[data-reveal]').forEach(el => {
                el.style.opacity = '1';
            });
        }
    </script>
    <style>
        .main-page { padding: 0; }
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
        .add-to-cart-btn.success i { display: none; }
        .add-to-cart-btn.success::after {
            content: '✓';
            font-weight: bold;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .product-card:hover .add-to-cart-btn { opacity: 1; }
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
            height: 60vh;
            min-height: 300px;
        }
        .cart-items-wrapper {
            flex: 1;
            overflow-y: auto;
            min-height: 0;
            /* Native scroll improvements */
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: #ccc transparent;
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
            .cart-body.has-items { min-height: 250px; }
        }
        @media (max-width: 768px) {
            .cart-body.has-items { min-height: 200px; }
            .cart-items-wrapper { flex: 1; }
        }
        .cart-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        .item-details { flex: 1; }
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
        .checkout-btn:hover { background: #d63384; }
        .arrow-circle {
            width: 30px;
            height: 30px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        :root {
            --primary: #e83e8c;
            --primary-dark: #d63384;
            --secondary: #f8f9fa;
            --text-dark: #1a1a1a;
            --text-body: #4a4a4a;
            --text-muted: #666;
            --white: #ffffff;
            --gray-light: #f5f7fa;
            --ease-out-expo: cubic-bezier(0.16, 1, 0.3, 1);
            --ease-elastic: cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        [data-reveal] {
            opacity: 0;
            display: none;
        }

        html.lenis, html.lenis body { height: auto; }
        .lenis.lenis-smooth { scroll-behavior: auto !important; }

        .grain-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 9999;
            opacity: 0.03;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)'/%3E%3C/svg%3E");
        }



        .magnetic-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s var(--ease-out-expo);
        }

        .hero-section {
            position: relative;
            height: 100vh;
            min-height: 700px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            perspective: 1000px;
        }
        .hero-bg {
            position: absolute;
            top: -10%;
            left: -5%;
            width: 110%;
            height: 120%;
            background-image: url('https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            z-index: 1;
            transform-style: preserve-3d;
            will-change: transform;
        }
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0.3) 50%, rgba(232,62,140,0.25) 100%);
            z-index: 2;
        }
        .hero-content {
            position: relative;
            z-index: 3;
            text-align: center;
            padding: 0 20px;
            max-width: 900px;
            transform-style: preserve-3d;
        }
        .hero-subtitle {
            font-family: 'Work Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.85);
            margin-bottom: 25px;
            display: block;
            overflow: hidden;
        }
        .hero-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.8rem, 7vw, 5.5rem);
            font-weight: 600;
            color: var(--white);
            line-height: 1.05;
            margin-bottom: 25px;
            overflow: hidden;
        }
        .hero-title .line {
            display: block;
            overflow: hidden;
        }
        .hero-title .line-inner {
            display: block;
            transform: translateY(100%);
        }
        .hero-title em {
            font-style: italic;
            color: var(--primary);
            position: relative;
        }
        .hero-title em::after {
            content: '';
            position: absolute;
            bottom: 5px;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--primary);
            transition: width 1s var(--ease-out-expo) 1s;
        }
        .hero-title.animated em::after { width: 100%; }
        .hero-description {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.15rem;
            color: rgba(255,255,255,0.9);
            line-height: 1.8;
            margin-bottom: 45px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            opacity: 0;
            transform: translateY(30px);
        }
        .hero-cta {
            display: flex;
            gap: 25px;
            justify-content: center;
            flex-wrap: wrap;
            opacity: 0;
            transform: translateY(30px);
        }
        .btn-primary {
            background: var(--primary);
            color: var(--white);
            padding: 18px 45px;
            border-radius: 50px;
            text-decoration: none;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 13px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            transition: all 0.4s var(--ease-out-expo);
            border: 2px solid var(--primary);
            display: inline-flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.6s ease;
        }
        .btn-primary:hover::before { left: 100%; }
        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 15px 40px rgba(232,62,140,0.4);
        }
        .btn-primary:active { transform: translateY(-1px) scale(0.98); }
        .btn-secondary {
            background: transparent;
            color: var(--white);
            padding: 18px 45px;
            border-radius: 50px;
            text-decoration: none;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 13px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            transition: all 0.4s var(--ease-out-expo);
            border: 2px solid rgba(255,255,255,0.4);
            display: inline-flex;
            align-items: center;
            gap: 12px;
            position: relative;
            overflow: hidden;
        }
        .btn-secondary::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 0;
            height: 100%;
            background: var(--white);
            transition: width 0.4s var(--ease-out-expo);
            z-index: -1;
        }
        .btn-secondary:hover::before { width: 100%; }
        .btn-secondary:hover {
            color: var(--text-dark);
            border-color: var(--white);
            transform: translateY(-3px);
        }
        .scroll-indicator {
            position: absolute;
            bottom: 50px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 3;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            opacity: 0;
        }
        .scroll-indicator span {
            font-family: 'Work Sans', sans-serif;
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.6);
        }
        .scroll-indicator i {
            color: var(--white);
            font-size: 20px;
            animation: bounce 2s infinite;
        }
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-12px); }
            60% { transform: translateY(-6px); }
        }

        .category-section {
            padding: 120px 20px;
            background: var(--white);
            position: relative;
        }
        .section-header {
            text-align: center;
            margin-bottom: 70px;
        }
        .section-label {
            font-family: 'Work Sans', sans-serif;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: var(--primary);
            margin-bottom: 18px;
            display: block;
            position: relative;
        }
        .section-label::before,
        .section-label::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 30px;
            height: 1px;
            background: var(--primary);
            opacity: 0.3;
        }
        .section-label::before { right: calc(50% + 60px); }
        .section-label::after { left: calc(50% + 60px); }
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.2rem, 4.5vw, 3.5rem);
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 18px;
            line-height: 1.2;
        }
        .section-subtitle {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.05rem;
            color: var(--text-muted);
            max-width: 500px;
            margin: 0 auto;
            line-height: 1.7;
        }
        .category-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            max-width: 1400px;
            margin: 0 auto;
        }
        .category-card {
            position: relative;
            height: 500px;
            border-radius: 20px;
            overflow: hidden;
            cursor: pointer;
            transform-style: preserve-3d;
            perspective: 1000px;
            will-change: transform;
        }
        .category-card-inner {
            position: relative;
            width: 100%;
            height: 100%;
            transform-style: preserve-3d;
            transition: transform 0.6s var(--ease-out-expo);
        }
        .category-card:hover .category-card-inner {
            transform: rotateY(5deg) rotateX(-5deg) translateZ(20px);
        }
        .category-card img {
            position: absolute;
            top: -10%;
            left: -10%;
            width: 120%;
            height: 120%;
            object-fit: cover;
            transition: transform 0.8s var(--ease-out-expo);
            will-change: transform;
        }
        .category-card:hover img { transform: scale(1.08); }
        .category-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to top, rgba(0,0,0,0.75) 0%, rgba(0,0,0,0.2) 50%, transparent 100%);
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 35px;
            transition: all 0.5s var(--ease-out-expo);
            transform: translateZ(30px);
        }
        .category-card:hover .category-overlay {
            background: linear-gradient(to top, rgba(232,62,140,0.85) 0%, rgba(0,0,0,0.5) 100%);
        }
        .category-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 600;
            color: var(--white);
            margin-bottom: 12px;
            transform: translateY(0);
            transition: transform 0.4s var(--ease-out-expo);
        }
        .category-link {
            font-family: 'Work Sans', sans-serif;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--white);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.4s var(--ease-out-expo) 0.1s;
        }
        .category-card:hover .category-link {
            opacity: 1;
            transform: translateY(0);
        }
        .category-link i { transition: transform 0.3s var(--ease-out-expo); }
        .category-link:hover i { transform: translateX(8px); }

        .featured-section {
            padding: 120px 20px;
            background: var(--gray-light);
            position: relative;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin: 0 auto;
        }
        .product-card {
            position: relative;
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            transition: all 0.1s ease;
            cursor: pointer;
            height: max-content;
            border: 1px solid rgba(0,0,0,0.02);
        }
        .product-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 8px 32px rgba(0,0,0,0.08);
        }
        .product-image {
            position: relative;
            height: 350px;
            overflow: hidden;
            background: #fafafa;
        }
        .product-image img {
            position: absolute;
            top: 0;
            left: 0;
            scale:1.3 !important;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .product-card:hover .product-image img {
            transform: scale(1.05);
        }
        .sale-badge {
            position: absolute;
            top: 16px;
            left: 16px;
            background: rgba(232,62,140,0.9);
            color: var(--white);
            padding: 6px 14px;
            border-radius: 20px;
            font-family: 'Work Sans', sans-serif;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            z-index: 2;
        }
        .quick-add-btn {
            position: absolute;
            bottom: 16px;
            right: 16px;
            background: var(--primary);
            color: var(--white);
            padding: 10px 20px;
            border-radius: 24px;
            border: none;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 10px;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            opacity: 0.8;
            transition: none !important;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 16px rgba(232,62,140,0.2);
        }
        .product-card:hover .quick-add-btn {
            opacity: 1;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(232,62,140,0.3);
        }
        .quick-add-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px) scale(1.02);
        }
        .quick-add-btn.success {
            background: #28a745;
        }
        .product-details {
            padding: 24px;
        }
        .product-category-tag {
            font-family: 'Work Sans', sans-serif;
            font-size: 9px;
            font-weight: 500;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 8px;
            display: block;
        }
        .product-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 10px;
            line-height: 1.4;
            transition: color 0.3s ease;
        }
        .product-card:hover .product-name {
            color: var(--primary);
        }
        .product-price {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        .product-price .original {
            font-size: 0.95rem;
            color: var(--text-muted);
            text-decoration: line-through;
            margin-left: 12px;
            font-weight: 400;
        }
        .view-all-btn {
            text-align: center;
            margin-top: 60px;
        }

        .philosophy-section {
            padding: 120px 20px;
            background: var(--white);
            position: relative;
            overflow: hidden;
        }
        .philosophy-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 100px;
            max-width: 1200px;
            margin: 0 auto;
            align-items: center;
        }
        .philosophy-image {
            position: relative;
            transform-style: preserve-3d;
            perspective: 1000px;
        }
        .philosophy-image-wrapper {
            position: relative;
            border-radius: 25px;
            overflow: hidden;
            width: 100%;
            transform-style: preserve-3d;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.12);
        }
        .philosophy-image img {
            width: 100%;
            scale:1.5;
            height: auto;
            object-fit: contain;
            transition: transform 0.8s var(--ease-out-expo);
        }
        
        .philosophy-image:hover::before {
            top: -15px;
            left: -15px;
            opacity: 0.8;
        }
        .philosophy-content { padding: 20px 0; }
        .philosophy-text {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.1rem;
            color: var(--text-body);
            line-height: 1.9;
            margin-bottom: 45px;
        }
        .values-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 35px;
        }
        .value-item {
            display: flex;
            align-items: flex-start;
            gap: 18px;
            transition: transform 0.4s var(--ease-out-expo);
        }
        .value-item:hover { transform: translateX(8px); }
        .value-icon {
            width: 55px;
    height: 55px;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 1s cubic-bezier(0.12, 1.43, 0.79, 0.98);
    box-shadow: 0 10px 25px rgba(232, 62, 140, 0.25);
}
        
        .value-item:hover .value-icon {
            transform: rotateY(360deg) scale(1.1);
        }
        .value-icon i {
            color: var(--white);
            font-size: 22px;
        }
        .value-content h4 {
            font-family: 'Playfair Display', serif;
            font-size: 1.15rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 6px;
        }
        .value-content p {
            font-family: 'Work Sans', sans-serif;
            font-size: 0.9rem;
            color: var(--text-muted);
            line-height: 1.5;
        }

        .promo-banner {
            position: relative;
            padding: 120px 20px;
            background: linear-gradient(135deg, var(--primary) 0%, #ff6b9d 50%, var(--primary-dark) 100%);
            overflow: hidden;
        }
        .promo-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('https://images.unsplash.com/photo-1556228578-0d85b1a4d571?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') center/cover;
            opacity: 0.12;
            animation: slowZoom 20s ease-in-out infinite alternate;
        }
        @keyframes slowZoom {
            0% { transform: scale(1); }
            100% { transform: scale(1.1); }
        }
        .promo-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            pointer-events: none;
        }
        .promo-shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            animation: float 8s ease-in-out infinite;
        }
        .promo-shape:nth-child(1) {
            width: 300px;
            height: 300px;
            top: -100px;
            right: -100px;
            animation-delay: 0s;
        }
        .promo-shape:nth-child(2) {
            width: 200px;
            height: 200px;
            bottom: -50px;
            left: -50px;
            animation-delay: 2s;
        }
        .promo-shape:nth-child(3) {
            width: 150px;
            height: 150px;
            top: 50%;
            left: 20%;
            animation-delay: 4s;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(180deg); }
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
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.9);
            margin-bottom: 18px;
            display: block;
        }
        .promo-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.2rem, 5.5vw, 4rem);
            font-weight: 600;
            color: var(--white);
            margin-bottom: 25px;
            line-height: 1.2;
        }
        .promo-text {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.15rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 40px;
            line-height: 1.7;
        }
        .promo-btn {
            background: var(--white);
            color: var(--primary);
            padding: 18px 50px;
            border-radius: 50px;
            text-decoration: none;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 13px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            transition: all 0.4s var(--ease-out-expo);
            display: inline-flex;
            align-items: center;
            gap: 12px;
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        .promo-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(232,62,140,0.1), transparent);
            transition: left 0.6s ease;
        }
        .promo-btn:hover::before { left: 100%; }
        .promo-btn:hover {
            background: var(--text-dark);
            color: var(--white);
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
        }

        .testimonials-section {
            padding: 120px 20px;
            background: var(--gray-light);
            position: relative;
        }
        @media (min-width:1250px){
            .product-card-last{
                display:none;
            }
        }
        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 35px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .testimonial-card {
            background: var(--white);
            padding: 45px;
            border-radius: 25px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.05);
            transition: all 0.5s var(--ease-out-expo);
            transform-style: preserve-3d;
            perspective: 1000px;
            position: relative;
        }
        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: 25px;
            right: 35px;
            font-family: 'Playfair Display', serif;
            font-size: 80px;
            color: var(--primary);
            opacity: 0.1;
            line-height: 1;
        }
        .testimonial-card:hover {
            transform: translateY(-10px) rotateX(3deg);
            box-shadow: 0 20px 50px rgba(0,0,0,0.1);
        }
        .testimonial-stars {
            color: #ffc107;
            font-size: 14px;
            margin-bottom: 25px;
            letter-spacing: 3px;
        }
        .testimonial-text {
            font-family: 'Playfair Display', serif;
            font-size: 1.15rem;
            font-style: italic;
            color: var(--text-dark);
            line-height: 1.8;
            margin-bottom: 30px;
        }
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .author-avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--white);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.4s var(--ease-out-expo);
        }
        .testimonial-card:hover .author-avatar {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(232,62,140,0.25);
        }
        .author-info h4 {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 4px;
        }
        .author-info p {
            font-family: 'Work Sans', sans-serif;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .instagram-section {
            padding: 120px 20px;
            background: var(--white);
            position: relative;
        }
        .instagram-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 12px;
            max-width: 1400px;
            margin: 0 auto;
        }
        .instagram-item {
            position: relative;
            aspect-ratio: 1;
            overflow: hidden;
            cursor: pointer;
            border-radius: 12px;
        }
        .instagram-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.8s var(--ease-out-expo);
            will-change: transform;
        }
        .instagram-item:hover img { transform: scale(1.15); }
        .instagram-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(232,62,140,0.85);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: all 0.5s var(--ease-out-expo);
        }
        .instagram-item:hover .instagram-overlay { opacity: 1; }
        .instagram-overlay i {
            color: var(--white);
            font-size: 32px;
            transform: scale(0) rotate(-180deg);
            transition: all 0.5s var(--ease-elastic);
        }
        .instagram-item:hover .instagram-overlay i {
            transform: scale(1) rotate(0deg);
        }
        .instagram-cta {
            text-align: center;
            margin-top: 50px;
        }
        .instagram-cta a {
            font-family: 'Work Sans', sans-serif;
            font-size: 13px;
            font-weight: 600;
            color: var(--primary);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            transition: all 0.4s var(--ease-out-expo);
            letter-spacing: 1px;
        }
        .instagram-cta a:hover {
            color: var(--primary-dark);
            gap: 18px;
        }

        .newsletter-section {
            padding: 100px 20px;
            background: var(--text-dark);
            position: relative;
            overflow: hidden;
        }
        .newsletter-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 20% 80%, rgba(232,62,140,0.1) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(232,62,140,0.08) 0%, transparent 50%);
        }
        .newsletter-container {
            position: relative;
            z-index: 2;
            max-width: 600px;
            margin: 0 auto;
            text-align: center;
        }
        .newsletter-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2rem, 4.5vw, 2.8rem);
            font-weight: 600;
            color: var(--white);
            margin-bottom: 18px;
        }
        .newsletter-text {
            font-family: 'Work Sans', sans-serif;
            font-size: 1.05rem;
            color: rgba(255,255,255,0.65);
            margin-bottom: 35px;
            line-height: 1.7;
        }
        .newsletter-form {
            display: flex;
            gap: 15px;
            max-width: 520px;
            margin: 0 auto;
        }
        .newsletter-input {
            flex: 1;
            padding: 18px 28px;
            border: 2px solid rgba(255,255,255,0.15);
            border-radius: 50px;
            background: rgba(255,255,255,0.05);
            color: var(--white);
            font-family: 'Work Sans', sans-serif;
            font-size: 15px;
            outline: none;
            transition: all 0.4s var(--ease-out-expo);
        }
        .newsletter-input::placeholder { color: rgba(255,255,255,0.4); }
        .newsletter-input:focus {
            border-color: var(--primary);
            background: rgba(255,255,255,0.08);
            box-shadow: 0 0 30px rgba(232,62,140,0.2);
        }
        .newsletter-btn {
            padding: 18px 40px;
            background: var(--primary);
            color: var(--white);
            border: none;
            border-radius: 50px;
            font-family: 'Work Sans', sans-serif;
            font-weight: 600;
            font-size: 13px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.4s var(--ease-out-expo);
            white-space: nowrap;
            position: relative;
            overflow: hidden;
        }
        .newsletter-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.6s ease;
        }
        .newsletter-btn:hover::before { left: 100%; }
        .newsletter-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(232,62,140,0.3);
        }
        .newsletter-note {
            font-family: 'Work Sans', sans-serif;
            font-size: 12px;
            color: rgba(255,255,255,0.4);
            margin-top: 25px;
        }

        @media (min-width: 1250px) {
            .product-card:nth-last-child(-n+2) { display: none; }
        }

        @media (max-width: 1024px) {
            .category-grid { grid-template-columns: repeat(2, 1fr); }
            .category-card { height: 400px; }
            .products-grid { grid-template-columns: repeat(2, 1fr); }
            .philosophy-container {
                grid-template-columns: 1fr;
                gap: 60px;
            }
            .philosophy-image::before { display: none; }
            .testimonials-grid { grid-template-columns: repeat(2, 1fr); }
            .instagram-grid { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 768px) {
            .custom-cursor, .custom-cursor-dot { display: none; }
            .hero-section { min-height: 600px; }
            .hero-cta {
                flex-direction: column;
                align-items: center;
            }
            .btn-primary, .btn-secondary {
                width: 100%;
                max-width: 300px;
                justify-content: center;
            }
            .category-grid { grid-template-columns: 1fr; }
            .category-card { height: 350px; }
            .products-grid { grid-template-columns: 1fr; }
            .values-grid { grid-template-columns: 1fr; }
            .testimonials-grid { grid-template-columns: 1fr; }
            .instagram-grid { grid-template-columns: repeat(2, 1fr); }
            .newsletter-form { flex-direction: column; }
            .newsletter-btn { width: 100%; }
        }
        @media (max-width: 480px) {
            .category-section, .featured-section, .philosophy-section, .testimonials-section, .instagram-section { padding: 80px 15px; }
            .promo-banner { padding: 80px 15px; }
            .testimonial-card { padding: 30px; }
            .testimonial-card::before { font-size: 50px; }
        }

        /* ===== SPLIT PRELOADER ===== */
        .preloader {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: flex;
            background: #faf8f5;
            overflow: hidden;
            pointer-events: none; /* Allows clicks to pass through during exit */
        }
        .preloader-panel {
            position: relative;
            width: 50%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #faf8f5 0%, #f5f0eb 100%);
            will-change: transform; /* GPU Acceleration for smoothness */
            transform: translateX(0);
        }
        .preloader-left { border-right: 1px solid rgba(0,0,0,0.05); }
        .preloader-right { border-left: 1px solid rgba(0,0,0,0.05); }

        .preloader-inner {
            text-align: center;
            padding: 40px;
            opacity: 1;
            transition: opacity 0.3s ease;
        }
        .preloader.exiting .preloader-inner { opacity: 0; }

        /* Logo */
        .preloader-logo {
            font-family: 'Playfair Display', serif;
            font-size: clamp(3rem, 8vw, 5rem);
            font-weight: 600;
            color: var(--text-dark);
            letter-spacing: -3px;
            margin-bottom: 20px;
            display: flex;
            justify-content: center;
        }
        .logo-letter {
            display: inline-block;
            opacity: 0;
            transform: translateY(40px);
            animation: letterUp 0.6s cubic-bezier(0.77, 0, 0.175, 1) forwards;
            animation-delay: calc(var(--i) * 0.08s + 0.3s);
        }
        @keyframes letterUp { to { opacity: 1; transform: translateY(0); } }

        .preloader-tagline {
            font-family: 'Work Sans', sans-serif;
            font-size: 12px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-top: 15px;
        }

        /* Progress */
        .preloader-progress { margin: 30px 0 20px; }
        .progress-track {
            width: 160px; height: 2px;
            background: rgba(0,0,0,0.08);
            margin: 0 auto 15px;
            border-radius: 2px; overflow: hidden;
        }
        .progress-fill {
            height: 100%; width: 0%;
            background: linear-gradient(90deg, var(--primary), var(--primary-dark));
            transition: width 0.1s linear;
        }
        .progress-text {
            font-family: 'Work Sans', sans-serif;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        /* EXIT ANIMATION - SPLIT */
        .preloader.exiting .preloader-left {
            animation: slideLeft 1s cubic-bezier(0.77, 0, 0.175, 1) forwards;
            animation-delay: 0.2s;
        }
        .preloader.exiting .preloader-right {
            animation: slideRight 1s cubic-bezier(0.77, 0, 0.175, 1) forwards;
            animation-delay: 0.2s;
        }
        @keyframes slideLeft { to { transform: translateX(-100%); } }
        @keyframes slideRight { to { transform: translateX(100%); } }

        /* Mobile */
        @media (max-width: 768px) {
            .preloader-panel { width: 100%; }
            .preloader-right { display: none; }
            .preloader-logo { font-size: clamp(2.5rem, 7vw, 3.5rem); }
        }
    </style>
</head>
<body>
    <!-- Split Preloader -->
    <div class="preloader" id="preloader">
        <div class="preloader-panel preloader-left">
            <div class="preloader-inner">
                <div class="preloader-logo">
                    <span class="logo-letter" style="--i:0">b</span>
                    <span class="logo-letter" style="--i:1">e</span>
                    <span class="logo-letter" style="--i:2">a</span>
                    <span class="logo-letter" style="--i:3">u</span>
                    <span class="logo-letter" style="--i:4">t</span>
                    <span class="logo-letter" style="--i:5">y</span>
                </div>
                <p class="preloader-tagline">True to Yourself</p>
            </div>
        </div>
        <div class="preloader-panel preloader-right">
            <div class="preloader-inner">
                <div class="preloader-progress">
                    <div class="progress-track">
                        <div class="progress-fill" id="progress-fill"></div>
                    </div>
                    <span class="progress-text" id="progress-text">Loading</span>
                </div>
                <p class="preloader-tagline">Kind to Nature</p>
            </div>
        </div>
    </div>

    <div class="grain-overlay"></div>
    <div class="overlay" id="overlay" onclick="closeAllDrawers()"></div>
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
    <div class="drawer cart-drawer" id="cart-drawer">
        <div class="drawer-header">
            <h2>Cart<sup>(0)</sup></h2>
            <i class="fa-solid fa-xmark" onclick="closeAllDrawers()"></i>
        </div>
        <div class="cart-body" id="cart-body"></div>
    </div>
    <nav class="navbar" id="navbar">
        <div class="mobile-icons-left">
            <i class="fas fa-bars" onclick="openSidebar()"></i>
            <i class="fas fa-search search-trigger" onclick="toggleSearch(event)"></i>
        </div>
        <div class="nav-logo">beauty</div>
        <div class="nav-center" id="nav-center">
            <ul class="nav-links" id="nav-links">
                <li class="has-dropdown">Shop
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
    <div class="search-container-mob">
        <input type="text" placeholder="Search for products, categories..." id="search-input-mob">
    </div>
    <main class="main-page">
        <section class="hero-section" data-parallax="hero">
            <div class="hero-bg" data-parallax-bg></div>
            <div class="hero-overlay"></div>
            <div class="hero-content">
                <span class="hero-subtitle" data-split-text>Premium Beauty Essentials</span>
                <h1 class="hero-title" data-hero-title>
                    <span class="line"><span class="line-inner">True to Yourself,</span></span>
                    <span class="line"><span class="line-inner"><em>Kind to Nature</em></span></span>
                </h1>
                <p class="hero-description" data-reveal>Discover our curated collection of clean, conscious beauty products that nourish your skin while respecting the planet. Experience the harmony between nature and science.</p>
                <div class="hero-cta" data-reveal>
                    <a href="products.php" class="btn-primary magnetic-btn">
                        <i class="fas fa-shopping-bag"></i> Shop Now
                    </a>
                    <a href="#philosophy" class="btn-secondary magnetic-btn">
                        <i class="fas fa-heart"></i> Our Story
                    </a>
                </div>
            </div>
            <div class="scroll-indicator" data-reveal>
                <span></span>
                <i class="fas fa-chevron-down"></i>
            </div>
        </section>
        <section class="category-section">
            <div class="section-header" data-reveal>
                <span class="section-label">Explore</span>
                <h2 class="section-title">Shop by Category</h2>
                <p class="section-subtitle">Find the perfect products for your beauty routine</p>
            </div>
            <div class="category-grid">
                <div class="category-card" data-parallax-card>
                    <div class="category-card-inner">
                        <img src="https://media.naheed.pk/catalog/product/cache/2f2d0cb0c5f92580479e8350be94f387/1/1/1163091-1.jpg" alt="Face Care" loading="lazy" data-parallax-img>
                        <div class="category-overlay">
                            <h3 class="category-name">Lipsticks</h3>
                            <a href="products.php?category=1" class="category-link">Explore Lipsticks <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
                <div class="category-card" data-parallax-card>
                    <div class="category-card-inner">
                        <img src="https://images.unsplash.com/photo-1556228578-0d85b1a4d571?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Body Care" loading="lazy" data-parallax-img>
                        <div class="category-overlay">
                            <h3 class="category-name">Foundations</h3>
                            <a href="products.php?category=2" class="category-link">Explore Foundations <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
                <div class="category-card" data-parallax-card>
                    <div class="category-card-inner">
                        <img src="https://images.unsplash.com/photo-1527799820374-dcf8d9d4a388?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Hair Care" loading="lazy" data-parallax-img>
                        <div class="category-overlay">
                            <h3 class="category-name">Imitation Jwelery</h3>
                            <a href="products.php?category=3" class="category-link">Explore Imitation Jwelery <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
                <div class="category-card" data-parallax-card>
                    <div class="category-card-inner">
                        <img src="https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Essential Oils" loading="lazy" data-parallax-img>
                        <div class="category-overlay">
                            <h3 class="category-name">Essential Oils</h3>
                            <a href="products.php?category=4" class="category-link">Explore Oils <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="featured-section">
            <div class="section-header" data-reveal>
                <span class="section-label">Bestsellers</span>
                <h2 class="section-title">Our Most Loved Products</h2>
                <p class="section-subtitle">Discover what our customers can't stop raving about</p>
            </div>
            <div class="products-grid">
                <?php if (!empty($featured_products)): ?>
                    <?php foreach ($featured_products as $index => $product): ?>
                        <div class="product-card" data-parallax-card>
                            <div class="product-image">
                                <?php if ($product['image']): ?>
                                    <?php if (filter_var($product['image'], FILTER_VALIDATE_URL)): ?>
                                        <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy" data-parallax-img>
                                    <?php elseif (file_exists('../../../uploads/products/' . $product['image'])): ?>
                                        <img src="../../../uploads/products/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy" data-parallax-img>
                                    <?php else: ?>
                                        <img src="https://images.unsplash.com/photo-1620916566398-39f1143ab7be?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy" data-parallax-img>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <img src="https://images.unsplash.com/photo-1620916566398-39f1143ab7be?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy" data-parallax-img>
                                <?php endif; ?>
                                <button class="quick-add-btn magnetic-btn" onclick="event.stopPropagation(); addToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>', <?php echo $product['price']; ?>, '<?php echo $product['image'] ? (filter_var($product['image'], FILTER_VALIDATE_URL) ? $product['image'] : '../../../uploads/products/' . $product['image']) : 'https://via.placeholder.com/60x60?text=No+Img'; ?>', this)">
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
                    <div class="product-card" data-parallax-card>
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Hydrating Face Serum" loading="lazy" data-parallax-img>
                            <span class="sale-badge">Sale</span>
                            <button class="quick-add-btn magnetic-btn" onclick="event.stopPropagation(); addToCart(1, 'Hydrating Face Serum', 49.99, 'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Face Care</span>
                            <h3 class="product-name">Hydrating Face Serum</h3>
                            <p class="product-price">$49.99 <span class="original">$65.00</span></p>
                        </div>
                    </div>
                    <div class="product-card" data-parallax-card>
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1556228720-195a672e8a03?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Nourishing Body Lotion" loading="lazy" data-parallax-img>
                            <button class="quick-add-btn magnetic-btn" onclick="event.stopPropagation(); addToCart(2, 'Nourishing Body Lotion', 34.99, 'https://images.unsplash.com/photo-1556228720-195a672e8a03?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Body Care</span>
                            <h3 class="product-name">Nourishing Body Lotion</h3>
                            <p class="product-price">$34.99</p>
                        </div>
                    </div>
                    <div class="product-card" data-parallax-card>
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1527799820374-dcf8d9d4a388?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Repair Hair Mask" loading="lazy" data-parallax-img>
                            <button class="quick-add-btn magnetic-btn" onclick="event.stopPropagation(); addToCart(3, 'Repair Hair Mask', 42.99, 'https://images.unsplash.com/photo-1527799820374-dcf8d9d4a388?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Hair Care</span>
                            <h3 class="product-name">Repair Hair Mask</h3>
                            <p class="product-price">$42.99</p>
                        </div>
                    </div>
                    <div class="product-card" data-parallax-card>
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Lavender Essential Oil" loading="lazy" data-parallax-img>
                            <span class="sale-badge">Sale</span>
                            <button class="quick-add-btn magnetic-btn" onclick="event.stopPropagation(); addToCart(4, 'Lavender Essential Oil', 28.99, 'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Essential Oils</span>
                            <h3 class="product-name">Lavender Essential Oil</h3>
                            <p class="product-price">$28.99 <span class="original">$38.00</span></p>
                        </div>
                    </div>
                    <div class="product-card product-card-last" data-parallax-card>
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1571781926291-c477ebfd024b?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Vitamin C Brightening Cream" loading="lazy" data-parallax-img>
                            <button class="quick-add-btn magnetic-btn" onclick="event.stopPropagation(); addToCart(5, 'Vitamin C Brightening Cream', 56.99, 'https://images.unsplash.com/photo-1571781926291-c477ebfd024b?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Face Care</span>
                            <h3 class="product-name">Vitamin C Brightening Cream</h3>
                            <p class="product-price">$56.99</p>
                        </div>
                    </div>
                    <div class="product-card product-card-last" data-parallax-card>
                        <div class="product-image">
                            <img src="https://images.unsplash.com/photo-1598440947619-2c35fc9aa908?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Rosehip Facial Oil" loading="lazy" data-parallax-img>
                            <button class="quick-add-btn magnetic-btn" onclick="event.stopPropagation(); addToCart(6, 'Rosehip Facial Oil', 45.99, 'https://images.unsplash.com/photo-1598440947619-2c35fc9aa908?ixlib=rb-4.0.3&auto=format&fit=crop&w=60&q=80', this)">
                                <i class="fas fa-plus"></i> Add to Cart
                            </button>
                        </div>
                        <div class="product-details">
                            <span class="product-category-tag">Lipstick</span>
                            <h3 class="product-name">Rosehip Facial Oil</h3>
                            <p class="product-price">$45.99</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="view-all-btn" data-reveal>
                <a href="products.php" class="btn-primary magnetic-btn">View All Products <i class="fas fa-arrow-right"></i></a>
            </div>
        </section>
        <section class="philosophy-section" id="philosophy">
            <div class="philosophy-container">
                <div class="philosophy-image" data-reveal data-parallax-card>
                    <div class="philosophy-image-wrapper">
                        <img src="../images/landingpage.avif" alt="Natural Beauty Products" loading="lazy" data-parallax-img>
                    </div>
                </div>
                <div class="philosophy-content" data-reveal>
                    <span class="section-label">Our Philosophy</span>
                    <h2 class="section-title">Beauty That Cares</h2>
                    <p class="philosophy-text">We believe that true beauty comes from within and is enhanced by products that respect both your skin and our planet. Our carefully curated collection features only the finest natural and organic ingredients, sourced ethically and crafted with love.</p>
                    <div class="values-grid">
                        <div class="value-item">
                            <div class="value-icon"><i class="fas fa-leaf"></i></div>
                            <div class="value-content"><h4>Natural Ingredients</h4><p>100% plant-based formulas</p></div>
                        </div>
                        <div class="value-item">
                            <div class="value-icon"><i class="fas fa-paw"></i></div>
                            <div class="value-content"><h4>Cruelty-Free</h4><p>Never tested on animals</p></div>
                        </div>
                        <div class="value-item">
                            <div class="value-icon"><i class="fas fa-recycle"></i></div>
                            <div class="value-content"><h4>Eco-Packaging</h4><p>Sustainable & recyclable</p></div>
                        </div>
                        <div class="value-item">
                            <div class="value-icon"><i class="fas fa-truck"></i></div>
                            <div class="value-content"><h4>Free Shipping</h4><p>On orders over $50</p></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section class="promo-banner">
            <div class="promo-shapes">
                <div class="promo-shape"></div>
                <div class="promo-shape"></div>
                <div class="promo-shape"></div>
            </div>
            <div class="promo-content" data-reveal>
                <span class="promo-label">Limited Time Offer</span>
                <h2 class="promo-title">Get 20% Off Your First Order</h2>
                <p class="promo-text">Join thousands of happy customers who have discovered the power of clean beauty. Use code WELCOME20 at checkout.</p>
                <a href="products.php" class="promo-btn magnetic-btn">Claim Your Offer <i class="fas fa-gift"></i></a>
            </div>
        </section>
        <section class="testimonials-section">
            <div class="section-header" data-reveal>
                <span class="section-label">Testimonials</span>
                <h2 class="section-title">What Our Customers Say</h2>
                <p class="section-subtitle">Real reviews from real beauty enthusiasts</p>
            </div>
            <div class="testimonials-grid">
                <div class="testimonial-card" data-parallax-card>
                    <div class="testimonial-stars">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">"The hydrating serum has completely transformed my skincare routine. My skin feels so much softer and more radiant. I can't recommend it enough!"</p>
                    <div class="testimonial-author">
                        <img src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Sarah M." class="author-avatar" loading="lazy">
                        <div class="author-info"><h4>Sarah Mitchell</h4><p>Verified Buyer</p></div>
                    </div>
                </div>
                <div class="testimonial-card" data-parallax-card>
                    <div class="testimonial-stars">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">"Finally, a brand that delivers on its promises! The natural ingredients make such a difference. My sensitive skin has never looked better."</p>
                    <div class="testimonial-author">
                        <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Emily R." class="author-avatar" loading="lazy">
                        <div class="author-info"><h4>Emily Rodriguez</h4><p>Verified Buyer</p></div>
                    </div>
                </div>
                <div class="testimonial-card" data-parallax-card>
                    <div class="testimonial-stars">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
                    </div>
                    <p class="testimonial-text">"Love the eco-friendly packaging and fast shipping. The essential oils are pure and smell amazing. This is now my go-to beauty store!"</p>
                    <div class="testimonial-author">
                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Jessica T." class="author-avatar" loading="lazy">
                        <div class="author-info"><h4>Jessica Thompson</h4><p>Verified Buyer</p></div>
                    </div>
                </div>
            </div>
        </section>
        <section class="instagram-section">
            <div class="section-header" data-reveal>
                <span class="section-label">@beauty</span>
                <h2 class="section-title">Follow Us on Instagram</h2>
                <p class="section-subtitle">Get inspired by our daily beauty tips and behind-the-scenes</p>
            </div>
            <div class="instagram-grid">
                <div class="instagram-item">
                    <img src="https://images.unsplash.com/photo-1596462502278-27bfdc403348?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay"><i class="fab fa-instagram"></i></div>
                </div>
                <div class="instagram-item">
                    <img src="https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay"><i class="fab fa-instagram"></i></div>
                </div>
                <div class="instagram-item">
                    <img src="https://images.unsplash.com/photo-1512496015851-a90fb38ba796?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay"><i class="fab fa-instagram"></i></div>
                </div>
                <div class="instagram-item">
                    <img src="https://images.unsplash.com/photo-1571781926291-c477ebfd024b?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay"><i class="fab fa-instagram"></i></div>
                </div>
                <div class="instagram-item">
                    <img src="https://images.unsplash.com/photo-1556228578-0d85b1a4d571?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay"><i class="fab fa-instagram"></i></div>
                </div>
                <div class="instagram-item">
                    <img src="https://images.unsplash.com/photo-1598440947619-2c35fc9aa908?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&q=80" alt="Instagram Post" loading="lazy">
                    <div class="instagram-overlay"><i class="fab fa-instagram"></i></div>
                </div>
            </div>
            <div class="instagram-cta" data-reveal>
                <a href="https://instagram.com" target="_blank" class="magnetic-btn">Follow @beauty <i class="fas fa-arrow-right"></i></a>
            </div>
        </section>
        <section class="newsletter-section">
            <div class="newsletter-container" data-reveal>
                <h2 class="newsletter-title">Join Our Beauty Community</h2>
                <p class="newsletter-text">Subscribe to get exclusive offers, beauty tips, and be the first to know about new arrivals. Plus, get 10% off your first order!</p>
                <form class="newsletter-form" onsubmit="return false;">
                    <input type="email" class="newsletter-input" placeholder="Enter your email address" required>
                    <button type="submit" class="newsletter-btn magnetic-btn">Subscribe</button>
                </form>
                <p class="newsletter-note">No spam, only beauty. Unsubscribe anytime.</p>
            </div>
        </section>
    </main>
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
            <div class="region-selector">🇸🇪 SE / SEK <i class="fas fa-chevron-down" style="font-size: 10px; margin-left: 5px;"></i></div>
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
        <div class="big-beauty-text"><h1>beauty</h1></div>
    </footer>

     <script>
        // ===== SPLIT PRELOADER JS =====
        (function() {
            const preloader = document.getElementById('preloader');
            if (!preloader) return;

            const progressFill = document.getElementById('progress-fill');
            const progressText = document.getElementById('progress-text');
            const words = ['Loading', 'Curating', 'Beauty', 'Essence'];
            let wordIdx = 0, progress = 0;

            // Progress simulation
            const progInt = setInterval(() => {
                progress = Math.min(100, progress + 2);
                progressFill.style.width = progress + '%';
                if (progress >= 100) clearInterval(progInt);
            }, 50);

            // Word cycling
            const wordInt = setInterval(() => {
                progressText.style.opacity = '0';
                setTimeout(() => {
                    wordIdx = (wordIdx + 1) % words.length;
                    progressText.textContent = words[wordIdx];
                    progressText.style.opacity = '1';
                }, 150);
            }, 600);
            progressText.style.transition = 'opacity 0.15s ease';

            // Exit handler
            function exitPreloader() {
                clearInterval(progInt);
                clearInterval(wordInt);
                progressFill.style.width = '100%';

                // Trigger split animation
                preloader.classList.add('exiting');

                // Wait for animation to finish (1s duration + 0.2s delay + buffer)
                setTimeout(() => {
                    preloader.style.display = 'none';
                    document.body.style.overflow = '';

                    // Start Lenis only after preloader is gone
                    if (typeof window.lenis !== 'undefined') {
                        window.lenis.start();
                        // Smooth scroll to top to reset any potential scroll offset
                        window.lenis.scrollTo(0, { immediate: true });
                    }

                    // Trigger hero animation after preloader
                    setTimeout(() => {
                        triggerHeroAnimation();
                    }, 200); // Small delay after Lenis starts
                }, 1250);
            }

            // Exit on load
            if (document.readyState === 'complete') {
                setTimeout(exitPreloader, 2500);
            } else {
                window.addEventListener('load', () => {
                    setTimeout(exitPreloader, 2500);
                });
            }

            // Prevent scroll during load
            document.body.style.overflow = 'hidden';
        })();

        // LENIS SMOOTH SCROLL
        const lenis = new Lenis({
            duration: 1.2,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            direction: 'vertical',
            gestureDirection: 'vertical',
            smooth: true,
            smoothTouch: false,
            touchMultiplier: 2,
        });
        lenis.stop(); // <--- ADD THIS LINE
        window.lenis = lenis; // Make accessible globally
        function raf(time) {
            lenis.raf(time);
            requestAnimationFrame(raf);
        }
        requestAnimationFrame(raf);
        lenis.on('scroll', ScrollTrigger.update);
        // gsap.ticker.add((time) => { lenis.raf(time * 1000); });
        gsap.ticker.lagSmoothing(0);



        // MAGNETIC BUTTON EFFECT
        const magneticBtns = document.querySelectorAll('.magnetic-btn');
        magneticBtns.forEach(btn => {
            btn.addEventListener('mousemove', (e) => {
                const rect = btn.getBoundingClientRect();
                const x = e.clientX - rect.left - rect.width / 2;
                const y = e.clientY - rect.top - rect.height / 2;
                btn.style.transform = `translate(${x * 0.3}px, ${y * 0.3}px)`;
            });
            btn.addEventListener('mouseleave', () => { btn.style.transform = 'translate(0, 0)'; });
        });

        // GSAP ANIMATIONS
        gsap.registerPlugin(ScrollTrigger);

        // Hero entrance animation (triggered after preloader)
        function triggerHeroAnimation() {
            const heroTl = gsap.timeline();
            heroTl.from('.hero-bg', { scale: 1.2, opacity: 0, duration: 1.5, ease: 'power3.out' })
            .to('.hero-title .line-inner', { y: 0, duration: 1, stagger: 0.15, ease: 'power3.out' }, '-=1')
            .to('.hero-description', { opacity: 1, y: 0, duration: 0.8, ease: 'power3.out' }, '-=0.5')
            .to('.hero-cta', { opacity: 1, y: 0, duration: 0.8, ease: 'power3.out' }, '-=0.5')
            .to('.scroll-indicator', { opacity: 1, duration: 0.6, ease: 'power3.out' }, '-=0.3')
            .add(() => { document.querySelector('.hero-title').classList.add('animated'); });
        }

        // Hero parallax on scroll
        gsap.to('.hero-bg', {
            yPercent: 30,
            ease: 'none',
            scrollTrigger: { trigger: '.hero-section', start: 'top top', end: 'bottom top', scrub: true }
        });
        gsap.to('.hero-content', {
            yPercent: -20,
            opacity: 0,
            ease: 'none',
            scrollTrigger: { trigger: '.hero-section', start: 'top top', end: '50% top', scrub: true }
        });

        // 3D PARALLAX EFFECTS FOR IMAGES
        const parallaxCards = document.querySelectorAll('[data-parallax-card]');
        parallaxCards.forEach((card) => {
            const img = card.querySelector('[data-parallax-img]');
            if (img) {
                gsap.to(img, {
                    yPercent: -15,
                    ease: 'none',
                    scrollTrigger: { trigger: card, start: 'top bottom', end: 'bottom top', scrub: 1 }
                });
            }
        });

        // SCROLL REVEAL ANIMATIONS
        const revealElements = document.querySelectorAll('[data-reveal]');
        revealElements.forEach((el, index) => {
            gsap.fromTo(el, { opacity: 0, y: 40, scale: 0.98, display: 'none' },
                { opacity: 1, y: 0, scale: 1, display: 'block', duration: 1.0, delay: index * 0.05, ease: 'power2.out',
                  scrollTrigger: { trigger: el, start: 'top 80%', toggleActions: 'play none none none' }
                });
        });

        // Stagger animations for grids
        gsap.fromTo('.category-card', { opacity: 0, y: 50 },
            { opacity: 1, y: 0, duration: 1.0, stagger: 0.1, ease: 'power2.out',
              scrollTrigger: { trigger: '.category-grid', start: 'top 80%' }
            });
        gsap.fromTo('.product-card', { opacity: 0, y: 40, scale: 0.95 },
            { opacity: 1, y: 0, scale: 1, duration: 1.0, stagger: 0.1, ease: 'power2.out',
              scrollTrigger: { trigger: '.products-grid', start: 'top 80%' }
            });
        gsap.fromTo('.testimonial-card', { opacity: 0, y: 40 },
            { opacity: 1, y: 0, duration: 1.0, stagger: 0.1, ease: 'power2.out',
              scrollTrigger: { trigger: '.testimonials-grid', start: 'top 80%' }
            });
        gsap.fromTo('.instagram-item', { opacity: 0, scale: 0.9 },
            { opacity: 1, scale: 1, duration: 1.0, stagger: 0.08, ease: 'power2.out',
              scrollTrigger: { trigger: '.instagram-grid', start: 'top 80%' }
            });
        gsap.fromTo('.value-item', { opacity: 0, y: 30 },
            { opacity: 1, y: 0, duration: 1.0, stagger: 0.1, ease: 'power2.out',
              scrollTrigger: { trigger: '.values-grid', start: 'top 80%' }
            });

        // 3D TILT EFFECT ON CARDS
        const tiltCards = document.querySelectorAll('.product-card, .testimonial-card');
        tiltCards.forEach(card => {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                const rotateX = (y - centerY) / 20;
                const rotateY = (centerX - x) / 20;
                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-10px)`;
            });
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) translateY(0)';
            });
        });

        // CART JAVASCRIPT
        let cart = [];
        try {
            const cartData = localStorage.getItem('beauty_cart');
            cart = cartData ? JSON.parse(cartData) : [];
        } catch (error) {
            console.error('Error loading cart from localStorage:', error);
            cart = [];
        }
        function saveCart() {
            localStorage.setItem('beauty_cart', JSON.stringify(cart));
            updateCartCount();
            updateCartDisplay();
        }
        window.addToCart = function(id, name, price, image, button) {
            try {
                if (button && button.disabled) return;
                if (button) {
                    button.disabled = true;
                    button.classList.add('loading');
                    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
                }
                const existing = cart.find(item => item.id == id);
                if (existing) {
                    existing.quantity += 1;
                } else {
                    cart.push({ id: id, name: name, price: parseFloat(price), image: image || 'https://via.placeholder.com/60x60?text=No+Img', quantity: 1 });
                }
                saveCart();
                if (button) {
                    setTimeout(() => {
                        button.classList.remove('loading');
                        button.classList.add('success');
                        button.innerHTML = '<i class="fas fa-check"></i> Added';
                        setTimeout(() => {
                            button.classList.remove('success');
                            button.disabled = false;
                            button.innerHTML = '<i class="fas fa-plus"></i> Add to Cart';
                        }, 1500);
                    }, 300);
                }
            } catch (error) {
                console.error('Error in addToCart:', error);
                alert('Error adding item to cart: ' + error.message);
                if (button) {
                    button.disabled = false;
                    button.classList.remove('loading');
                    button.innerHTML = '<i class="fas fa-plus"></i> Add to Cart';
                }
            }
        }
        window.removeFromCart = function(id) {
            cart = cart.filter(item => item.id != id);
            saveCart();
        }
        window.updateCartCount = function() {
            const count = cart.reduce((sum, item) => sum + item.quantity, 0);
            const badge = document.querySelector('.fa-shopping-bag .cart-count');
            const headerSup = document.querySelector('.drawer-header h2 sup');
            if (count > 0) {
                if (badge) badge.textContent = count;
                else {
                    const span = document.createElement('span');
                    span.className = 'cart-count';
                    span.textContent = count;
                    document.querySelector('.fa-shopping-bag').appendChild(span);
                }
            } else if (badge) badge.remove();
            if (headerSup) headerSup.textContent = `(${count})`;
        }
        window.updateCartDisplay = function() {
            const cartBody = document.getElementById('cart-body');
            if (!cartBody) return;
            if (cart.length === 0) {
                cartBody.classList.remove('has-items');
                cartBody.innerHTML = `<h1>Your cart is <br><em>empty</em></h1><a href="products.php"><button class="browse-btn" onclick="closeAllDrawers()">BROWSE PRODUCTS<div class="arrow-circle"><i class="fas fa-arrow-right"></i></div></button></a>`;
                return;
            }
            cartBody.classList.add('has-items');
            let total = 0;
            let itemsHtml = '';
            cart.forEach(item => {
                const subtotal = item.price * item.quantity;
                total += subtotal;
                itemsHtml += `<div class="cart-item"><img src="${item.image || 'https://via.placeholder.com/60x60?text=No+Img'}" alt="${item.name}"><div class="item-details"><h4>${item.name}</h4><p>$${item.price.toFixed(2)} × ${item.quantity}</p><p class="subtotal">$${subtotal.toFixed(2)}</p></div><button onclick="removeFromCart(${item.id})" class="remove-btn"><i class="fa-solid fa-xmark"></i></button></div>`;
            });
            cartBody.innerHTML = `<div class="cart-items-wrapper" data-lenis-prevent>${itemsHtml}</div><div class="cart-footer"><div class="cart-total"><strong>Total: $${total.toFixed(2)}</strong></div><button class="checkout-btn" onclick="window.location.href='checkout.php'">CHECKOUT<div class="arrow-circle"><i class="fas fa-arrow-right"></i></div></button></div>`;
        }
        // Fallback: Stop/Start Lenis on Hover
        document.addEventListener('mouseover', (e) => {
            if (e.target.closest('.cart-items-wrapper')) {
                if (lenis) lenis.stop();
            }
        });
        document.addEventListener('mouseout', (e) => {
            if (!e.target.closest('.cart-items-wrapper') && !e.relatedTarget?.closest('.cart-items-wrapper')) {
                if (lenis) lenis.start();
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            updateCartCount();
            updateCartDisplay();
        });

        // NEWSLETTER FORM
        document.querySelector('.newsletter-form')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            if (email) {
                gsap.to(this, { scale: 1.02, duration: 0.2, yoyo: true, repeat: 1, ease: 'power2.inOut' });
                setTimeout(() => {
                    alert('Thank you for subscribing! Check your email for your 10% discount code.');
                    this.reset();
                }, 300);
            }
        });

        // SMOOTH SCROLL FOR ANCHOR LINKS
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    lenis.scrollTo(target, { offset: -80, duration: 1.5 });
                }
            });
        });

        // REDUCED MOTION SUPPORT
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            // gsap.globalTimeline.timeScale(0);
            // lenis.destroy();
            // Instead, show content immediately
            document.querySelectorAll('[data-reveal]').forEach(el => {
                el.style.opacity = '1';
                el.style.transform = 'translateY(0) scale(1)';
            });
        }
    </script>
    <script src="../js/navbar.js"></script>
</body>
</html>
