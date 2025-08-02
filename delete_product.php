<?php
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

require 'config.php'; 

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['error'] = "Invalid product ID";
    header("Location: products.php");
    exit();
}

try {
    $checkStmt = $conn->prepare("SELECT id FROM products WHERE id = ?");
    $checkStmt->bind_param("i", $id);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows === 0) {
        $_SESSION['error'] = "Product not found";
        header("Location: products.php");
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
        $deleteStmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $deleteStmt->bind_param("i", $id);
        
        if ($deleteStmt->execute()) {
            $_SESSION['success'] = "Product deleted successfully";
        } else {
            $_SESSION['error'] = "Error deleting product";
        }
    } else {
        showConfirmationPage($id);
        exit();
    }

} catch (Exception $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

header("Location: products.php");
exit();

function showConfirmationPage($id) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Confirm Deletion</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
body {
    font-family: -apple-system, BlinkMacSystemFont, sans-serif;
    background-color: #f8f9fa;
    margin: 0;
    padding: 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}
.confirmation-box {
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    padding: 30px;
    width: 100%;
    max-width: 500px;
    text-align: center;
}
.warning-icon {
    color: #dc3545;
    font-size: 50px;
    margin-bottom: 20px;
}
h1 {
    color: #dc3545;
    margin-bottom: 20px;
}
p {
    margin-bottom: 30px;
    color: #6c757d;
}
.buttons {
    display: flex;
    gap: 15px;
}
button {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.3s;
    flex: 1;
}
.confirm-btn {
    background-color: #dc3545;
    color: white;
}
.confirm-btn:hover {
    background-color: #bb2d3b;
}
.cancel-btn {
    background-color: #6c757d;
    color: white;
}
.cancel-btn:hover {
    background-color: #5c636a;
}
</style>
</head>
<body>
    <div class="confirmation-box">
        <div class="warning-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h1>Delete Product?</h1>
        <p>Are you sure you want to delete this product? This action cannot be undone.</p>
        <form method="post" class="buttons">
            <button type="submit" name="confirm_delete" class="confirm-btn">
                <i class="fas fa-trash-alt"></i> Delete
            </button>
            <a href="products.php" class="cancel-btn" style="text-decoration: none; display: block;">
                <button type="button" class="cancel-btn">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </a>
        </form>
    </div>
</body>
</html>
<?php
}
?>