<?php
// Set the session to last for 1 year (365 days)
$lifetime = 60 * 60 * 24 * 365;
ini_set('session.gc_maxlifetime', $lifetime);
session_set_cookie_params($lifetime);

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include '../includes/db.php';

// Check if product ID is provided
if (!isset($_GET['id'])) {
    die("Product ID not found.");
}

$id = $_GET['id'];

// Fetch product details
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

// Delete image file if it exists
if (!empty($product['image'])) {
    $imagePath = "../images/" . $product['image'];

    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

// Delete product from database
$delete = $conn->prepare("DELETE FROM products WHERE id = ?");

if ($delete->execute([$id])) {
    header("Location: manage_products.php?success=deleted");
    exit();
} else {
    die("Failed to delete product.");
}
?>