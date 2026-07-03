<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EventEase — Awaiting Approval</title>
  <link rel="stylesheet" href="css/staff.css">
  <style>
    body {
      background: #f5f3ff;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
    }
    .pending-box {
      background: #fff;
      border-radius: 16px;
      padding: 48px;
      width: 480px;
      max-width: 90%;
      box-shadow: 0 20px 60px rgba(0,0,0,0.08);
      text-align: center;
    }
    .pending-box .icon {
      width: 64px; height: 64px;
      border-radius: 50%;
      background: linear-gradient(135deg, #f5a623, #f57c00);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 30px;
      margin: 0 auto 16px;
    }
    .pending-box h1 { font-size: 20px; margin-bottom: 6px; }
    .pending-box .sub { color: #888; font-size: 13px; margin-bottom: 20px; line-height: 1.6; }
    .pending-box .dept-list { text-align: left; margin: 0 auto 24px; max-width: 260px; }
    .pending-box .dept-list li {
      list-style: none;
      padding: 8px 12px;
      background: #fff8e1;
      border-radius: 8px;
      margin-bottom: 6px;
      font-size: 13px;
      font-weight: 500;
      color: #e65100;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .pending-box .dept-list li .status-dot {
      width: 8px; height: 8px;
      border-radius: 50%;
      background: #f5a623;
      flex-shrink: 0;
    }
    .pending-box .btn {
      display: block;
      width: 100%;
      padding: 12px;
      border: none;
      border-radius: 8px;
      font-family: inherit;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: background 0.2s;
    }
    .pending-box .btn-outline {
      background: transparent;
      color: #999;
      border: 1px solid #ddd;
      margin-top: 10px;
    }
    .pending-box .btn-outline:hover {
      border-color: #6D4AFF;
      color: #6D4AFF;
    }
  </style>
</head>
<body>
  <div class="pending-box">
    <div class="icon">⏳</div>
    <h1>Awaiting Approval</h1>
    <p class="sub">Your department selections are pending review by an administrator. You'll get access once approved.</p>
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
    <ul class="dept-list">
      <?php foreach ($pendingDepts as $d): ?>
      <li><span class="status-dot"></span> <?= ($deptEmojis[$d['department']] ?? '📋') . ' ' . htmlspecialchars($d['department']) ?></li>
      <?php endforeach; ?>
    </ul>
    <a href="../index.php?logout=1" class="btn btn-outline">Sign Out</a>
  </div>
</body>
</html>
