<?php
$currentDept = $_GET['dept'] ?? (!empty($userDepts) ? $userDepts[0] : '');
if (empty($userDepts)) {
  $adminBase = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
  header('Location: ' . $adminBase . '/index.php');
  exit;
}

// ── POST: Save shift assignments ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_shifts'])) {
  $booking_id = (int)$_POST['shift_booking_id'];
  $service = $_POST['shift_service'];
  $assignments = $_POST['shift_group'] ?? [];
  $del = $pdo->prepare("DELETE FROM service_shifts WHERE booking_id = ? AND service = ?");
  $del->execute([$booking_id, $service]);
  $ins = $pdo->prepare("INSERT IGNORE INTO service_shifts (booking_id, service, event_date, group_name) VALUES (?, ?, ?, ?)");
  foreach ($assignments as $date => $group) {
    if (trim($group) !== '') {
      $ins->execute([$booking_id, $service, $date, trim($group)]);
    }
  }
  $staffBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
  header("Location: " . $staffBase . "/index.php/dashboard");
  exit;
}

// ── Fetch events where this staff has service selections ──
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
    SELECT id, event_name, event_date, end_date, services, venue_name, status
    FROM bookings
    WHERE id IN ($ph)
    ORDER BY event_date ASC
  ");
  $bkStmt->execute($bookingIds);
  $events = $bkStmt->fetchAll(PDO::FETCH_ASSOC);
}

// ── Load selection flags for each event (hasUserService) ──
$selectionsMap = [];
foreach ($userServicesPerEvent as $bid => $services) {
  $selectionsMap[$bid] = $services;
}

// ── Team groups for all managed departments ──
$teamGroups = [];
if (!empty($userDepts)) {
  $ph = implode(',', array_fill(0, count($userDepts), '?'));
  $tmStmt = $pdo->prepare("SELECT department, group_name, GROUP_CONCAT(name ORDER BY name ASC SEPARATOR '||') AS members FROM team_members WHERE department IN ($ph) AND group_name != '' GROUP BY department, group_name ORDER BY department, group_name");
  $tmStmt->execute($userDepts);
  foreach ($tmStmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
    $dept = $g['department'];
    if (!isset($teamGroups[$dept])) $teamGroups[$dept] = [];
    $teamGroups[$dept][] = ['group_name' => $g['group_name'], 'members' => explode('||', $g['members'])];
  }
}
// Flat list for shift popup
$allTeamGroups = [];
foreach ($teamGroups as $dept => $groups) {
  foreach ($groups as $g) {
    $allTeamGroups[] = $g;
  }
}

// ── Existing shifts for these events (all services) ──
$shiftsMap = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $shStmt = $pdo->prepare("SELECT booking_id, service, event_date, group_name FROM service_shifts WHERE booking_id IN ($ph)");
  $shStmt->execute($bookingIds);
  foreach ($shStmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $shiftsMap[$s['booking_id']][$s['service']][$s['event_date']] = $s['group_name'];
  }
}
// ── Build shift details for inline display ──
$shiftDetails = [];
foreach ($events as $ev) {
  $bid = $ev['id'];
  $svcs = $userServicesPerEvent[$bid] ?? [];
  foreach ($svcs as $svc) {
    if (isset($shiftsMap[$bid][$svc])) {
      $dates = $shiftsMap[$bid][$svc];
      $rows = [];
      foreach ($dates as $date => $group) {
        $members = '';
        foreach (($teamGroups[$svc] ?? []) as $g) {
          if ($g['group_name'] === $group) {
            $members = implode(', ', $g['members']);
            break;
          }
        }
        $rows[] = ['date' => $date, 'group' => $group, 'members' => $members, 'service' => $svc];
      }
      if (!isset($shiftDetails[$bid])) $shiftDetails[$bid] = [];
      $shiftDetails[$bid] = array_merge($shiftDetails[$bid], $rows);
    }
  }
}
// ── Dashboard stats (all departments) ──
$teamMemberCount = 0;
if (!empty($userDepts)) {
  $ph = implode(',', array_fill(0, count($userDepts), '?'));
  $tmCountStmt = $pdo->prepare("SELECT COUNT(*) FROM team_members WHERE department IN ($ph)");
  $tmCountStmt->execute($userDepts);
  $teamMemberCount = (int)$tmCountStmt->fetchColumn();
}

