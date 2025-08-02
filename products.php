<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require 'config.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_id'])) {
    $id = intval($_POST['update_id']);
    $product_code = trim($_POST['product_code']);
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $low_stock = intval($_POST['low_stock_threshold']);
    if ($product_code && $name && $price >= 0 && $quantity >= 0 && $low_stock >= 0) {
        $stmt = $conn->prepare("UPDATE products SET product_code=?, name=?, price=?, quantity=?, low_stock_threshold=? WHERE id=?");
        $stmt->bind_param("ssdiii", $product_code, $name, $price, $quantity, $low_stock, $id);
        if (!$stmt->execute()) {
            $error = "Update failed: " . htmlspecialchars($stmt->error);
        }
        $stmt->close();
    } else {
        $error = "Please fill all fields correctly.";
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        $error = "Delete failed: " . htmlspecialchars($stmt->error);
    }
    $stmt->close();
}

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? '';

if ($filter === 'lowstock') {
    $stmt = $conn->prepare("SELECT * FROM products WHERE quantity < low_stock_threshold ORDER BY name ASC");
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} elseif ($search !== '') {
    $stmt = $conn->prepare("SELECT * FROM products WHERE name LIKE CONCAT('%',?,'%') OR product_code LIKE CONCAT('%',?,'%') ORDER BY name ASC");
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $products = $conn->query("SELECT * FROM products ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Product Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
body {
  font-family: Arial, sans-serif;
  margin: 0;
  background: linear-gradient(to bottom right, #e0eafc, #cfdef3);
  color: #333;
}
.sidebar {
  position: fixed;
  top: 0;
  left: 0;
  width: 220px;
  height: 100%;
  background-color: rgba(44,62,80,0.9);
  color: #fff;
  padding-top: 20px;
  display: flex;
  flex-direction: column;
}
.user-profile-toggle {
    padding: 15px 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-avatar {
    font-size: 2.5em;
    color: #bdc3c7;
}

.user-info-display {
    flex-grow: 1;
}

.user-name {
    font-size: 1em;
    font-weight: 600;
    color: #ecf0f1;
}

.user-role {
    font-size: 0.9em;
    color: #bdc3c7;
}

.toggle-icon {
    font-size: 0.8em;
    color: #bdc3c7;
    transition: transform 0.3s ease;
}

.user-profile-toggle.active .toggle-icon {
    transform: rotate(180deg);
}

.user-profile-dropdown {
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    transition: max-height 0.4s ease, opacity 0.4s ease;
    padding: 0 20px;
}

.user-profile-dropdown.active {
    max-height: 150px;
    opacity: 1;
    margin-top: -10px;
    margin-bottom: 15px;
}

.logout-button {
    background: none;
    border: none;
    color: #e74c3c;
    padding: 10px 0;
    width: 100%;
    text-align: left;
    cursor: pointer;
    display: flex;
    align-items: center;
    font-size: 1em;
    transition: background-color 0.3s ease, color 0.3s ease;
}

.logout-button:hover {
    background-color: rgba(231, 76, 60, 0.2);
    color: white;
}

.logout-button .fas {
    margin-right: 10px;
    font-size: 1em;
}

.sidebar button {
    background: none; border: none;
    color: white; text-align: left;
    padding: 15px 20px; font-size: 16px;
    cursor: pointer; width: 100%;
}
.sidebar button:hover { background-color: #34495e; }
.sidebar button .fas { margin-right: 10px; }

.sidebar-toggle {
    display: none; position: fixed; top: 15px; left: 15px;
    font-size: 24px; background: #2c3e50; color: white;
    padding: 10px 15px; border: none; border-radius: 4px;
    z-index: 1100; cursor: pointer;
}
.sidebar-toggle:hover { 
  background-color: #34495e; 
}
.sidebar .user-profile-dropdown .logout-button {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    background: none;
    border: none;
    color: #e74c3c;
    padding: 10px 0;
    font-size: 1em;
    cursor: pointer;
    width: 100%;
    text-align: left;
    transition: background-color 0.3s ease, color 0.3s ease;
}
.sidebar .user-profile-dropdown .logout-button:hover {
    background-color: rgba(231, 76, 60, 0.2);
    color: white;
}
.sidebar .user-profile-dropdown .logout-button .fas {
    margin-right: 10px;
    font-size: 1em;
}

.main-content {
    margin-left: 220px; padding: 20px;
    transition: margin-left 0.3s ease;
}
@media (max-width: 768px) {
    .sidebar { transform: translateX(-100%); }
    .sidebar.active { transform: translateX(0); }
    .main-content { margin-left: 0; }
    .main-content.shifted { margin-left: 220px; }
    .sidebar-toggle { display: block; }
}
.box { 
    background: white; 
    border-radius: 8px; 
    box-shadow: 0 4px 20px rgba(0,0,0,0.1); 
    padding: 20px; 
    max-width: 100%; 
    margin: auto; 
}
h1 { 
    font-size: 24px; 
    margin-bottom: 15px; 
    color: #2c3e50; 
}
.add-button { 
    background-color: #27ae60; 
    color: white; 
    border: none; 
    padding: 10px 16px; 
    border-radius: 5px; 
    cursor: pointer; 
    font-size: 15px; 
    float: right; 
    margin-bottom: 10px; 
}
.add-button:hover { 
    background-color: #219653; 
}
table { 
    width: 100%; 
    border-collapse: collapse; 
}
th, td { 
    padding: 10px; 
    text-align: left; 
    border: 1px solid #ddd; 
}
th { 
    background-color: #2c3e50; 
    color: white; 
}
tr:hover { 
    background-color: #ecf0f1; 
}
.low-stock { 
    background-color: #ffe6e6; 
}
.status-low { 
    color: #e74c3c; 
    font-weight: bold; 
}
.status-ok { 
    color: #2ecc71; 
    font-weight: bold; 
}
.inline-input { 
    width: 100px; 
    padding: 4px 6px; 
    font-size: 14px; 
    border: 1px solid #ccc; 
    border-radius: 4px; 
}
.update-btn, .delete-btn { 
    border: none; 
    padding: 5px 10px; 
    border-radius: 4px; 
    cursor: pointer; 
    font-size: 14px; 
}
.update-btn { 
    background: #27ae60; 
    color: white; 
    margin-right: 4px; 
}
.update-btn:hover { 
    background: #219653; 
}
.delete-btn { 
    background: #e74c3c; 
    color: white; 
}
.delete-btn:hover { 
    background: #c0392b; 
}
.header { 
    font-size: 14px; 
    color: #2c3e50; 
    background: rgba(255,255,255,0.9); 
    padding: 8px 15px; 
    border-radius: 6px; 
    display: inline-block; 
    margin-bottom: 20px; 
}
</style>
</head>
<body>
<button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
<div class="sidebar" id="sidebar">
  <div class="user-profile-toggle" id="userProfileToggle">
    <div class="user-avatar"><i class="fas fa-user-circle"></i></div>
    <div class="user-info-display">
      <div class="user-name"><?= htmlspecialchars($_SESSION['name']); ?></div>
      <div class="user-role"><?= htmlspecialchars(ucfirst($_SESSION['role'])); ?></div>
    </div>
    <i class="fas fa-chevron-down toggle-icon"></i>
  </div>
  <div class="user-profile-dropdown" id="userProfileDropdown">
    <button class="logout-button" onclick="window.location.href='profile_admin.php'">
            <i class="fas fa-user-cog"></i> My Profile
        </button>
    <button class="logout-button" onclick="window.location.href='logout.php'">
        <i class="fas fa-sign-out-alt"></i> Logout
    </button>
  </div>
    <button onclick="window.location.href='admin_page.php'"><i class="fas fa-chart-line"></i> Dashboard</button>
    <button onclick="window.location.href='products.php'"><i class="fas fa-cubes"></i> Products</button>
    <button onclick="window.location.href='add_sale.php'"><i class="fas fa-shopping-cart"></i> Sales</button>
    <button onclick="window.location.href='sales_report.php'"><i class="fas fa-file-alt"></i> Sales Report</button>
    <button onclick="window.location.href='user_manage.php'"><i class="fas fa-users"></i> Users Management</button>
</div>

<div class="main-content" id="mainContent">
<div class="header" id="datetime">Loading...</div>
<div class="box">
<h1>
    <?php if ($filter === 'lowstock'): ?>
    Low Stock Products
    <a href="products.php" style="margin-left:10px; font-size:14px; color:#3498db;"></a>
    <?php else: ?>
    Product Management
    <?php endif; ?>
</h1>
<?php if ($error): ?><div style="color:red;"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<button class="add-button" onclick="window.location.href='add_product.php'">➕ Add Product</button>
<form method="get" style="margin-bottom: 15px; display: flex; gap: 10px; max-width: 400px;">
    <input type="text" name="search" placeholder="🔍 Search by name or product code" value="<?= htmlspecialchars($search) ?>" style="flex:1; padding:6px 10px; border-radius:5px; border:1px solid #ccc;">
    <button type="submit" style="padding:6px 12px; border:none; background:#2c3e50; color:white; border-radius:5px; cursor:pointer;">Search</button>
</form>
<table>
    <tr>
    <th>Product Code</th>
    <th>Name</th>
    <th>Price</th>
    <th>Quantity</th>
    <th>Low Stock</th>
    <th>Status</th>
    <th>Created By</th>
    <th> Created Date </th>
    <th>Actions</th>
    </tr>
    <?php foreach ($products as $product): ?>
    <tr class="<?= $product['quantity'] < $product['low_stock_threshold'] ? 'low-stock' : '' ?>">
    <form method="POST">
        <td><input class="inline-input" name="product_code" value="<?= htmlspecialchars($product['product_code']) ?>" required></td>
        <td><input class="inline-input" name="name" value="<?= htmlspecialchars($product['name']) ?>" required></td>
        <td><input class="inline-input" type="number" step="0.01" name="price" value="<?= htmlspecialchars($product['price']) ?>" required></td>
        <td><input class="inline-input" type="number" name="quantity" value="<?= htmlspecialchars($product['quantity']) ?>" required></td>
        <td><input class="inline-input" type="number" name="low_stock_threshold" value="<?= htmlspecialchars($product['low_stock_threshold']) ?>" required></td>
        <td class="<?= $product['quantity'] < $product['low_stock_threshold'] ? 'status-low' : 'status-ok' ?>">
        <?= $product['quantity'] < $product['low_stock_threshold'] ? '⚠️ Low Stock' : '✅ OK' ?>
        </td>
        <td><?= htmlspecialchars($product['created_by']) ?></td>
        <td><?= htmlspecialchars(date('Y-m-d', strtotime($product['created_at']))) ?></td>
        <td>
        <input type="hidden" name="update_id" value="<?= $product['id'] ?>">
        <button type="submit" class="update-btn">💾</button>
    </form>
    <form method="POST" style="display:inline;">
        <input type="hidden" name="delete_id" value="<?= $product['id'] ?>">
        <button type="submit" onclick="return confirm('Delete this product?')" class="delete-btn">🗑️</button>
    </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('mainContent').classList.toggle('shifted');
}
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('userProfileToggle');
    const dropdown = document.getElementById('userProfileDropdown');
    toggle.addEventListener('click', function(e) {
        e.stopPropagation();
        toggle.classList.toggle('active');
        dropdown.classList.toggle('active');
    });
    document.addEventListener('click', function(e) {
        if (!toggle.contains(e.target) && !dropdown.contains(e.target)) {
            toggle.classList.remove('active');
            dropdown.classList.remove('active');
        }
    });
});
function updateDateTime() {
    const now = new Date();
    const options = { month:'numeric', day:'numeric', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' };
    document.getElementById('datetime').innerText = now.toLocaleDateString('en-US', options);
}
setInterval(updateDateTime, 1000);
updateDateTime();
</script>
</body>
</html>
