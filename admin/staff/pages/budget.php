<?php
$currentDept = $_GET['dept'] ?? (!empty($userDepts) ? $userDepts[0] : '');
if (empty($userDepts)) {
  $adminBase = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
  header('Location: ' . $adminBase . '/index.php');
  exit;
}

// Fetch events where this staff has service selections assigned
$today = date('Y-m-d');
$selStmt = $pdo->prepare("
  SELECT DISTINCT sss.booking_id, sss.service
  FROM staff_service_selections sss
  JOIN bookings b ON sss.booking_id = b.id
  WHERE sss.staff_id = ?
    AND ((b.end_date IS NULL AND b.event_date >= ?) OR (b.end_date >= ?))
    AND b.status IN ('paid','confirmed')
    AND b.event_name != ''
  ORDER BY b.event_date ASC
");
$selStmt->execute([$user['id'], $today, $today]);
$selections = $selStmt->fetchAll(PDO::FETCH_ASSOC);

$userServicesPerEvent = [];
$bookingIds = [];
foreach ($selections as $s) {
  $bid = $s['booking_id'];
  $userServicesPerEvent[$bid][] = $s['service'];
  if (!in_array($bid, $bookingIds)) $bookingIds[] = $bid;
}

$events = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $bkStmt = $pdo->prepare("
    SELECT id, event_name, event_date, end_date, services, venue_name, status, total_amount
    FROM bookings
    WHERE id IN ($ph)
    ORDER BY event_date ASC
  ");
  $bkStmt->execute($bookingIds);
  $events = $bkStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch budget allocations for ALL departments across these events
$deptAllocs = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $allocStmt = $pdo->prepare("
    SELECT ba.*, b.total_amount, b.event_name
    FROM budget_allocations ba
    JOIN bookings b ON ba.booking_id = b.id
    WHERE ba.booking_id IN ($ph)
    ORDER BY b.event_date ASC, ba.department ASC
  ");
  $allocStmt->execute($bookingIds);
  foreach ($allocStmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
    $deptAllocs[$a['booking_id']][] = $a;
  }
}

// Filter allocations per event to only the services this staff selected for that event
foreach ($deptAllocs as $bid => $allocs) {
  $allowedServices = $userServicesPerEvent[$bid] ?? [];
  $deptAllocs[$bid] = array_values(array_filter($allocs, fn($a) => in_array($a['department'], $allowedServices)));
}

// Fetch team-level allocations for ALL departments
$teamAllocs = [];
if (!empty($deptAllocs)) {
  $allocIds = [];
  foreach ($deptAllocs as $allocs) {
    foreach ($allocs as $a) {
      $allocIds[] = $a['id'];
    }
  }
  if (!empty($allocIds)) {
    $ph = implode(',', array_fill(0, count($allocIds), '?'));
    $taStmt = $pdo->prepare("SELECT * FROM team_budget_allocations WHERE allocation_id IN ($ph) ORDER BY team_name");
    $taStmt->execute($allocIds);
    foreach ($taStmt->fetchAll(PDO::FETCH_ASSOC) as $t) {
      $teamAllocs[$t['allocation_id']][] = $t;
    }
  }
}

// Summary stats (all departments combined)
$totalEventBudget = array_sum(array_column($events, 'total_amount'));
$totalAllocated = 0;
$allocatedCount = 0;
foreach ($events as $ev) {
  if (isset($deptAllocs[$ev['id']])) {
    $allocatedCount++;
    foreach ($deptAllocs[$ev['id']] as $a) {
      $totalAllocated += (float)$a['percentage'] / 100 * (float)$ev['total_amount'];
    }
  }
}
$totalEvents = count($events);

$initials = strtoupper(substr($user['name'], 0, 1));
?>
<style>
  .sidebar .logout { margin-top: 16px; }
</style>

<div class="header-row">
  <div class="header-left">
    <a href="index.php/budget?dept=<?= urlencode($userDepts[0] ?? '') ?>" class="back-link">←</a>
    <div class="page-title">
      <span class="icon"><?= $deptIcons[$currentDept] ?? '' ?></span>
      My Budget
    </div>
  </div>
  <div class="user-badge">
    <span class="avatar"><?= $initials ?></span>
    <div class="user-info">
      <span class="uname"><?= htmlspecialchars($user['name']) ?></span>
      <span class="udept">Staff Manager</span>
    </div>
  </div>
</div>

<div class="content">
  <div class="budget-stats">
    <div class="bs-card">
      <div class="bs-label">Total Event Budget</div>
      <div class="bs-value">$<?= number_format($totalEventBudget, 2) ?></div>
      <div class="bs-sub">Across <?= $totalEvents ?> upcoming events</div>
    </div>
    <div class="bs-card">
      <div class="bs-label">Total Allocated (Managed Departments)</div>
      <div class="bs-value">$<?= number_format($totalAllocated, 2) ?></div>
      <div class="bs-sub"><?= $allocatedCount ?>/<?= $totalEvents ?> events have budget set</div>
    </div>
    <div class="bs-card">
      <div class="bs-label">Events with Budget</div>
      <div class="bs-value"><?= $allocatedCount ?></div>
      <div class="bs-sub"><?= $totalEvents - $allocatedCount ?> events pending allocation</div>
    </div>
  </div>

  <?php if (empty($events)): ?>
    <div class="ec-empty">No upcoming events assigned to you.</div>
  <?php else: ?>
    <div class="ev-budget-list">
      <?php foreach ($events as $ev):
        $total = (float)$ev['total_amount'];
        $allocs = $deptAllocs[$ev['id']] ?? [];
        $startTs = strtotime($ev['event_date']);
      ?>
      <div class="ev-budget-card">
        <div class="ebc-header">
          <div class="ebc-name">
            <?= htmlspecialchars($ev['event_name']) ?>
            <span class="ebc-date"> &middot; <?= date('M j, Y', $startTs) ?><?= $ev['end_date'] && $ev['end_date'] !== $ev['event_date'] ? ' — ' . date('M j', strtotime($ev['end_date'])) : '' ?></span>
          </div>
          <div class="ebc-total">$<?= number_format($total, 2) ?></div>
        </div>

        <?php if (!empty($allocs)): ?>
        <?php foreach ($allocs as $alloc):
          $pct = (float)$alloc['percentage'];
          $amount = $total * $pct / 100;
          $teams = isset($teamAllocs[$alloc['id']]) ? $teamAllocs[$alloc['id']] : [];
        ?>
        <div class="ebc-alloc">
          <div class="eba-dept"><?= htmlspecialchars($alloc['department']) ?></div>
          <div class="eba-pct"><?= number_format($pct, 1) ?>%</div>
          <div class="eba-bar-wrap">
            <div class="eba-bar"><div class="eba-fill" style="width:<?= min(100, $pct) ?>%"></div></div>
          </div>
          <div class="eba-amount"><strong>$<?= number_format($amount, 2) ?></strong></div>
        </div>

        <?php if (!empty($teams)): ?>
        <div class="ebc-teams">
          <div class="ebc-t-title">Team Breakdown</div>
          <?php foreach ($teams as $t):
            $teamPct = (float)$t['percentage'];
            $teamAmt = $total * $teamPct / 100;
          ?>
          <div class="ebc-t-row">
            <div class="ebc-t-name"><?= htmlspecialchars($t['team_name']) ?></div>
            <div class="ebc-t-pct"><?= number_format($teamPct, 1) ?>%</div>
            <div class="ebc-t-bar-wrap">
              <div class="ebc-t-bar"><div class="ebc-t-fill" style="width:<?= min(100, $teamPct) ?>%"></div></div>
            </div>
            <div class="ebc-t-amt">$<?= number_format($teamAmt, 2) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php endforeach; ?>
        <div class="ebc-alloc-total">
          <div class="eba-dept-label">Total</div>
          <div class="eba-pct"><?= number_format(array_sum(array_map(fn($a) => (float)$a['percentage'], $allocs)), 1) ?>%</div>
          <div class="eba-bar-wrap"></div>
          <div class="eba-amount">$<?= number_format(array_sum(array_map(fn($a) => $total * (float)$a['percentage'] / 100, $allocs)), 2) ?></div>
        </div>
        <?php else: ?>
        <div class="ebc-not-alloc">No budget allocations found for this event.</div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
  function toggleDept(e) {
    e.preventDefault();
    var toggle = e.currentTarget;
    toggle.classList.toggle('active');
    var sub = toggle.nextElementSibling;
    if (sub) sub.style.display = sub.style.display === 'block' ? 'none' : 'block';
  }
</script>
