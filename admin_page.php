<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require 'config.php';

$result = $conn->query("SELECT COUNT(*) AS total FROM products");
$row = $result->fetch_assoc();
$totalProducts = $row['total'];

$result = $conn->query("SELECT COUNT(*) AS low_stock FROM products WHERE quantity < low_stock_threshold");
$row = $result->fetch_assoc();
$lowStockProducts = $row['low_stock'];

$topSalesQuery = "
    SELECT p.name, SUM(s.quantity) AS total_sold
    FROM sales s
    JOIN products p ON s.product_id = p.id
    GROUP BY s.product_id
    ORDER BY total_sold DESC
    LIMIT 10
";
$topSalesResult = $conn->query($topSalesQuery);
$topSellingProducts = [];
if ($topSalesResult && $topSalesResult->num_rows > 0) {
    while ($row = $topSalesResult->fetch_assoc()) {
        $topSellingProducts[] = $row;
    }
}

$latestSalesQuery = "
    SELECT s.id, p.name AS product_name, s.total_price
    FROM sales s
    JOIN products p ON s.product_id = p.id
    ORDER BY s.id DESC
    LIMIT 10
";
$latestSalesResult = $conn->query($latestSalesQuery);
$latestSales = [];
if ($latestSalesResult && $latestSalesResult->num_rows > 0) {
    while ($row = $latestSalesResult->fetch_assoc()) {
        $latestSales[] = $row;
    }
}

$recentProductsQuery = "
    SELECT name, price
    FROM products
    ORDER BY id DESC
    LIMIT 10
";
$recentProductsResult = $conn->query($recentProductsQuery);
$recentProducts = [];
if ($recentProductsResult && $recentProductsResult->num_rows > 0) {
    while ($row = $recentProductsResult->fetch_assoc()) {
        $recentProducts[] = $row;
    }
}
$result = $conn->query("SELECT SUM(total_price) AS sold_at FROM sales");
$row = $result->fetch_assoc();
$totalSalesAmount = $row['sold_at'] ?? 0; 

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
body {
    font-family: Arial, sans-serif;
    margin: 0;
    background: linear-gradient(to bottom right, #e0eafc, #cfdef3);
    color: #333;
}
.sidebar {
    position: fixed;
    top: 0; left: 0;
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
.sidebar button:hover { 
    background-color: #34495e; 
}
.sidebar button .fas { 
    margin-right: 10px; 
}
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
.header {
    font-size: 14px; color: #2c3e50;
    background: rgba(255,255,255,0.9);
    padding: 8px 15px; border-radius: 6px;
    display: inline-block; margin-bottom: 20px;
}
.stats-row {
    display: flex; flex-wrap: wrap; gap: 20px;
    margin-top: 30px;
}
.box {
    background: rgba(255,255,255,0.95);
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    padding: 15px 20px; text-align: center;
    flex: 1 1 300px;  
    cursor: pointer;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.box:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.3);
}
.total-products {
     border-left: 5px solid #3498db;
}
.total-sales {
    border-left: 5px solid #2ecc71;
}
.low-stock { 
    border-left: 5px solid #e67e22; 
}
.box h3 { 
    font-size: 16px; 
    margin-bottom: 5px; 
    color: #333; 
}
.overview-number { 
    font-size: 24px; 
    font-weight: bold; 
    color: #2c3e50; 
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    font-size: 14px;
}
table th, table td {
    padding: 8px;
    border-bottom: 1px solid #ccc;
    text-align: left;
}
</style>
</head>
<body>
<button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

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

<div class="stats-row">
    <div class="box total-products" onclick="window.location.href='products.php'">
        <h3><i class="fas fa-cubes"></i> Total Products</h3>
        <div class="overview-number"><?= htmlspecialchars($totalProducts); ?></div>
    </div>
    <div class="box low-stock" onclick="window.location.href='products.php?filter=lowstock'">
        <h3><i class="fas fa-exclamation-triangle"></i> Low Stock</h3>
        <div class="overview-number"><?= htmlspecialchars($lowStockProducts); ?></div>
    </div>
    <div class="box total-sales" onclick="window.location.href='sales_report.php'">
    <h3><i class="fas fa-money-bill-wave"></i> Sales</h3>
    <div class="overview-number"> ₱<?= number_format($totalSalesAmount, 2) ?></div>
    </div>
</div>

<div class="stats-row">
<div class="box">
<h3>Top Selling Products</h3>
<table>
<thead>
    <tr style="background: #f4f4f4;">
        <th>#</th>
        <th>Product Name</th>
        <th>Total Sold</th>
    </tr>
</thead>   
<tbody>
    <?php if (count($topSellingProducts) > 0): ?>
        <?php foreach ($topSellingProducts as $index => $product): ?>
        <tr>
            <td><?= $index + 1 ?></td>
            <td><?= htmlspecialchars($product['name']) ?></td>
            <td><?= $product['total_sold'] ?></td>
        </tr>
        <?php endforeach; ?>
        <?php else: ?>
        <tr><td colspan="3">No sales data available.</td></tr>
    <?php endif; ?>
</tbody>
</table>
</div>

<div class="box">
<h3>Latest Sales</h3>
<table>
    <thead>
        <tr style="background: #f4f4f4;">
            <th>Item</th>
            <th>Total Price</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($latestSales) > 0): ?>
            <?php foreach ($latestSales as $sale): ?>
            <tr>
                <td><?= htmlspecialchars($sale['product_name']) ?></td>
                <td><?= htmlspecialchars($sale['total_price']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr><td colspan="3">No recent sales found.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

    <div class="box">
        <h3>Recently Added Products</h3>
        <table>
            <thead>
                <tr style="background: #f4f4f4;">
                    <th>Item</th>
                    <th>Price</th>
                </tr>
</thead>
<tbody>
<?php if (count($recentProducts) > 0): ?>
    <?php foreach ($recentProducts as $product): ?>
    <tr>
        <td><?= htmlspecialchars($product['name']) ?></td>
        <td><?= htmlspecialchars($product['price']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php else: ?>
    <tr><td colspan="2">No recent products found.</td></tr>
<?php endif; ?>
</tbody>
</table>
    </div>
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