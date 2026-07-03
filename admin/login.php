<?php
session_start();
if (isset($_SESSION['admin_id'])) {
  header('Location: index.php');
  exit;
}

require_once __DIR__ . '/../config/db.php';

$error = '';
$success = '';
$mode = 'login';

if (isset($_GET['registered'])) {
  $success = 'Account created! Please wait for admin approval before signing in.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // ── Login (default when no signup marker) ──
  if (!isset($_POST['signup']) && !empty($_POST['email']) && !empty($_POST['password'])) {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$_POST['email']]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($_POST['password'], $admin['password'])) {
      if ($admin['status'] === 'pending') {
        $error = 'Your account is pending approval by an administrator.';
      } else {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_role'] = $admin['role'];
        header('Location: index.php');
        exit;
      }
    } else {
      $error = 'Invalid email or password.';
    }
  }

  // ── Signup ──
  if (isset($_POST['signup'])) {
    $mode = 'signup';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$name || !$email || !$password) {
      $error = 'All fields are required.';
    } elseif (strlen($password) < 6) {
      $error = 'Password must be at least 6 characters.';
    } else {
      $check = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
      $check->execute([$email]);
      if ($check->fetch()) {
        $error = 'Email already registered.';
      } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (name, email, password, role, status) VALUES (?, ?, ?, 'staff', 'pending')");
        $stmt->execute([$name, $email, $hash]);
        header('Location: login.php?registered=1');
        exit;
        exit;
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EventEase — Admin Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/admin.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background: #1a1a2e;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      color: #222;
    }

    .login-box {
      background: #fff;
      border-radius: 12px;
      padding: 40px;
      width: 380px;
      max-width: 90%;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    }

    .login-box h1 {
      font-size: 22px;
      margin-bottom: 4px;
      text-align: center;
    }

    .login-box .sub {
      color: #888;
      font-size: 13px;
      text-align: center;
      margin-bottom: 24px;
    }

    .login-box label {
      display: block;
      font-size: 12px;
      font-weight: 500;
      margin-bottom: 4px;
      color: #555;
    }

    .login-box input {
      width: 100%;
      padding: 11px 14px;
      border: 1px solid #ddd;
      border-radius: 6px;
      font-family: inherit;
      font-size: 14px;
      outline: none;
      transition: border-color 0.2s;
      margin-bottom: 16px;
    }

    .login-box input:focus {
      border-color: #b5303a;
    }

    .login-box button {
      width: 100%;
      padding: 12px;
      background: #b5303a;
      color: #fff;
      border: none;
      border-radius: 6px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.2s;
    }

    .login-box button:hover {
      background: #8f2530;
    }

    .error {
      color: #b5303a;
      font-size: 13px;
      text-align: center;
      margin-bottom: 12px;
    }

    .login-box .back-link {
      display: block;
      text-align: center;
      margin-top: 16px;
      font-size: 12px;
      color: #999;
      text-decoration: none;
    }

    .login-box .back-link:hover {
      color: #b5303a;
    }

    .login-box .toggle-link {
      display: block;
      text-align: center;
      margin-top: 14px;
      font-size: 12px;
      color: #999;
    }

    .login-box .toggle-link a {
      color: #b5303a;
      font-weight: 500;
      text-decoration: none;
      cursor: pointer;
    }

    .login-box .toggle-link a:hover {
      text-decoration: underline;
    }

    .form-panel {
      display: block;
    }

    .form-panel.hidden {
      display: none;
    }
  </style>
</head>

<body>
  <div class="login-box">
    <h1>EventEase</h1>
    <p class="sub">Staff Administration Panel</p>
    <?php if ($error): ?>
      <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <?php if ($success): ?>
      <p style="color:#2e7d32;font-size:13px;text-align:center;margin-bottom:12px"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <!-- Login Form -->
    <div class="form-panel" id="panel-login">
      <form method="post">
        <label>Email</label>
        <input type="email" name="email" placeholder="staff@gmail.com" required autofocus />
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required />
        <button type="submit">Sign In</button>
      </form>
      <p class="toggle-link">Don't have an account? <a onclick="showPanel('signup')">Sign Up</a></p>
    </div>

    <!-- Signup Form -->
    <div class="form-panel hidden" id="panel-signup">
      <form method="post">
        <label>Full Name</label>
        <input type="text" name="name" placeholder="John Doe" required />
        <label>Email</label>
        <input type="email" name="email" placeholder="staff@eventease.com" required />
        <label>Password</label>
        <input type="password" name="password" placeholder="At least 6 characters" required minlength="6" />
        <button type="submit" name="signup">Sign Up</button>
      </form>
      <p class="toggle-link">Already have an account? <a onclick="showPanel('login')">Sign In</a></p>
    </div>

    <a class="back-link" href="../">← Back to Main Site</a>
  </div>

  <script>
    function showPanel(which) {
      document.getElementById('panel-login').classList.toggle('hidden', which !== 'login');
      document.getElementById('panel-signup').classList.toggle('hidden', which !== 'signup');
    }
    // Show signup panel if there was a signup error
    <?php if ($mode === 'signup'): ?>
      showPanel('signup');
    <?php endif; ?>
  </script>
  </div>
</body>

</html>