<?php
session_start();
require_once __DIR__ . '/db.php';

// Flash message helper
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Sanitize input
function clean($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Redirect helper
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Check if user is logged in (admin)
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']);
}

// Require admin login
function require_admin() {
    if (!is_admin_logged_in()) {
        set_flash('error', 'Please login to access admin area.');
        redirect(SITE_URL . '/admin/adminpanel.php?page=login');
    }
}

// JavaScript confirm delete helper
function confirmDelete($message = 'Are you sure you want to delete this item?') {
    return "return confirm('" . addslashes($message) . "');";
}
?>