$eventsThisMonth = 0;
$eventsNext7 = 0;
$eventsWithShifts = 0;
$todayDt = new DateTime();
$weekEnd = (new DateTime())->modify('+7 days');
$monthEnd = (new DateTime())->modify('last day of this month');
foreach ($events as $ev) {
  $ed = new DateTime($ev['event_date']);
  if ($ed <= $monthEnd) $eventsThisMonth++;
  if ($ed >= $todayDt && $ed <= $weekEnd) $eventsNext7++;
  $svcs = $userServicesPerEvent[$ev['id']] ?? [];
  foreach ($svcs as $svc) {
    if (isset($shiftsMap[$ev['id']][$svc])) {
      $eventsWithShifts++;
      break;
    }
  }
}

// ── Business Analysis ──
$period = $_GET['period'] ?? '30d';
$periodStart = new DateTime();
switch ($period) {
  case '7d':
    $periodStart->modify('-7 days');
    break;
  case '30d':
    $periodStart->modify('-30 days');
    break;
  case '90d':
    $periodStart->modify('-90 days');
    break;
  case 'year':
    $periodStart->modify('-1 year');
    break;
  case 'all':
    $periodStart = new DateTime('2000-01-01');
    break;
  default:
    $periodStart->modify('-30 days');
}
$periodStartStr = $periodStart->format('Y-m-d');

