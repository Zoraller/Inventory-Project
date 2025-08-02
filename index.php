<?php
session_start();

$errors = [
    'login'    => $_SESSION['login_error'] ?? '',
    'register' => $_SESSION['register_error'] ?? ''
];

$activeForm = $_SESSION['active_form'] ?? 'login';

session_unset();

function showError($error) {
    return !empty($error) ? "<p class='error-message'>$error</p>" : '';
}

function isActiveForm($formName, $activeForm) {
    return $formName === $activeForm ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventory System</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
  <div class="form-box <?= isActiveForm('login', $activeForm); ?>" id="login-form">
    <form action="login_register.php" method="post">
      <h2>Login</h2>
      <?= showError($errors['login']); ?>
      <div class="input-group">
        <input type="email" name="email" placeholder=" " required>
        <label>Email</label>
      </div>
      <div class="input-group">
        <input type="password" name="password" placeholder=" " required>
        <label>Password</label>
      </div>
      <button type="submit" name="login">Login</button>
      <p>Don't have an account? <a href="#" onclick="showForm('register-form')">Register</a></p>
    </form>
  </div>

  <div class="form-box <?= isActiveForm('register', $activeForm); ?>" id="register-form">
    <form action="login_register.php" method="post">
      <h2>Register</h2>
      <?= showError($errors['register']); ?>
      <div class="input-group">
        <input type="text" name="name" placeholder=" " required>
        <label>Name</label>
      </div>
      <div class="input-group">
        <input type="email" name="email" placeholder=" " required>
        <label>Email</label>
      </div>
      <div class="input-group">
        <input type="password" name="password" placeholder=" " required>
        <label>Password</label>
      </div>
      <div class="input-group">
        <select name="role" required>
          <option value="" hidden></option>
          <option value="user">User</option>
          <option value="admin">Admin</option>
        </select>
        <label>Role</label>
      </div>
      <button type="submit" name="register">Register</button>
      <p>Already have an account? <a href="#" onclick="showForm('login-form')">Login</a></p>
    </form>
  </div>
</div>

<script src="script.js"></script>
</body>
</html>
