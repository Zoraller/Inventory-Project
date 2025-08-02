<?php
session_start();
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}
require 'config.php';

$email = $_SESSION['email'];
$successMsg = $errorMsg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newName = trim($_POST['name']);
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    $stmt = $conn->prepare("SELECT name, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($dbName, $hashedPassword);
    $stmt->fetch();
    $stmt->close();

if (!empty($currentPassword) || !empty($newPassword) || !empty($confirmPassword)) {
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $errorMsg = "All password fields are required to change password.";
    } elseif (!password_verify($currentPassword, $hashedPassword)) {
        $errorMsg = "Current password is incorrect.";
    } elseif ($newPassword !== $confirmPassword) {
        $errorMsg = "New passwords do not match.";
    } else {
        $hashedNew = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashedNew, $email);
        $stmt->execute();
        $successMsg .= "Password updated successfully. ";
    }
}
if (empty($errorMsg)) {
    $newEmail = trim($_POST['email']);
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = "Invalid email format.";
    } elseif ($newEmail !== $email) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $newEmail);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errorMsg = "Email is already in use.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET email = ? WHERE email = ?");
            $stmt->bind_param("ss", $newEmail, $email);
            $stmt->execute();
            $_SESSION['email'] = $newEmail;
            $email = $newEmail;
            $successMsg .= "Email updated successfully. ";
        }
        $stmt->close();
    }
}

if (empty($errorMsg) && !empty($newName) && $newName !== $dbName) {
    $stmt = $conn->prepare("UPDATE users SET name = ? WHERE email = ?");
    $stmt->bind_param("ss", $newName, $email);  
    $stmt->execute();
    $_SESSION['name'] = $newName;
    $successMsg .= "Name updated successfully.";
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Profile</title>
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
.container {
    background: rgba(255,255,255,0.95);
    border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    padding: 25px; max-width: 600px;
    margin: 40px auto;
}
.container h2 { 
    color: #2c3e50; 
    text-align: center; 
    margin-bottom: 20px; 
}
.container label { 
    font-weight: bold; 
}
.container input[type=text],
.container input[type=email],
.container input[type=password] {
    width: 100%; padding: 10px;
    margin: 8px 0 16px; border: 1px solid #ccc;
    border-radius: 6px;
}
.container button {
    background-color: #2c3e50; color: white;
    padding: 12px; border: none; width: 100%;
    border-radius: 6px; cursor: pointer;
}
.container button:hover { 
    background-color: #34495e; 
}
.message {
    padding: 10px; margin: 20px 0;
    border-radius: 4px;
    animation: fadeout 5s forwards;
}
.success { 
    background-color: #dff0d8; 
    color: #3c763d; 
}
.error { 
    background-color: #f2dede; 
    color: #a94442; 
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
    <div class="container">
        <h2>My Profile</h2>
        <?php if ($successMsg): ?><div class="message success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
        <?php if ($errorMsg): ?><div class="message error"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>
        <form method="POST" id="profileForm">
            <label>Email</label>
            <input type="email" value="<?= htmlspecialchars($_SESSION['email']); ?>" disabled>
            <label>Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($_SESSION['name']); ?>" required>
            <hr style="margin: 20px 0;">
            <label>Current Password</label>
            <input type="password" name="current_password" placeholder="Enter current password">
            <label>New Password</label>
            <input type="password" name="new_password" placeholder="Enter new password">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" placeholder="Confirm new password">
            <button type="submit">Update Profile</button>
        </form>
    </div>
</div>

<script>
function toggleSidebar(){
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('mainContent').classList.toggle('shifted');
}
document.addEventListener('DOMContentLoaded', function(){
    const toggle = document.getElementById('userProfileToggle'),
          dropdown = document.getElementById('userProfileDropdown');
    toggle.addEventListener('click', e => { e.stopPropagation(); toggle.classList.toggle('active'); dropdown.classList.toggle('active'); });
    document.addEventListener('click', e => {
        if (!toggle.contains(e.target) && !dropdown.contains(e.target)) {
            toggle.classList.remove('active');
            dropdown.classList.remove('active');
        }
    });
});

function updateDateTime(){
    const now = new Date(), opts = { month:'numeric', day:'numeric', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit' };
    document.getElementById('datetime').innerText = now.toLocaleDateString('en-US', opts);
}
setInterval(updateDateTime, 1000);
updateDateTime();

document.getElementById('profileForm').addEventListener('submit', e => {
    const newPass = document.querySelector('input[name="new_password"]').value,
          confirm = document.querySelector('input[name="confirm_password"]').value;
    if (newPass && newPass !== confirm) {
        alert("New passwords do not match.");
        e.preventDefault();
    }
});
</script>
</body>
</html>