// ── Performance Analysis ──
// Events in period where this user has service selections (only their assigned services)
$perfSelStmt = $pdo->prepare("
  SELECT DISTINCT sss.booking_id, sss.service
  FROM staff_service_selections sss
  JOIN bookings b ON sss.booking_id = b.id
  WHERE sss.staff_id = ?
    AND b.event_date >= ?
    AND b.status IN ('paid','confirmed')
    AND b.event_name != ''
  ORDER BY b.event_date ASC
");
$perfSelStmt->execute([$user['id'], $periodStartStr]);
$perfSelections = $perfSelStmt->fetchAll(PDO::FETCH_ASSOC);

$perfServicesPerEvent = [];
$perfEventIds = [];
foreach ($perfSelections as $s) {
  $bid = $s['booking_id'];
  $perfServicesPerEvent[$bid][] = $s['service'];
  if (!in_array($bid, $perfEventIds)) $perfEventIds[] = $bid;
}

$perfEvents = [];
if (!empty($perfEventIds)) {
  $ph = implode(',', array_fill(0, count($perfEventIds), '?'));
  $perfEvStmt = $pdo->prepare("
    SELECT id, event_name, event_date, total_amount
    FROM bookings
    WHERE id IN ($ph)
    ORDER BY event_date ASC
  ");
  $perfEvStmt->execute($perfEventIds);
  $perfEvents = $perfEvStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Budget allocations for those events, only for the user's selected services
$allDeptAverages = [];
$deptTrends = [];
if (!empty($perfEventIds)) {
  $ph = implode(',', array_fill(0, count($perfEventIds), '?'));
  $paStmt = $pdo->prepare("SELECT * FROM budget_allocations WHERE booking_id IN ($ph) ORDER BY booking_id, department");
  $paStmt->execute($perfEventIds);
  foreach ($paStmt->fetchAll(PDO::FETCH_ASSOC) as $pa) {
    $bid = $pa['booking_id'];
    $dept = $pa['department'];
    // Only include if user selected this service for this event
    if (!in_array($dept, $perfServicesPerEvent[$bid] ?? [])) continue;
    $pct = (float)$pa['percentage'];
    if (!isset($allDeptAverages[$dept])) {
      $allDeptAverages[$dept] = ['sum' => 0, 'count' => 0];
    }
    $allDeptAverages[$dept]['sum'] += $pct;
    $allDeptAverages[$dept]['count']++;
  }
}

// Allocations for trend lines (only user-selected services per event)
if (!empty($perfEventIds)) {
  $ph = implode(',', array_fill(0, count($perfEventIds), '?'));
  $trendStmt = $pdo->prepare("SELECT ba.*, b.event_name, b.event_date, b.total_amount FROM budget_allocations ba JOIN bookings b ON ba.booking_id = b.id WHERE ba.booking_id IN ($ph) ORDER BY b.event_date ASC");
  $trendStmt->execute($perfEventIds);
  foreach ($trendStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $dept = $row['department'];
    $bid = $row['booking_id'];
    if (!in_array($dept, $perfServicesPerEvent[$bid] ?? [])) continue;
    $pct = (float)$row['percentage'];
    $total = (float)$row['total_amount'];
    if (!isset($deptTrends[$dept])) $deptTrends[$dept] = [];
    $deptTrends[$dept][] = [
      'event_name' => $row['event_name'],
      'event_date' => $row['event_date'],
      'pct' => round($pct, 1),
      'amount' => round($total * $pct / 100, 2)
    ];
  }
}

// Fill in all user-managed departments, unassigned ones at 0%
$deptRankings = [];
foreach ($userDepts as $dept) {
  if (isset($allDeptAverages[$dept])) {
    $d = $allDeptAverages[$dept];
    $deptRankings[$dept] = $d['count'] > 0 ? $d['sum'] / $d['count'] : 0;
  } else {
    $deptRankings[$dept] = 0;
  }
}
arsort($deptRankings);
$maxAvgPct = max(array_merge(array_values($deptRankings), [1]));

// Overall stats
$totalEventsPerf = count($perfEvents);
$totalAllocSum = array_sum(array_map(fn($d) => $d['sum'], $allDeptAverages));
$totalAllocCount = array_sum(array_map(fn($d) => $d['count'], $allDeptAverages));
$overallAvg = $totalAllocCount > 0 ? $totalAllocSum / $totalAllocCount : 0;
$bestDept = count($deptRankings) > 0 ? array_key_first($deptRankings) : '—';
$bestDeptPct = count($deptRankings) > 0 ? reset($deptRankings) : 0;

// ── Line chart multi-department colors ──
$lineColors = ['#6D4AFF', '#1FA366', '#F1495B', '#D4A843', '#4C6FEF', '#E88D3B'];

$periodLabels = [
  '7d' => 'Last 7 Days',
  '30d' => 'Last 30 Days',
  '90d' => 'Last 90 Days',
  'year' => 'This Year',
  'all' => 'All Time'
];
$periodLabel = $periodLabels[$period] ?? 'Last 30 Days';

$initials = strtoupper(substr($user['name'], 0, 1));
?>
<style>
  .sidebar .logout {
    margin-top: 16px;
  }

  .tg-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }

  .tg-card {
    flex: 0 0 auto;
    min-width: 180px;
    background: #fff;
    border: 1px solid #eee;
    border-radius: 12px;
    padding: 16px;
    transition: box-shadow 0.2s, border-color 0.2s;
  }

  .tg-card:hover {
    border-color: #d0c8f0;
    box-shadow: 0 2px 8px rgba(109, 74, 255, 0.06);
  }

  .tg-card .tg-dept {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6D4AFF;
    margin-bottom: 6px;
  }

  .tg-card .tg-name {
    font-size: 14px;
    font-weight: 600;
    color: #1B1730;
    margin-bottom: 4px;
  }

  .tg-card .tg-members {
    font-size: 11px;
    color: #999;
    line-height: 1.5;
  }
</style>

<div class="header-row">
  <div class="header-left">
    <div class="page-title">
      <span class="icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="7" height="7" />
          <rect x="14" y="3" width="7" height="7" />
          <rect x="14" y="14" width="7" height="7" />
          <rect x="3" y="14" width="7" height="7" />
        </svg></span>
      Dashboard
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
  <!-- ── Stats Row ── -->
  <div class="dash-stats">
    <div class="ds-card">
      <div class="ds-icon" style="background:#f0ebff;color:#6D4AFF">📅</div>
      <div class="ds-value"><?= count($events) ?></div>
      <div class="ds-label">Total Upcoming Events</div>
      <div class="ds-sub">Requiring <?= htmlspecialchars($currentDept) ?></div>
    </div>
    <div class="ds-card">
      <div class="ds-icon" style="background:#eaf6ff;color:#4C6FEF">👥</div>
      <div class="ds-value"><?= $teamMemberCount ?></div>
      <div class="ds-label">Team Members</div>
      <div class="ds-sub">In your department</div>
    </div>
    <div class="ds-card">
      <div class="ds-icon" style="background:#e8f7ef;color:#1FA366">✅</div>
      <div class="ds-value"><?= $eventsWithShifts ?>/<?= count($events) ?></div>
      <div class="ds-label">Shifts Assigned</div>
      <div class="ds-sub">Events with team assigned</div>
    </div>
    <div class="ds-card">
      <div class="ds-icon" style="background:#fef3e7;color:#F0A93E">⏰</div>
      <div class="ds-value"><?= $eventsNext7 ?></div>
      <div class="ds-label">Next 7 Days</div>
      <div class="ds-sub"><?= $eventsThisMonth ?> events this month</div>
    </div>
  </div>

  <!-- ── Quick Summary ── -->
  <div class="dash-row">
    <span class="dr-item"><span class="dr-dot" style="background:#6D4AFF"></span> <?= $eventsWithShifts ?> events covered</span>
    <span class="dr-item"><span class="dr-dot" style="background:#F0A93E"></span> <?= count($events) - $eventsWithShifts ?> need organizing</span>
    <span class="dr-item"><span class="dr-dot" style="background:#1FA366"></span> <?= $teamMemberCount ?> team members available</span>
  </div>

  <h2>
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <polyline points="9 11 12 14 22 4" />
      <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
    </svg>
    My Upcoming Jobs
  </h2>

  <?php if (empty($events)): ?>
    <div class="ec-empty">No upcoming events assigned to you.</div>
  <?php else: ?>
    <div class="event-list">
      <?php foreach ($events as $ev):
        $start = $ev['event_date'];
        $end = $ev['end_date'] ?: $start;
        $startTs = strtotime($start);
        $monthLabel = date('M', $startTs);
        $dayLabel = date('j', $startTs);
        $dateRange = $start === $end ? date('M j', $startTs) : date('M j', $startTs) . ' — ' . date('M j', strtotime($end));
        $evtServices = $userServicesPerEvent[$ev['id']] ?? [];
      ?>
        <?php $shiftRows = $shiftDetails[$ev['id']] ?? []; ?>
        <div class="event-card" onclick="toggleDetails(this)">
          <div class="ec-top">
            <span class="ec-toggle">▶</span>
            <div class="ec-date">
              <div class="ec-month"><?= $monthLabel ?></div>
              <div class="ec-day"><?= $dayLabel ?></div>
              <?php if ($ev['end_date'] && $ev['end_date'] !== $ev['event_date']): ?>
                <div class="ec-range"><?= date('j', strtotime($ev['end_date'])) ?> ends</div>
              <?php endif; ?>
            </div>
            <div class="ec-info">
              <div class="ec-name"><?= htmlspecialchars($ev['event_name']) ?></div>
              <div class="ec-meta">
                <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" />
                    <line x1="16" y1="2" x2="16" y2="6" />
                    <line x1="8" y1="2" x2="8" y2="6" />
                  </svg> <?= $dateRange ?></span>
                <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                    <circle cx="12" cy="10" r="3" />
                  </svg> <?= htmlspecialchars($ev['venue_name'] ?: '—') ?></span>
                <span style="color:<?= $ev['status'] === 'confirmed' ? '#6D4AFF' : '#f5a623' ?>;font-weight:600"><svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor">
                    <circle cx="12" cy="12" r="10" />
                  </svg> <?= ucfirst($ev['status']) ?></span>
              </div>
              <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:6px">
                <?php foreach ($evtServices as $svc): ?>
                  <span style="font-size:10px;font-weight:600;padding:2px 10px;border-radius:12px;background:#f0ebff;color:#6D4AFF"><?= htmlspecialchars($svc) ?></span>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="ec-action" onclick="event.stopPropagation()">
              <?php foreach ($evtServices as $svc):
                $hasShift = isset($shiftsMap[$ev['id']][$svc]);
              ?>
                <button class="org-btn" onclick="openShiftGrid(<?= $ev['id'] ?>, '<?= htmlspecialchars($svc, ENT_QUOTES) ?>');event.stopPropagation()">
                  <?= $hasShift ? 'Edit Shifts' : 'Organize Team' ?>
                  <span style="font-size:9px;opacity:0.8;display:block"><?= htmlspecialchars($svc) ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if (!empty($shiftRows)): ?>
            <div class="ec-details">
              <table>
                <tr>
                  <th>Date</th>
                  <th>Service</th>
                  <th>Group</th>
                  <th>Members</th>
                </tr>
                <?php foreach ($shiftRows as $sr):
                  $pd = strtotime($sr['date']);
                  $label = date('M j, D', $pd);
                ?>
                  <tr>
                    <td><?= $label ?></td>
                    <td class="ec-group"><?= htmlspecialchars($sr['service']) ?></td>
                    <td class="ec-group"><?= htmlspecialchars($sr['group']) ?></td>
                    <td class="ec-members"><?= htmlspecialchars($sr['members']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </table>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- ── Team Groups Summary ── -->
  <?php if (!empty($teamGroups)): ?>
    <div style="margin-top:24px;padding-top:20px;border-top:1px solid #eee; width:100%; padding:10px; ">
      <h2>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
          <circle cx="9" cy="7" r="4" />
          <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
          <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </svg>
        My Teams
      </h2>
      <div class="my_team_alignment" style=" display: flex; flex-direction: row; gap: 16px; padding: 10px;  ">
        <?php foreach ($teamGroups as $dept => $groups): ?>
          <div style="margin-bottom:16px; background: lightgray; padding: 20px; border-radius: 10px; ">
            <div class="tg-dept"><?= htmlspecialchars($dept) ?></div>
            <div class="tg-grid">
              <?php foreach ($groups as $g): ?>
                <div class="tg-card">
                  <div class="tg-name"><?= htmlspecialchars($g['group_name']) ?></div>
                  <div class="tg-members"><?= htmlspecialchars(implode(', ', $g['members'])) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- ── Performance Analysis ── -->
  <div style="margin-top:20px;padding-top:18px;border-top:1px solid #eee">
    <button class="ba-toggle" onclick="toggleBizAnalysis()">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="9 11 12 14 22 4" />
        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
      </svg>
      Performance Analysis
      <span class="ba-arrow" id="baArrow">▼</span>
    </button>
    <div class="ba-body" id="baBody">
      <div class="ba-periods">
        <a href="index.php/dashboard?dept=<?= urlencode($currentDept) ?>&period=7d" class="ba-period <?= $period === '7d' ? 'active' : '' ?>">7 Days</a>
        <a href="index.php/dashboard?dept=<?= urlencode($currentDept) ?>&period=30d" class="ba-period <?= $period === '30d' ? 'active' : '' ?>">30 Days</a>
        <a href="index.php/dashboard?dept=<?= urlencode($currentDept) ?>&period=90d" class="ba-period <?= $period === '90d' ? 'active' : '' ?>">90 Days</a>
        <a href="index.php/dashboard?dept=<?= urlencode($currentDept) ?>&period=year" class="ba-period <?= $period === 'year' ? 'active' : '' ?>">This Year</a>
        <a href="index.php/dashboard?dept=<?= urlencode($currentDept) ?>&period=all" class="ba-period <?= $period === 'all' ? 'active' : '' ?>">All Time</a>
        <span style="font-size:11px;color:#bbb;margin-left:auto;align-self:center"><?= $periodLabel ?></span>
      </div>

      <!-- ── Performance Summary Cards ── -->
      <div class="ba-stats">
        <div class="ba-stat">
          <div class="ba-s-label">Overall Avg Allocation</div>
          <div class="ba-s-value"><?= number_format($overallAvg, 1) ?>%</div>
          <div class="ba-s-sub">Across <?= $totalAllocCount ?> allocations</div>
        </div>
        <div class="ba-stat">
          <div class="ba-s-label">Best Department</div>
          <div class="ba-s-value"><?= htmlspecialchars($bestDept) ?></div>
          <div class="ba-s-sub"><?= number_format($bestDeptPct, 1) ?>% avg</div>
        </div>
        <div class="ba-stat">
          <div class="ba-s-label">Departments Managed</div>
          <div class="ba-s-value"><?= count($userDepts) ?></div>
          <div class="ba-s-sub">All with data shown below</div>
        </div>
        <div class="ba-stat">
          <div class="ba-s-label">Events in Period</div>
          <div class="ba-s-value"><?= $totalEventsPerf ?></div>
          <div class="ba-s-sub">With your department services</div>
        </div>
      </div>

      <!-- ── Chart: Department Ranking (Bar) ── -->
      <h2 style="font-size:14px;margin-bottom:12px">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
          <circle cx="9" cy="7" r="4" />
          <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
          <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </svg>
        Department Performance Ranking
        <span style="font-size:10px;color:#bbb;font-weight:400">Average % per event</span>
      </h2>
      <div style="background:#fff;border:1px solid #eee;border-radius:12px;padding:16px;margin-bottom:20px">
        <canvas id="rankingChart" height="220" style="width:100%"></canvas>
      </div>

      <!-- ── Chart: Business Trend (Line) ── -->
      <h2 style="font-size:14px;margin-bottom:12px;margin-top:20px">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="23 6 13.5 15.5 8.5 10.5 1 18" />
          <polyline points="17 6 23 6 23 12" />
        </svg>
        Business Trend Over Events
        <span style="font-size:10px;color:#bbb;font-weight:400">Per department share over time</span>
      </h2>
      <div style="background:#fff;border:1px solid #eee;border-radius:12px;padding:16px;margin-bottom:20px">
        <canvas id="trendChart" height="260" style="width:100%"></canvas>
      </div>

    </div>
  </div>
</div>

<div class="shift-overlay" id="shiftOverlay"></div>
<div class="shift-popup" id="shiftPopup">
  <form method="POST" action="index.php/dashboard" id="shiftForm">
    <input type="hidden" name="save_shifts" value="1">
    <input type="hidden" name="shift_booking_id" id="shiftBookingId" value="">
    <input type="hidden" name="shift_service" id="shiftService" value="">
    <div class="shift-header">
      <div>
        <h3 id="shiftTitle"></h3>
        <div class="shift-subtitle" id="shiftSubtitle"></div>
      </div>
      <button type="button" class="shift-close" onclick="closeShiftGrid()">×</button>
    </div>
    <div class="shift-body" id="shiftBody"></div>
    <div class="shift-footer">
      <button type="submit" class="btn-save">Save Shifts</button>
      <button type="button" class="btn-cancel" onclick="closeShiftGrid()">Cancel</button>
    </div>
  </form>
</div>

<script>
  var events = <?= json_encode($events) ?>;
  var teamGroups = <?= json_encode($allTeamGroups) ?>;
  var shiftsMap = <?= json_encode($shiftsMap) ?>;

  var shiftPopup = document.getElementById('shiftPopup');
  var shiftOverlay = document.getElementById('shiftOverlay');

  function parseDate(s) {
    var p = s.split('-');
    return new Date(+p[0], +p[1] - 1, +p[2]);
  }

  function fmtDate(d) {
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

  function openShiftGrid(bookingId, service) {
    var ev = events.find(function(e) {
      return e.id === bookingId;
    });
    if (!ev) return;
    var start = ev.event_date;
    var end = ev.end_date || start;
    var dates = [];
    var d = parseDate(start);
    var endD = parseDate(end);
    while (d <= endD) {
      dates.push(fmtDate(d));
      d.setDate(d.getDate() + 1);
    }

    document.getElementById('shiftBookingId').value = bookingId;
    document.getElementById('shiftService').value = service;
    document.getElementById('shiftTitle').textContent = service + ' — ' + ev.event_name;
    document.getElementById('shiftSubtitle').innerHTML =
      '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/></svg> ' +
      start + (end !== start ? ' — ' + end : '');

    var existing = (shiftsMap[bookingId] && shiftsMap[bookingId][service]) || {};

    var html = '<table class="shift-grid">' +
      '<tr><th>Date</th><th>Assigned Group</th><th>Members</th></tr>';
    dates.forEach(function(dateStr) {
      var pd = parseDate(dateStr);
      var dayName = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][pd.getDay()];
      var monthName = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][pd.getMonth()];
      var label = monthName + ' ' + pd.getDate() + ', ' + dayName;
      var saved = existing[dateStr] || '';
      html += '<tr>' +
        '<td class="sg-date">' + label + '</td>' +
        '<td><select name="shift_group[' + dateStr + ']">' +
        '<option value="">—</option>';
      teamGroups.forEach(function(g) {
        var sel = g.group_name === saved ? ' selected' : '';
        html += '<option value="' + g.group_name.replace(/"/g, '&quot;') + '"' + sel + '>' + g.group_name + '</option>';
      });
      html += '</select></td>' +
        '<td class="sg-members" id="sgMembers_' + dateStr.replace(/-/g, '_') + '">' + getMemberNames(saved) + '</td>' +
        '</tr>';
    });
    html += '</table>';
    document.getElementById('shiftBody').innerHTML = html;

    dates.forEach(function(dateStr) {
      var sel = document.querySelector('select[name="shift_group[' + dateStr + ']"]');
      if (sel) {
        sel.addEventListener('change', function() {
          var mid = 'sgMembers_' + dateStr.replace(/-/g, '_');
          document.getElementById(mid).innerHTML = getMemberNames(this.value);
        });
      }
    });

    shiftPopup.classList.add('active');
    shiftOverlay.classList.add('active');
  }

  function getMemberNames(groupName) {
    if (!groupName) return '';
    var found = teamGroups.find(function(g) {
      return g.group_name === groupName;
    });
    return found ? '<strong>' + found.members.join(', ') + '</strong>' : '';
  }

  function closeShiftGrid() {
    shiftPopup.classList.remove('active');
    shiftOverlay.classList.remove('active');
  }
  shiftOverlay.addEventListener('click', closeShiftGrid);
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && shiftPopup.classList.contains('active')) closeShiftGrid();
  });

  function toggleDept(e) {
    e.preventDefault();
    var toggle = e.currentTarget;
    toggle.classList.toggle('active');
    var sub = toggle.nextElementSibling;
    if (sub) sub.style.display = sub.style.display === 'block' ? 'none' : 'block';
  }

  // ── Chart Data ──
  var deptRankData = <?= json_encode($deptRankings) ?>;
  var trendData = <?= json_encode($deptTrends) ?>;
  var lineColors = <?= json_encode($lineColors) ?>;

  // ── Chart Colors ──
  var COLORS = {
    purple: '#6D4AFF',
    lightPurple: '#8E6CFF',
    softBg: '#f5f3ff',
    grid: '#eee',
    text: '#999',
    dark: '#1B1730',
    green: '#1FA366',
    red: '#F1495B'
  };

  function drawBarChart() {
    var canvas = document.getElementById('rankingChart');
    if (!canvas) return;
    var rect = canvas.parentElement.getBoundingClientRect();
    var W = rect.width - 32;
    var dpr = window.devicePixelRatio || 1;
    canvas.width = W * dpr;
    canvas.height = 220 * dpr;
    canvas.style.width = W + 'px';
    canvas.style.height = '220px';
    var ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);

    var H = 220,
      padL = 100,
      padR = 16,
      padT = 20,
      padB = 40;
    var chartW = W - padL - padR;
    var chartH = H - padT - padB;
    var keys = Object.keys(deptRankData);
    var values = Object.values(deptRankData);
    var maxVal = Math.max.apply(null, values);
    var barCount = keys.length;
    var barW = Math.min(40, chartW / barCount - 10);
    var gap = (chartW - barW * barCount) / (barCount + 1);

    // Grid lines
    ctx.strokeStyle = COLORS.grid;
    ctx.lineWidth = 0.5;
    for (var g = 0; g <= 4; g++) {
      var y = padT + chartH - (chartH * g / 4);
      ctx.beginPath();
      ctx.moveTo(padL, y);
      ctx.lineTo(W - padR, y);
      ctx.stroke();
      ctx.fillStyle = COLORS.text;
      ctx.font = '11px Poppins, sans-serif';
      ctx.textAlign = 'right';
      ctx.fillText(Math.round(maxVal * g / 4) + '%', padL - 8, y + 4);
    }

    // Bars
    for (var i = 0; i < barCount; i++) {
      var x = padL + gap + i * (barW + gap);
      var h = (values[i] / maxVal) * chartH;
      var y = padT + chartH - h;
      ctx.fillStyle = COLORS.lightPurple;
      ctx.globalAlpha = 0.15;
      ctx.beginPath();
      ctx.roundRect(x + 2, y + 2, barW, h, [4, 4, 0, 0]);
      ctx.fill();
      ctx.globalAlpha = 1;

      ctx.fillStyle = COLORS.lightPurple;
      ctx.globalAlpha = 0.6;
      ctx.beginPath();
      ctx.roundRect(x, y, barW, h, [4, 4, 0, 0]);
      ctx.fill();
      ctx.globalAlpha = 1;

      ctx.fillStyle = COLORS.text;
      ctx.font = '10px Poppins, sans-serif';
      ctx.textAlign = 'center';
      var label = keys[i].length > 12 ? keys[i].substring(0, 10) + '..' : keys[i];
      ctx.fillText(label, x + barW / 2, padT + chartH + 16);

      ctx.fillStyle = COLORS.text;
      ctx.font = '11px Poppins, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(values[i].toFixed(1) + '%', x + barW / 2, y - 6);
    }

    ctx.fillStyle = COLORS.dark;
    ctx.font = 'bold 12px Poppins, sans-serif';
    ctx.textAlign = 'left';
    ctx.fillText('Avg % per Event', padL, padT - 4);
  }

  // ── Line Chart (multi-department) ──
  function drawLineChart() {
    var canvas = document.getElementById('trendChart');
    if (!canvas) return;
    var deptsData = trendData;
    var deptNames = Object.keys(deptsData);
    if (!deptNames || deptNames.length === 0) {
      var p = canvas.parentElement;
      p.innerHTML = '<div style="text-align:center;color:#bbb;padding:40px 0;font-size:13px">Not enough event data to show a trend.</div>';
      return;
    }
    var rect = canvas.parentElement.getBoundingClientRect();
    var W = rect.width - 32;
    var dpr = window.devicePixelRatio || 1;
    canvas.width = W * dpr;
    canvas.height = 260 * dpr;
    canvas.style.width = W + 'px';
    canvas.style.height = '260px';
    var ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);

    var H = 260,
      padL = 55,
      padR = 16,
      padT = 30,
      padB = 16;
    var chartW = W - padL - padR;
    var chartH = H - padT - padB;

    var maxPct = 0;
    deptNames.forEach(function(name) {
      (deptsData[name] || []).forEach(function(d) {
        if (d.pct > maxPct) maxPct = d.pct;
      });
    });
    maxPct = Math.ceil(maxPct * 1.15);
    if (maxPct < 10) maxPct = 10;

    function yPct(v) {
      return padT + chartH - (v / maxPct) * chartH;
    }

    ctx.strokeStyle = COLORS.grid;
    ctx.lineWidth = 0.5;
    ctx.font = '10px Poppins, sans-serif';
    for (var g = 0; g <= 4; g++) {
      var v = Math.round(maxPct * g / 4);
      var y = yPct(v);
      ctx.beginPath();
      ctx.moveTo(padL, y);
      ctx.lineTo(W - padR, y);
      ctx.stroke();
      ctx.fillStyle = COLORS.text;
      ctx.textAlign = 'right';
      ctx.fillText(v + '%', padL - 6, y + 4);
    }

    var colorIdx = 0;
    deptNames.forEach(function(name) {
      var data = deptsData[name] || [];
      if (data.length < 1) return;
      var color = lineColors[colorIdx % lineColors.length];
      colorIdx++;
      var count = data.length;

      function xPos(i) {
        return padL + (count > 1 ? i / (count - 1) * chartW : chartW / 2);
      }

      if (count >= 2) {
        ctx.beginPath();
        ctx.strokeStyle = color;
        ctx.lineWidth = 2.5;
        ctx.lineJoin = 'round';
        data.forEach(function(d, i) {
          var x = xPos(i),
            y = yPct(d.pct);
          if (i === 0) ctx.moveTo(x, y);
          else ctx.lineTo(x, y);
        });
        ctx.stroke();
      }

      data.forEach(function(d, i) {
        var x = xPos(i),
          y = yPct(d.pct);
        ctx.beginPath();
        ctx.arc(x, y, 3.5, 0, Math.PI * 2);
        ctx.fillStyle = '#fff';
        ctx.fill();
        ctx.strokeStyle = color;
        ctx.lineWidth = 2;
        ctx.stroke();
        ctx.fillStyle = color;
        ctx.font = 'bold 9px Poppins, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(d.pct + '%', x, y - 9);
      });
    });

    colorIdx = 0;
    var legX = padL + 8,
      legY = padT - 2;
    deptNames.forEach(function(name) {
      var color = lineColors[colorIdx % lineColors.length];
      colorIdx++;
      ctx.fillStyle = color;
      ctx.fillRect(legX, legY + 3, 12, 3);
      ctx.fillStyle = COLORS.text;
      ctx.font = '9px Poppins, sans-serif';
      ctx.textAlign = 'left';
      var label = name.length > 14 ? name.substring(0, 12) + '..' : name;
      ctx.fillText(label, legX + 16, legY + 7);
      legX += ctx.measureText(label).width + 32;
    });
  }

  function drawCharts() {
    drawBarChart();
    drawLineChart();
  }
  window.addEventListener('load', drawCharts);
  window.addEventListener('resize', drawCharts);

  function toggleBizAnalysis() {
    var body = document.getElementById('baBody');
    var arrow = document.getElementById('baArrow');
    body.classList.toggle('open');
    arrow.classList.toggle('open');
    setTimeout(drawCharts, 50);
  }

  function toggleDetails(card) {
    var details = card.querySelector('.ec-details');
    var toggle = card.querySelector('.ec-toggle');
    if (details) {
      details.classList.toggle('open');
      toggle.classList.toggle('open');
    }
  }
</script>