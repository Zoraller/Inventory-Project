<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

require 'config.php';

$message = '';
$error = '';

if (isset($_GET['success']) && $_GET['success'] == 1) {
    $message = "✅ Sale recorded successfully.";
}

$result = $conn->query("SELECT id, name, price, quantity FROM products");
$products = $result->fetch_all(MYSQLI_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['product_id'], $_POST['quantity']) || empty($_POST['product_id']) || empty($_POST['quantity'])) {
        $error = "⚠️ Please select a product and enter a quantity.";
    } else {
        $pid = intval($_POST['product_id']);
        $qty = intval($_POST['quantity']);
        $user_id = $_SESSION['user_id'];

        $stmt = $conn->prepare("SELECT quantity, price FROM products WHERE id=?");
        $stmt->bind_param("i", $pid);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            $error = "❌ Product not found.";
        } else {
            $stmt->bind_result($current_stock, $price);
            $stmt->fetch();

            if ($qty > $current_stock) {
                $error = "⚠️ Not enough stock.";
            } else {
                $total_price = $price * $qty;

                $stmt->close();
                $stmt = $conn->prepare("INSERT INTO sales (product_id, quantity, total_price, sold_at, user_id) VALUES (?, ?, ?, NOW(), ?)");
                $stmt->bind_param("iidi", $pid, $qty, $total_price, $user_id);

                if ($stmt->execute()) {
                    $new_stock = $current_stock - $qty;
                    $update = $conn->prepare("UPDATE products SET quantity=? WHERE id=?");
                    $update->bind_param("ii", $new_stock, $pid);
                    $update->execute();
                    $update->close();

                    header("Location: add_sale.php?success=1");
                    exit();
                } else {
                    $error = "❌ Failed to record sale.";
                }
            }
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Add Sale</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />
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
.sidebar-toggle:hover { background-color: #34495e; }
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
.box {
    background: white; 
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    padding: 20px;
    max-width: 100%; 
    margin: auto; 
}
.header-row {
    display: flex; 
    justify-content: space-between; 
    align-items: center; 
    margin-bottom: 15px;
}
h2 {
    font-size: 24px; margin-bottom: 15px; color: #2c3e50; 
}
.message {
    text-align: center;
    margin-bottom: 10px;
    font-size: 13px;
}
.success {
    color: #27ae60;
}
.error {
    color: #e74c3c;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}
th, td {
    padding: 10px; text-align: left; border: 1px solid #ddd
}
th { 
  background-color: #2c3e50; 
  color: white; 
}
tr:hover { 
  background-color: #ecf0f1; 
}
input[type=number] {
    width: 60px;
    padding: 4px;
    font-size: 14px;
}
button.addSaleBtn {
    background: #27ae60;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 13px;
    transition: background-color 0.3s ease;
}
button.addSaleBtn:hover {
    background: #219653;
}
button#editSalesBtn {
    background: #3498db;
    color: white; 
    border: none; 
    padding: 10px 16px; 
    border-radius: 5px; 
    cursor: pointer; 
    font-size: 15px; 
    float: right; 
    margin-bottom: 10px;
}
button#editSalesBtn:hover {
    background: #2980b9;
}
#searchBar {
    width: 100%;
    max-width: 320px;
    padding: 6px 10px;
    font-size: 13px;
    border: 1px solid #ccc;
    border-radius: 5px;
    margin-bottom: 10px;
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
    <div class="header-row">
      <h2>Add New Sale</h2>
      <button id="editSalesBtn" onclick="window.location.href='edit_sales.php'">
        <i class="fas fa-edit"></i> Edit Sales
      </button>
    </div>

    <?php if ($message): ?>
      <div class="message <?= strpos($message, '✅') !== false ? 'success' : 'error' ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <input type="text" id="searchBar" placeholder="🔍 Search product name...">
    
    <table id="productsTable">
      <thead>
        <tr>
          <th>Name</th>
          <th>Price</th>
          <th>Available Quantity</th>
          <th>Quantity to Sell</th>
          <th>Total</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr data-price="<?= $p['price'] ?>" data-stock="<?= $p['quantity'] ?>">
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= number_format($p['price'], 2) ?></td>
            <td><?= $p['quantity'] ?></td>
            <td>
              <form method="post" style="margin:0;">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="number" name="quantity" value="1" min="1" max="<?= $p['quantity'] ?>" required>
            </td>
            <td class="totalCell"><?= number_format($p['price'] * 1, 2) ?></td>
            <td>
                <button type="submit" class="addSaleBtn" onclick="return confirmAddSale(this)">Add Sale</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  </div>
</div>

<script>
function toggleSidebar(){
  document.getElementById('sidebar').classList.toggle('active');
  document.getElementById('mainContent').classList.toggle('shifted');
}

const userProfileToggle = document.getElementById('userProfileToggle');
const userProfileDropdown = document.getElementById('userProfileDropdown');
userProfileToggle.addEventListener('click', () => {
  userProfileToggle.classList.toggle('active');
  userProfileDropdown.classList.toggle('active');
});

function updateDateTime() {
    const now = new Date();
    const options = { month:'numeric', day:'numeric', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' };
    document.getElementById('datetime').innerText = now.toLocaleDateString('en-US', options);
}
setInterval(updateDateTime, 1000);
updateDateTime();

document.querySelectorAll('#productsTable tbody tr').forEach(row => {
  const qtyInput = row.querySelector('input[name="quantity"]');
  const price = parseFloat(row.dataset.price);
  const totalCell = row.querySelector('.totalCell');

  qtyInput.addEventListener('input', () => {
    let qty = parseInt(qtyInput.value);
    if (isNaN(qty) || qty < 1) qty = 1;
    const max = parseInt(qtyInput.max);
    if (qty > max) qty = max;
    qtyInput.value = qty;
    const total = (price * qty).toFixed(2);
    totalCell.textContent = total;
  });
});

function confirmAddSale(button) {
  const row = button.closest('tr');
  const productName = row.cells[0].textContent.trim();
  const quantity = row.querySelector('input[name="quantity"]').value;
  const total = row.querySelector('.totalCell').textContent;

  return confirm(`Are you sure you want to add this sale?\n\nProduct: ${productName}\nQuantity: ${quantity}\nTotal: ₱${total}`);
}

document.getElementById('searchBar').addEventListener('input', function() {
  const filter = this.value.toLowerCase();
  const rows = document.querySelectorAll('#productsTable tbody tr');

  rows.forEach(row => {
    const name = row.cells[0].textContent.toLowerCase();
    if (name.includes(filter)) {
      row.style.display = '';
    } else {
      row.style.display = 'none';
    }
  });
});
</script>
</body>
</html>