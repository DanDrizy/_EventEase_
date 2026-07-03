<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EventEase — Staff Panel</title>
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
    .staff-box {
      background: #fff;
      border-radius: 16px;
      padding: 40px;
      width: 540px;
      max-width: 100%;
      box-shadow: 0 20px 60px rgba(0,0,0,0.08);
      text-align: center;
    }
    .staff-box .avatar {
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
    .staff-box h1 { font-size: 20px; margin-bottom: 2px; }
    .staff-box .role-badge {
      display: inline-block;
      background: #EFE9FF; color: #6D4AFF;
      font-size: 11px; font-weight: 600;
      padding: 4px 14px; border-radius: 20px;
      text-transform: uppercase; letter-spacing: 0.5px;
      margin-bottom: 20px;
    }
    .staff-box .sub { color: #888; font-size: 13px; margin-bottom: 20px; }
    .staff-box .dept-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
      margin-bottom: 20px;
    }
    .staff-box .dept-card {
      display: block;
      background: #f8f7ff;
      border: 2px solid transparent;
      border-radius: 12px;
      padding: 18px 12px;
      text-decoration: none;
      color: #1B1730;
      transition: all 0.2s;
      text-align: center;
    }
    .staff-box .dept-card:hover {
      border-color: #6D4AFF;
      background: #f0ebff;
      transform: translateY(-2px);
    }
    .staff-box .dept-card .emoji { font-size: 28px; display: block; margin-bottom: 6px; }
    .staff-box .dept-card .dname { font-size: 12px; font-weight: 600; }
    .staff-box .btn {
      display: block; width: 100%; padding: 12px;
      border: none; border-radius: 8px;
      font-family: inherit; font-size: 14px; font-weight: 600;
      cursor: pointer; text-decoration: none; transition: background 0.2s;
    }
    .staff-box .btn-outline {
      background: transparent; color: #999;
      border: 1px solid #ddd; margin-top: 8px;
    }
    .staff-box .btn-outline:hover { border-color: #6D4AFF; color: #6D4AFF; }
  </style>
</head>
<body>
  <div class="staff-box">
    <div class="avatar"><?= strtoupper(substr($adminName, 0, 1)) ?></div>
    <h1>Welcome, <?= htmlspecialchars($adminName) ?></h1>
    <div class="role-badge">Staff</div>
    <p class="sub">Your approved departments</p>
    <?php
    $deptEmojis = [
      'Photography'        => '📸',
      'Music'              => '🎵',
      'Decoration Design'  => '🎨',
      'Itorero'            => '🎭',
      'Buffet Service'     => '🍽️',
      'Master of Ceremony' => '🎤',
    ];
    ?>
    <?php if (!empty($adminDepartments)): ?>
    <div class="dept-grid">
      <?php foreach ($adminDepartments as $d): ?>
      <a class="dept-card" href="index.php/budget?dept=<?= urlencode($d) ?>">
        <span class="emoji"><?= $deptEmojis[$d] ?? '📋' ?></span>
        <span class="dname"><?= htmlspecialchars($d) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <a href="../index.php?logout=1" class="btn btn-outline">Sign Out</a>
    <a href="../" class="btn btn-outline" style="margin-top:0">← Back to Main Site</a>
  </div>
</body>
</html>
