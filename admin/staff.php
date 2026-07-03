<h2 style="font-size:18px;font-weight:600;margin-bottom:20px">Staff Management</h2>

<?php
$message = '';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $role = $_POST['role'] ?? 'staff';

  if ($name && $email && $password) {
    $check = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
      $message = '<span style="color:var(--red)">Email already registered.</span>';
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare("INSERT INTO admins (name, email, password, role) VALUES (?, ?, ?, ?)");
      $stmt->execute([$name, $email, $hash, $role]);
      $message = '<span style="color:#2e7d32">Staff member added successfully.</span>';
    }
  } else {
    $message = '<span style="color:var(--red)">All fields are required.</span>';
  }
}

// Handle delete (admin only)
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $delId = (int)$_GET['delete'];
  if ($delId !== (int)$_SESSION['admin_id']) {
    $pdo->prepare("DELETE FROM admins WHERE id = ?")->execute([$delId]);
  }
  header('Location: index.php?page=staff');
  exit;
}

// List all admins
$admins = $pdo->query("SELECT id, name, email, role, created_at FROM admins ORDER BY role DESC, name ASC")->fetchAll();
?>

<?php if ($message): ?>
  <div class="admin-card" style="margin-bottom:20px;font-size:13px"><?= $message ?></div>
<?php endif; ?>

<div class="grid-2">
  <!-- Registration Form -->
  <div class="admin-card">
    <h3 style="font-size:15px;font-weight:600;margin-bottom:16px">Add New Staff</h3>
    <form method="post">
      <div style="margin-bottom:14px">
        <label style="display:block;font-size:12px;font-weight:500;color:var(--gray);margin-bottom:4px">Full Name</label>
        <input type="text" name="name" placeholder="John Doe" required class="input-field" />
      </div>
      <div style="margin-bottom:14px">
        <label style="display:block;font-size:12px;font-weight:500;color:var(--gray);margin-bottom:4px">Email</label>
        <input type="email" name="email" placeholder="staff@eventease.com" required class="input-field" />
      </div>
      <div style="margin-bottom:14px">
        <label style="display:block;font-size:12px;font-weight:500;color:var(--gray);margin-bottom:4px">Password</label>
        <input type="password" name="password" placeholder="••••••••" required class="input-field" />
      </div>
      <div style="margin-bottom:20px">
        <label style="display:block;font-size:12px;font-weight:500;color:var(--gray);margin-bottom:4px">Role</label>
        <select name="role" class="input-field">
          <option value="staff">Staff</option>
          <option value="admin">Admin</option>
        </select>
      </div>
      <button type="submit" name="add_staff" class="btn" style="width:100%">Add Staff</button>
    </form>
  </div>

  <!-- Staff List -->
  <div class="admin-card">
    <h3 style="font-size:15px;font-weight:600;margin-bottom:16px">Current Staff</h3>
    <?php if (count($admins) === 0): ?>
      <p style="color:var(--gray);font-size:13px">No staff members.</p>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:8px">
        <?php foreach ($admins as $a): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border:1px solid var(--line);border-radius:2px">
            <div>
              <div style="font-weight:500;font-size:13px"><?= htmlspecialchars($a['name']) ?></div>
              <div style="font-size:11px;color:var(--gray)"><?= htmlspecialchars($a['email']) ?></div>
            </div>
            <div style="display:flex;align-items:center;gap:10px">
              <span class="status-badge <?= $a['role'] ?>"><?= htmlspecialchars($a['role']) ?></span>
              <?php if ((int)$a['id'] !== (int)$_SESSION['admin_id']): ?>
                <a href="index.php?page=staff&delete=<?= $a['id'] ?>" onclick="return confirm('Remove this staff member?')" style="color:var(--red);font-size:12px;text-decoration:none">Remove</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>