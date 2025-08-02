<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require 'config.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: products.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (isset($_POST['update'])) {
    $name      = $_POST['name'];
    $price     = $_POST['price'];
    $quantity  = $_POST['quantity'];
    $threshold = $_POST['threshold'];

    $stmt = $conn->prepare("UPDATE products SET name = ?, price = ?, quantity = ?, low_stock_threshold = ? WHERE id = ?");
    $stmt->bind_param("sdiii", $name, $price, $quantity, $threshold, $id);
    $stmt->execute();

    header("Location: products.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Product</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
body {
    font-family: 'Arial', sans-serif;
    background-color: #f4f4f4;
    margin: 0;
    padding: 20px;
}
.box {
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    padding: 20px;
    max-width: 500px;
    margin: auto;
}
h1 {
    text-align: center;
    font-size: 28px;
    margin-bottom: 20px;
    color: #2c3e50;
}
input[type="text"],
input[type="number"] {
    width: 100%;
    padding: 10px;
    margin: 10px 0;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 16px;
}
button {
    background-color: #27ae60;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    cursor: pointer;
    margin-top: 10px;
    width: 100%;
    font-size: 18px;
    transition: background-color 0.3s;
}
button:hover {
    background-color: #219653;
}
.back-button {
    background-color: #3498db;
}
.back-button:hover {
    background-color: #2980b9;
}
</style>
</head>
<body>
    <div class="box">
        <h1>Edit Product</h1>
        <form method="post">
            <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required placeholder="Product Name">
            <input type="number" name="price" value="<?= $product['price'] ?>" step="0.01" required placeholder="Price">
            <input type="number" name="quantity" value="<?= $product['quantity'] ?>" required placeholder="Quantity">
            <input type="number" name="threshold" value="<?= $product['low_stock_threshold'] ?>" required placeholder="Low Stock Threshold">
            <button type="submit" name="update">💾 Update</button>
            <button type="button" class="back-button" onclick="window.location.href='products.php'">🔙 Back</button>
        </form>
    </div>
</body>
</html>