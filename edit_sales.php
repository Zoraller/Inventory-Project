<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_sale_id'])) {
    $sale_id = intval($_POST['delete_sale_id']);
    $stmt = $conn->prepare("SELECT product_id, quantity FROM sales WHERE id = ?");
    $stmt->bind_param("i", $sale_id);
    $stmt->execute();
    $stmt->bind_result($product_id, $sold_qty);
    if ($stmt->fetch()) {
        $stmt->close();
        $update = $conn->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
        $update->bind_param("ii", $sold_qty, $product_id);
        $update->execute();
        $update->close();
        $delete = $conn->prepare("DELETE FROM sales WHERE id = ?");
        $delete->bind_param("i", $sale_id);
        $delete->execute();
        $delete->close();
        $message = "✅ Sale deleted successfully.";
    } else {
        $message = "❌ Sale not found.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sale_id'], $_POST['quantity'])) {
    $sale_id = intval($_POST['sale_id']);
    $new_qty = intval($_POST['quantity']);
    $stmt = $conn->prepare("SELECT product_id, quantity FROM sales WHERE id = ?");
    $stmt->bind_param("i", $sale_id);
    $stmt->execute();
    $stmt->bind_result($product_id, $old_qty);
    if (!$stmt->fetch()) {
        $message = "❌ Sale not found.";
        $stmt->close();
    } else {
        $stmt->close();
        $stmt = $conn->prepare("SELECT quantity, price FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $stmt->bind_result($stock, $price);
        $stmt->fetch();
        $stmt->close();
        $available_stock = $stock + $old_qty;
        if ($new_qty < 1) {
            $message = "❌ Quantity must be at least 1.";
        } elseif ($new_qty > $available_stock) {
            $message = "❌ Not enough stock. Max available: $available_stock";
        } else {
            $total = $new_qty * $price;
            $stmt = $conn->prepare("UPDATE sales SET quantity = ?, total_price = ? WHERE id = ?");
            $stmt->bind_param("idi", $new_qty, $total, $sale_id);
            $stmt->execute();
            $stmt->close();
            $new_stock = $available_stock - $new_qty;
            $update = $conn->prepare("UPDATE products SET quantity = ? WHERE id = ?");
            $update->bind_param("ii", $new_stock, $product_id);
            $update->execute();
            $update->close();
            $message = "✅ Sale updated successfully.";
        }
    }
}

$salesQuery = $conn->query("
    SELECT s.id, s.product_id, s.quantity, s.total_price, s.sold_at, p.name, p.price, p.quantity AS stock
    FROM sales s
    JOIN products p ON s.product_id = p.id
    ORDER BY s.sold_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Sales</title>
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
    position: fixed; top: 0; left: 0; width: 220px; height: 100%;
    background-color: rgba(44,62,80,0.9); color: #fff; padding-top: 20px;
    display: flex; flex-direction: column;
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
    font-size: 14px; 
    color: #2c3e50; 
    background: rgba(255,255,255,0.9); 
    padding: 8px 15px; 
    border-radius: 6px; 
    display: inline-block; 
    margin-bottom: 20px; 
}
.box { 
    background: rgba(255,255,255,0.95); 
    border-radius: 10px; 
    box-shadow: 0 4px 12px rgba(0,0,0,0.2); 
    padding: 20px; 
    margin-top: 20px; 
}
table { 
    width: 100%; 
    border-collapse: collapse; 
    margin-top: 10px; 
    font-size: 14px; 
}
th, td {
    padding: 10px; 
    text-align: left; 
    border: 1px solid #ddd
}
th { 
    background-color: #2c3e50; 
    color: white; 
}
tr:hover { 
    background-color: #ecf0f1;
}
input[type="number"] { 
    width: 60px; 
    padding: 5px; 
}
.btn { 
    padding: 5px 10px; 
    font-size: 14px; 
    border: none; 
    border-radius: 4px; 
    cursor: pointer; 
}
.updateBtn { 
    background: #3498db; 
    color: white; 
}
.deleteBtn { 
    background: #e74c3c; 
    color: white;
}
.message { 
    text-align: center; 
    margin-top: 10px; 
}
.success { 
    color: green; 
}
.error { 
    color: red; 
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
  <h3>Edit Sales</h3>
  <?php if ($message): ?>
    <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>
  <table>
    <thead style="background: #f4f4f4;">
      <tr>
        <th>Product</th>
        <th>Quantity</th>
        <th>Total Price</th>
        <th>Date</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $salesQuery->fetch_assoc()): ?>
      <tr>
        <td><?= htmlspecialchars($row['name']) ?></td>
        <td>
          <form method="post" style="display:inline-block;">
            <input type="hidden" name="sale_id" value="<?= $row['id'] ?>">
            <input type="number" name="quantity" value="<?= $row['quantity'] ?>" min="1" max="<?= $row['stock'] + $row['quantity'] ?>">
        </td>
        <td>₱<?= number_format($row['total_price'], 2) ?></td>
        <td><?= date('M d, Y', strtotime($row['sold_at'])) ?></td>
        <td>
            <button type="submit" class="btn updateBtn">Update</button>
          </form>
          <form method="post" style="display:inline-block;" onsubmit="return confirm('Are you sure?');">
            <input type="hidden" name="delete_sale_id" value="<?= $row['id'] ?>">
            <button type="submit" class="btn deleteBtn">Delete</button>
          </form>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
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