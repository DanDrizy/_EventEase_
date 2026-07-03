<?php require_once 'config/db.php'; ?>
<div class="page-title-strip">REGISTER</div>

<div class="auth-wrap">
  <div class="auth-box">
    <h2>Create Account</h2>
    <p class="auth-desc">Register to start booking events.</p>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $name = trim($_POST['name'] ?? '');
      $email = trim($_POST['email'] ?? '');
      $phone = trim($_POST['phone'] ?? '');
      $password = $_POST['password'] ?? '';
      $confirm = $_POST['confirm'] ?? '';

      if ($name && $email && $password && $confirm) {
        if ($password !== $confirm) {
          echo '<div class="auth-error">Passwords do not match.</div>';
        } elseif (strlen($password) < 6) {
          echo '<div class="auth-error">Password must be at least 6 characters.</div>';
        } else {
          $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
          $check->execute([$email]);
          if ($check->fetch()) {
            echo '<div class="auth-error">Email already registered.</div>';
          } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $hash]);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            header('Location: ?page=booking');
            exit;
          }
        }
      } else {
        echo '<div class="auth-error">Please fill in all fields.</div>';
      }
    }
    ?>

    <form method="post" class="auth-form">
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="name" placeholder="John Doe" required />
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" placeholder="your@email.com" required />
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input type="tel" name="phone" placeholder="+1 (555) 000-0000" />
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Min 6 characters" required />
      </div>
      <div class="form-group">
        <label>Confirm Password</label>
        <input type="password" name="confirm" placeholder="Repeat password" required />
      </div>
      <button type="submit" class="auth-btn">Register</button>
    </form>

    <p class="auth-switch">Already have an account? <a href="?page=signin">Sign in here</a></p>
  </div>
</div>
