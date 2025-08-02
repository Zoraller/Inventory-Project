<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require 'config.php';

$result = $conn->query("SELECT id, name, email, role FROM users");
$users = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Management</title>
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
h3 { 
    font-size: 24px; 
    margin: 0; 
    color: #2c3e50; 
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
a.button {
    background-color: #27ae60; color: white;
    text-decoration: none;
    padding: 10px 16px;
    border-radius: 5px;
    font-size: 15px;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}
th, td {
    padding: 10px; text-align: left; border: 1px solid #ddd;
}
th { 
    background-color: #2c3e50; 
    color: white; 
}
a.button-edit, button.delete {
    display: inline-block;
    border: none;
    font-size: 16px;
    cursor: pointer;
    padding: 6px 10px;
    border-radius: 4px;
    color: white;
    text-decoration: none;
    margin: 0 2px;
}
a.button-edit {
    background-color: #27ae60;
}
a.button-edit:hover {
    background-color: #219653;
}
button.delete {
    background-color: #e74c3c;
}
button.delete:hover {
    background-color: #c0392b;
}
form { display:inline; }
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
    <h3>User Management</h3>
    <a href="add_user.php" class="button">+ Add New User</a>
</div>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (count($users) > 0): ?>
        <?php foreach ($users as $user): ?>
        <tr>
            <td><?= htmlspecialchars($user['id']) ?></td>
            <td><?= htmlspecialchars($user['name']) ?></td>
            <td><?= htmlspecialchars($user['email']) ?></td>
            <td><?= htmlspecialchars($user['role']) ?></td>
            <td>
                <a href="edit_user.php?id=<?= $user['id'] ?>" class="button-edit">💾</a>
                <form method="post" action="delete_user.php" onsubmit="return confirm('Delete this user?');">
                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                    <button type="submit" class="delete">🗑️</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td colspan="5">No users found.</td></tr>
    <?php endif; ?>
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