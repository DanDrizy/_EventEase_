<?php
if (!isset($pdo, $adminId, $adminName)) {
  header('Location: ../index.php');
  exit;
}

$validDepts = ['Photography','Music','Decoration Design','Itorero','Buffet Service','Master of Ceremony'];

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['departments'])) {
  $selected = (array)$_POST['departments'];
  $selected = array_intersect($selected, $validDepts);
  if (!empty($selected)) {
    // Clear previous assignments, then insert new ones as pending
    $pdo->prepare("DELETE FROM staff_departments WHERE staff_id = ?")->execute([$adminId]);
    $stmt = $pdo->prepare("INSERT INTO staff_departments (staff_id, department, status) VALUES (?, ?, 'pending')");
    foreach ($selected as $d) {
      $stmt->execute([$adminId, $d]);
    }
    header('Location: ../index.php');
    exit;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EventEase — Choose Department</title>
  <link rel="stylesheet" href="css/staff.css">
  <style>
    body {
      background: #f5f3ff;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 20px;
    }
    .dept-box {
      background: #fff;
      border-radius: 16px;
      padding: 48px;
      width: 640px;
      max-width: 100%;
      box-shadow: 0 20px 60px rgba(0,0,0,0.08);
      text-align: center;
    }
    .dept-box .icon {
      width: 64px; height: 64px;
      border-radius: 50%;
      background: linear-gradient(135deg, #8E6CFF, #4C6FEF);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 26px;
      font-weight: 700;
      margin: 0 auto 16px;
    }
    .dept-box h1 {
      font-size: 22px;
      margin-bottom: 4px;
    }
    .dept-box .sub {
      color: #888;
      font-size: 13px;
      margin-bottom: 28px;
    }
    .dept-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
    }
    .dept-card {
      background: #f8f7ff;
      border: 2px solid transparent;
      border-radius: 12px;
      padding: 20px 12px;
      cursor: pointer;
      transition: all 0.2s;
      text-align: center;
      display: block;
    }
    .dept-card input { display: none; }
    .dept-card:hover {
      border-color: #8E6CFF;
      background: #f0ebff;
      transform: translateY(-2px);
    }
    .dept-card.selected {
      border-color: #6D4AFF;
      background: #ede6ff;
      box-shadow: 0 4px 12px rgba(109,74,255,0.15);
    }
    .dept-card .emoji {
      font-size: 36px;
      display: block;
      margin-bottom: 8px;
    }
    .dept-card .dname {
      font-size: 12px;
      font-weight: 600;
      color: #333;
    }
    .dept-box .btn {
      display: block;
      width: 100%;
      padding: 14px;
      border: none;
      border-radius: 10px;
      font-family: inherit;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 20px;
      transition: background 0.2s;
    }
    .dept-box .btn-primary {
      background: #6D4AFF;
      color: #fff;
    }
    .dept-box .btn-primary:hover {
      background: #5a3ddb;
    }
    .dept-box .btn-primary:disabled {
      background: #c9c9c9;
      cursor: not-allowed;
    }
  </style>
</head>
<body>
  <div class="dept-box">
    <div class="icon"><?= strtoupper(substr($adminName, 0, 1)) ?></div>
    <h1>Welcome, <?= htmlspecialchars($adminName) ?>!</h1>
    <p class="sub">Select your department(s). You'll be able to access them once an admin approves.</p>
    <form method="post" id="dept-form">
      <div class="dept-grid">
        <?php
        $depts = [
          ['Photography', '📸'],
          ['Music', '🎵'],
          ['Decoration Design', '🎨'],
          ['Itorero', '🎭'],
          ['Buffet Service', '🍽️'],
          ['Master of Ceremony', '🎤'],
        ];
        foreach ($depts as $d):
        ?>
        <label class="dept-card">
          <input type="checkbox" name="departments[]" value="<?= htmlspecialchars($d[0]) ?>" onchange="toggleDept(this)">
          <span class="emoji"><?= $d[1] ?></span>
          <span class="dname"><?= htmlspecialchars($d[0]) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
      <button type="submit" class="btn btn-primary" id="dept-submit" disabled>Continue</button>
    </form>
  </div>
  <script>
    function toggleDept(cb) {
      cb.closest('.dept-card').classList.toggle('selected', cb.checked);
      document.getElementById('dept-submit').disabled = !document.querySelectorAll('.dept-card input:checked').length;
    }
  </script>
</body>
</html>
