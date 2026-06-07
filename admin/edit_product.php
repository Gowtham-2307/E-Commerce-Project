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

// Update product
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name = trim($_POST['name']);
    $price = $_POST['price'];
    $description = trim($_POST['description']);

    $image = $product['image']; // Keep old image by default

    // Check if a new image is uploaded
    if (!empty($_FILES['image']['name'])) {

        $targetDir = "../images/";
        $image = time() . "_" . basename($_FILES["image"]["name"]);
        $targetFile = $targetDir . $image;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {

            // Delete old image if exists
            if (!empty($product['image']) && file_exists("../images/" . $product['image'])) {
                unlink("../images/" . $product['image']);
            }
        }
    }

    $update = $conn->prepare("
        UPDATE products 
        SET name = ?, price = ?, description = ?, image = ?
        WHERE id = ?
    ");

    if ($update->execute([$name, $price, $description, $image, $id])) {
        header("Location: manage_products.php?success=updated");
        exit();
    } else {
        $error = "Failed to update product.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7fa;
        }

        .container {
            width: 600px;
            margin: 50px auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        label {
            font-weight: bold;
            display: block;
            margin-top: 10px;
        }

        input[type="text"],
        input[type="number"],
        textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        textarea {
            height: 120px;
            resize: vertical;
        }

        img {
            margin-top: 10px;
            border: 1px solid #ddd;
            padding: 5px;
            width: 120px;
        }

        .btn {
            margin-top: 20px;
            background: #28a745;
            color: white;
            border: none;
            padding: 12px;
            width: 100%;
            cursor: pointer;
            border-radius: 5px;
            font-size: 16px;
        }

        .btn:hover {
            background: #218838;
        }

        .back {
            display: inline-block;
            margin-top: 15px;
            text-decoration: none;
            color: #007bff;
        }

        .error {
            color: red;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<div class="container">

    <h2>Edit Product</h2>

    <?php if (isset($error)) : ?>
        <p class="error"><?= $error; ?></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Product Name</label>
        <input type="text" name="name"
               value="<?= htmlspecialchars($product['name']); ?>" required>

        <label>Price</label>
        <input type="number" step="0.01" name="price"
               value="<?= $product['price']; ?>" required>

        <label>Description</label>
        <textarea name="description" required><?= htmlspecialchars($product['description']); ?></textarea>

        <label>Current Image</label><br>
        <img src="../images/<?= htmlspecialchars($product['image']); ?>" alt="Product Image">

        <label>Change Image (Optional)</label>
        <input type="file" name="image">

        <button type="submit" class="btn">Update Product</button>

    </form>

    <a href="manage_products.php" class="back">← Back to Products</a>

</div>

</body>
</html>