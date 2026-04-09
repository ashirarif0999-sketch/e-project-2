<?php
require_once 'includes/db.php';
try {
    $stmt = $pdo->prepare("UPDATE categories SET cat_name = ? WHERE cat_id = ?");
    $stmt->execute(['Lipsticks', 4]);
    echo "Category updated successfully.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>