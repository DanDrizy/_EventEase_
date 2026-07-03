<?php require_once 'config/db.php'; ?>
<div class="page-title-strip">SIGN IN</div>

<div class="auth-wrap">
  <div class="auth-box">
    <h2>Welcome Back</h2>
    <p class="auth-desc">Sign in to manage your bookings.</p>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $email = trim($_POST['email'] ?? '');
      $password = $_POST['password'] ?? '';

      if ($email && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
          $_SESSION['user_id'] = $user['id'];
          $_SESSION['user_name'] = $user['name'];
          $_SESSION['user_email'] = $user['email'];
          $redirect = $_GET['redirect'] ?? 'booking';
          header('Location: ?page=' . $redirect);
          exit;
        } else {
          echo '<div class="auth-error">Invalid email or password.</div>';
        }
      } else {
        echo '<div class="auth-error">Please fill in all fields.</div>';
      }
    }
    ?>

    <form method="post" class="auth-form">
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" placeholder="your@email.com" required />
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required />
      </div>
      <button type="submit" class="auth-btn">Sign In</button>
    </form>

    <p class="auth-switch">Don't have an account? <a href="?page=register">Register here</a></p>
  </div>
</div>
