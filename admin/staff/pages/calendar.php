<?php
$currentDept = $userDepts[0] ?? '';

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');
if ($month < 1)  { $month = 12; $year--; }
if ($month > 12) { $month = 1;  $year++; }

// ── POST: Save service selections ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_services'])) {
  $booking_id = (int)$_POST['booking_id'];
  $services = $_POST['services'] ?? [];
  $del = $pdo->prepare("DELETE FROM staff_service_selections WHERE staff_id = ? AND booking_id = ?");
  $del->execute([$user['id'], $booking_id]);
  if (!empty($services)) {
    $ins = $pdo->prepare("INSERT IGNORE INTO staff_service_selections (staff_id, booking_id, service) VALUES (?, ?, ?)");
    foreach ($services as $svc) {
      $ins->execute([$user['id'], $booking_id, trim($svc)]);
    }
  }
  $staffBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
  header("Location: " . $staffBase . "/index.php/calendar?month=$month&year=$year");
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
  header("Location: " . $staffBase . "/index.php/calendar?month=$month&year=$year");
  exit;
}

// ── Fetch bookings for this month ──
$startDate = "$year-$month-01";
$endDate   = date('Y-m-t', strtotime($startDate));

$bk = $pdo->prepare("
  SELECT id, event_name, event_date, end_date, services, venue_name, status
  FROM bookings
  WHERE (event_date BETWEEN ? AND ? OR (end_date IS NOT NULL AND end_date >= ? AND event_date <= ?))
    AND status IN ('paid','confirmed')
    AND event_name != ''
  ORDER BY event_date ASC
");
$bk->execute([$startDate, $endDate, $startDate, $endDate]);
$uniqueBookings = $bk->fetchAll(PDO::FETCH_ASSOC);

// ── Load existing selections ──
$selectionsMap = [];
$bookingIds = array_column($uniqueBookings, 'id');
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $selStmt = $pdo->prepare("SELECT booking_id, service FROM staff_service_selections WHERE staff_id = ? AND booking_id IN ($ph)");
  $selStmt->execute(array_merge([$user['id']], $bookingIds));
  foreach ($selStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $selectionsMap[$r['booking_id']][] = $r['service'];
  }
}

// ── Services taken by OTHER staff ──
$takenServicesMap = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $takenStmt = $pdo->prepare("SELECT booking_id, service FROM staff_service_selections WHERE staff_id != ? AND booking_id IN ($ph)");
  $takenStmt->execute(array_merge([$user['id']], $bookingIds));
  foreach ($takenStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $takenServicesMap[$r['booking_id']][] = $r['service'];
  }
}

// ── Build schedule data for right panel ──
$scheduleItems = [];
foreach ($uniqueBookings as $b) {
  $bid = $b['id'];
  if (!empty($selectionsMap[$bid])) {
    $start = $b['event_date'];
    $end = $b['end_date'] ?: $start;
    $d = new DateTime($start);
    $endD = new DateTime($end);
    while ($d <= $endD) {
      $dateKey = $d->format('Y-m-d');
      if (!isset($scheduleItems[$dateKey])) $scheduleItems[$dateKey] = [];
      $found = false;
      foreach ($scheduleItems[$dateKey] as $item) {
        if ($item['id'] === $bid) { $found = true; break; }
      }
      if (!$found) {
        $scheduleItems[$dateKey][] = [
          'id' => $bid,
          'event_name' => $b['event_name'],
          'event_date' => $b['event_date'],
          'end_date' => $b['end_date'],
          'services' => $selectionsMap[$bid]
        ];
      }
      $d->modify('+1 day');
    }
  }
}
ksort($scheduleItems);

// ── Fetch team groups per department ──
$teamByDept = [];
if (!empty($userDepts)) {
  $ph = implode(',', array_fill(0, count($userDepts), '?'));
  $tmStmt = $pdo->prepare("SELECT department, group_name, GROUP_CONCAT(name ORDER BY name ASC SEPARATOR '||') AS members FROM team_members WHERE department IN ($ph) AND group_name != '' GROUP BY department, group_name ORDER BY department, group_name");
  $tmStmt->execute($userDepts);
  foreach ($tmStmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
    $dept = $g['department'];
    $teamByDept[$dept][] = ['group_name' => $g['group_name'], 'members' => explode('||', $g['members'])];
  }
}

// ── Fetch existing shifts for this month ──
$shiftsMap = [];
if (!empty($bookingIds)) {
  $ph = implode(',', array_fill(0, count($bookingIds), '?'));
  $shStmt = $pdo->prepare("SELECT booking_id, service, event_date, group_name FROM service_shifts WHERE booking_id IN ($ph)");
  $shStmt->execute($bookingIds);
  foreach ($shStmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
    $shiftsMap[$s['booking_id']][$s['service']][$s['event_date']] = $s['group_name'];
  }
}

// ── Group events by date ──
$eventsByDate = [];
foreach ($uniqueBookings as $b) {
  $start = $b['event_date'];
  $end = $b['end_date'] ?: $start;
  $d = new DateTime($start);
  $endD = new DateTime($end);
  while ($d <= $endD) {
    $dateKey = $d->format('Y-m-d');
    if (!isset($eventsByDate[$dateKey])) $eventsByDate[$dateKey] = [];
    $eventsByDate[$dateKey][] = $b;
    $d->modify('+1 day');
  }
}

// Calendar grid vars
$firstDay = date('N', strtotime($startDate));
$daysInMonth = (int)date('t', strtotime($startDate));
$monthName = date('F', strtotime($startDate));

$initials = strtoupper(substr($user['name'], 0, 1));
?>
<style>
  .main { background: #f5f6fa; }
</style>

<div class="header-row">
  <div class="header-left">
    <a href="index.php/dashboard?dept=<?= urlencode($currentDept) ?>" class="back-link">←</a>
    <div class="page-title">
      <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>
      Calendar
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

<div class="cal-nav">
  <a class="nav-btn" href="index.php/calendar?month=<?= $month-1 ?>&year=<?= $year ?>">‹</a>
  <div class="cal-title"><?= $monthName ?> <span><?= $year ?></span></div>
  <a class="nav-btn" href="index.php/calendar?month=<?= $month+1 ?>&year=<?= $year ?>">›</a>
  <a href="index.php/calendar" style="margin-left:auto;background:#6D4AFF;color:#fff;border:none;padding:8px 18px;border-radius:10px;font-size:12px;font-weight:600;text-decoration:none;cursor:pointer">Today</a>
</div>

<?php
// ── Unique event colors ──
$eventColors = ['#4A90D9','#E74C3C','#2ECC71','#F39C12','#9B59B6','#1ABC9C','#E67E22','#3498DB','#E91E63','#00BCD4','#FF6384','#36A2EB','#FFCE56','#4BC0C0','#9966FF'];
$colorMap = [];
foreach ($uniqueBookings as $ev) {
  if (!isset($colorMap[$ev['id']])) {
    $colorMap[$ev['id']] = $eventColors[count($colorMap) % count($eventColors)];
  }
}

$today = date('Y-m-d');
$day = 1;
$startDone = false;
$gridCells = [];
for ($row = 0; $row < 6; $row++) {
  for ($col = 1; $col <= 7; $col++) {
    $cellDay = 0; $isOther = false;
    if (!$startDone) {
      if ($col < $firstDay) { $isOther = true; }
      else { $startDone = true; $cellDay = $day++; }
    } elseif ($day <= $daysInMonth) { $cellDay = $day++; }
    else { $isOther = true; }
    $gridCells[$row][$col] = $isOther ? null : sprintf('%s-%02d-%02d', $year, $month, $cellDay);
  }
  if ($day > $daysInMonth) break;
}

$eventSegments = [];
$seenEvents = [];
foreach ($uniqueBookings as $ev) {
  $eid = $ev['id'];
  if (isset($seenEvents[$eid])) continue;
  $seenEvents[$eid] = true;
  $color = $colorMap[$eid];
  $start = $ev['event_date'];
  $end = $ev['end_date'] ?: $start;
  foreach ($gridCells as $row => $cols) {
    $colStart = null; $colEnd = null;
    foreach ($cols as $col => $ds) {
      if ($ds && $ds >= $start && $ds <= $end) {
        if ($colStart === null) $colStart = $col;
        $colEnd = $col;
      }
    }
    if ($colStart !== null) {
      $eventSegments[$row][] = ['colStart' => $colStart, 'colEnd' => $colEnd, 'event' => $ev, 'color' => $color];
    }
  }
}

$rowLanes = [];
foreach ($eventSegments as $row => $segs) {
  usort($segs, fn($a, $b) => $a['colStart'] <=> $b['colStart'] ?: $b['colEnd'] <=> $a['colEnd']);
  $lanes = [];
  foreach ($segs as $seg) {
    $placed = false;
    for ($li = 0; $li < count($lanes); $li++) {
      $last = end($lanes[$li]);
      if ($last['colEnd'] < $seg['colStart']) {
        $lanes[$li][] = $seg;
        $placed = true; break;
      }
    }
    if (!$placed) {
      $lanes[] = [$seg];
    }
  }
  $rowLanes[$row] = $lanes;
}
?>
<div class="cal-content">
  <div class="cal-grid-wrap">
    <div class="cal-grid">
      <?php for ($c = 0; $c < 7; $c++): ?>
      <div class="cal-hdr"><?= ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'][$c] ?></div>
      <?php endfor; ?>
      <?php foreach ($gridCells as $row => $cols): ?>
        <?php foreach ($cols as $col => $dateStr): ?>
          <?php
          $isOther = $dateStr === null;
          $isToday = $dateStr === $today;
          $hasEvent = $dateStr && isset($eventsByDate[$dateStr]);
          $classes = 'day-cell';
          if ($isOther) $classes .= ' other-month';
          if ($isToday) $classes .= ' today';
          if ($hasEvent) $classes .= ' has-event';
          ?>
          <div class="<?= $classes ?>" style="grid-row:<?= $row+2 ?>;grid-column:<?= $col ?>">
            <?php if ($dateStr): ?>
            <div class="day-num<?= $isOther ? ' other' : '' ?><?= $hasEvent ? ' has-event' : '' ?>" onclick="<?= $hasEvent ? "showDayEvents('$dateStr')" : '' ?>"><?= (int)substr($dateStr, 8, 2) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if (isset($rowLanes[$row])): ?>
          <?php foreach ($rowLanes[$row] as $laneIdx => $lane): ?>
            <?php foreach ($lane as $seg): ?>
              <?php
              $ev = $seg['event'];
              $topOffset = 28 + $laneIdx * 22;
              ?>
              <div class="event-bar" style="grid-row:<?= $row+2 ?>;grid-column:<?= $seg['colStart'] ?> / <?= $seg['colEnd']+1 ?>;background:<?= $seg['color'] ?>;margin-top:<?= $topOffset ?>px;height:20px" onclick="showEvent(<?= htmlspecialchars(json_encode($ev), ENT_QUOTES) ?>)">
                <span class="bar-dot"></span><?= htmlspecialchars($ev['event_name']) ?>
              </div>
            <?php endforeach; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- ── Schedule Panel ── -->
  <div class="schedule-panel">
    <div class="sp-header">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
      My Service Schedule
    </div>
    <div class="sp-body">
      <?php if (empty($scheduleItems)): ?>
        <div class="sp-empty">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#ddd" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          No services assigned yet.<br>Click an event to select which services you'll serve.
        </div>
      <?php else: ?>
        <?php $prevDate = ''; ?>
        <?php foreach ($scheduleItems as $dateKey => $items): ?>
          <?php
          $dispDate = date('M j, D', strtotime($dateKey));
          $isToday = $dateKey === $today;
          ?>
          <div class="sp-date"><?= $dispDate ?><?= $isToday ? ' — Today' : '' ?></div>
          <?php foreach ($items as $item): ?>
            <div class="sp-card">
              <div class="sp-event-name"><?= htmlspecialchars($item['event_name']) ?></div>
              <div class="sp-tags">
                <?php foreach ($item['services'] as $svc): ?>
                  <span class="sp-tag" onclick="openShiftGrid(<?= $item['id'] ?>, '<?= htmlspecialchars($svc, ENT_QUOTES) ?>')"><?= $deptIcons[$svc] ?? '' ?><?= htmlspecialchars($svc) ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="shift-overlay" id="shiftOverlay"></div>
<div class="shift-popup" id="shiftPopup">
  <form method="POST" action="index.php/calendar?month=<?= $month ?>&year=<?= $year ?>" id="shiftForm">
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
<div class="popup-overlay" id="popupOverlay"></div>
<div class="event-popup" id="eventPopup">
  <form method="POST" action="index.php/calendar?month=<?= $month ?>&year=<?= $year ?>" id="serviceForm">
    <input type="hidden" name="save_services" value="1">
    <input type="hidden" name="booking_id" id="formBookingId" value="">
    <h3 id="popupTitle"></h3>
    <div id="popupBody"></div>
    <div class="svc-section" id="svcSection">
      <div class="svc-label">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        Select services you will serve
      </div>
      <div id="svcCheckboxes"></div>
    </div>
    <div class="popup-actions">
      <button type="submit" class="btn-save" id="btnSave">Save</button>
      <button type="button" class="btn-cancel" onclick="closeEvent()">Cancel</button>
    </div>
  </form>
</div>

<script>
  var popup = document.getElementById('eventPopup');
  var overlay = document.getElementById('popupOverlay');
  var allEvents = <?= json_encode($uniqueBookings) ?>;
  var eventsByDate = <?= json_encode($eventsByDate) ?>;
  var userDepts = <?= json_encode($userDepts) ?>;
  var selectionsMap = <?= json_encode($selectionsMap) ?>;
  var takenServicesMap = <?= json_encode($takenServicesMap) ?>;
  var teamByDept = <?= json_encode($teamByDept) ?>;
  var shiftsMap = <?= json_encode($shiftsMap) ?>;
  var deptIcons = <?= json_encode($deptIcons) ?>;

  function showEvent(ev) {
    var svcs = (ev.services || '').split(',').map(function(s) { return s.trim(); }).filter(Boolean);
    var dateRange = ev.event_date + (ev.end_date && ev.end_date !== ev.event_date ? ' — ' + ev.end_date : '');
    document.getElementById('popupTitle').textContent = ev.event_name;
    document.getElementById('popupBody').innerHTML =
      '<div class="row"><span class="lbl">Date</span><span class="val">'+dateRange+'</span></div>' +
      '<div class="row"><span class="lbl">Venue</span><span class="val">'+(ev.venue_name||'—')+'</span></div>' +
      '<div class="row"><span class="lbl">Services</span><span class="val">'+(svcs.join(', ')||'—')+'</span></div>' +
      '<div class="row"><span class="lbl">Status</span><span class="val" style="color:'+(ev.status==='confirmed'?'#6D4AFF':'#f5a623')+'">'+(ev.status.charAt(0).toUpperCase()+ev.status.slice(1))+'</span></div>';

    var available = svcs.filter(function(s) { return userDepts.indexOf(s) !== -1; });
    var selected = selectionsMap[ev.id] || [];
    var taken = takenServicesMap[ev.id] || [];
    var cbHtml = '';
    available.forEach(function(svc) {
      var checked = selected.indexOf(svc) !== -1;
      var isTaken = taken.indexOf(svc) !== -1;
      var classes = 'svc-option' + (checked ? ' checked' : '') + (isTaken ? ' taken' : '');
      var disabledAttr = isTaken ? ' disabled' : '';
      var checkedAttr = checked ? ' checked' : '';
      var label = isTaken ? ' (already assigned)' : '';
      cbHtml += '<label class="' + classes + '">' +
        '<input type="checkbox" name="services[]" value="' + svc.replace(/"/g,'&quot;') + '" onchange="this.parentElement.classList.toggle(\'checked\',this.checked)" ' + checkedAttr + disabledAttr + '>' +
        '<span class="svc-icon">' + (deptIcons[svc] || '') + '</span>' +
        '<span class="svc-name">' + svc + '<span class="taken-label">' + label + '</span></span>' +
        '</label>';
    });
    if (available.length === 0) {
      cbHtml = '<div style="font-size:12px;color:#999;padding:6px 0">No services from your departments are included in this event.</div>';
    }
    document.getElementById('svcCheckboxes').innerHTML = cbHtml;
    document.getElementById('formBookingId').value = ev.id;
    var selectableCount = available.filter(function(s) { return taken.indexOf(s) === -1; }).length;
    document.getElementById('btnSave').disabled = selectableCount === 0;

    popup.classList.add('active');
    overlay.classList.add('active');
  }

  function showDayEvents(dateStr) {
    var dayEv = eventsByDate[dateStr] || [];
    if (dayEv.length === 0) return;
    var seen = {};
    dayEv = dayEv.filter(function(e) { if (seen[e.id]) return false; seen[e.id] = true; return true; });
    document.getElementById('popupTitle').textContent = 'Events on ' + dateStr;
    var html = '';
    dayEv.forEach(function(ev, i) {
      var svcs = (ev.services || '').split(',').filter(Boolean).map(function(s) { return s.trim(); }).join(', ');
      var dateRange = ev.event_date + (ev.end_date && ev.end_date !== ev.event_date ? ' — ' + ev.end_date : '');
      var statusColor = ev.status === 'confirmed' ? '#6D4AFF' : '#f5a623';
      html += '<div style="background:#f8f7ff;border-radius:10px;padding:12px 14px;margin-bottom:8px">' +
        '<div style="font-weight:600;font-size:13px;color:#1B1730;margin-bottom:4px">' + (i+1) + '. ' + ev.event_name + '</div>' +
        '<div style="font-size:11px;color:#888;display:flex;flex-wrap:wrap;gap:8px">' +
        '<span style="display:flex;align-items:center;gap:3px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/></svg> ' + dateRange + '</span>' +
        '<span style="display:flex;align-items:center;gap:3px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> ' + (ev.venue_name||'—') + '</span>' +
        '<span style="display:flex;align-items:center;gap:3px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg> ' + (svcs||'—') + '</span>' +
        '<span style="color:'+statusColor+';font-weight:600;display:flex;align-items:center;gap:2px"><svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg> ' + (ev.status.charAt(0).toUpperCase()+ev.status.slice(1)) + '</span>' +
        '</div></div>';
    });
    document.getElementById('svcSection').style.display = 'none';
    document.getElementById('popupBody').innerHTML = html;
    document.getElementById('btnSave').style.display = 'none';
    document.querySelector('.btn-cancel').textContent = 'Close';
    popup.classList.add('active');
    overlay.classList.add('active');
  }

  function closeEvent() {
    popup.classList.remove('active');
    overlay.classList.remove('active');
    var f = document.getElementById('serviceForm');
    if (f) f.reset();
    document.getElementById('svcSection').style.display = '';
    document.getElementById('btnSave').style.display = '';
    document.querySelector('.btn-cancel').textContent = 'Cancel';
  }

  overlay.addEventListener('click', closeEvent);
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      if (shiftPopup.classList.contains('active')) closeShiftGrid();
      else closeEvent();
    }
  });

  /* ── Shift Grid ── */
  var shiftPopup = document.getElementById('shiftPopup');
  var shiftOverlay = document.getElementById('shiftOverlay');

  function openShiftGrid(bookingId, service) {
    var ev = allEvents.find(function(e) { return e.id === bookingId; });
    if (!ev) return;
    var dept = service;
    var groups = teamByDept[dept] || [];
    var start = ev.event_date;
    var end = ev.end_date || start;
    var dates = [];
    function parseDate(s) { var p = s.split('-'); return new Date(+p[0], +p[1]-1, +p[2]); }
    function fmtDate(d) { return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0'); }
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
      var dayName = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][pd.getDay()];
      var monthName = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][pd.getMonth()];
      var label = monthName + ' ' + pd.getDate() + ', ' + dayName;
      var saved = existing[dateStr] || '';
      html += '<tr>' +
        '<td class="sg-date">' + label + '</td>' +
        '<td><select name="shift_group[' + dateStr + ']">' +
        '<option value="">—</option>';
      groups.forEach(function(g) {
        var sel = g.group_name === saved ? ' selected' : '';
        html += '<option value="' + g.group_name.replace(/"/g,'&quot;') + '"' + sel + '>' + g.group_name + '</option>';
      });
      html += '</select></td>' +
        '<td class="sg-members" id="sgMembers_' + dateStr.replace(/-/g,'_') + '">' + getMemberNames(groups, saved) + '</td>' +
        '</tr>';
    });
    html += '</table>';
    document.getElementById('shiftBody').innerHTML = html;

    dates.forEach(function(dateStr) {
      var sel = document.querySelector('select[name="shift_group[' + dateStr + ']"]');
      if (sel) {
        sel.addEventListener('change', function() {
          var mid = 'sgMembers_' + dateStr.replace(/-/g,'_');
          document.getElementById(mid).innerHTML = getMemberNames(groups, this.value);
        });
      }
    });

    shiftPopup.classList.add('active');
    shiftOverlay.classList.add('active');
  }

  function getMemberNames(groups, groupName) {
    if (!groupName) return '';
    var found = groups.find(function(g) { return g.group_name === groupName; });
    return found ? '<strong>' + found.members.join(', ') + '</strong>' : '';
  }

  function closeShiftGrid() {
    shiftPopup.classList.remove('active');
    shiftOverlay.classList.remove('active');
  }
  shiftOverlay.addEventListener('click', closeShiftGrid);

  function toggleDept(e) {
    e.preventDefault();
    var toggle = e.currentTarget;
    toggle.classList.toggle('active');
    var sub = toggle.nextElementSibling;
    if (sub) sub.style.display = sub.style.display === 'block' ? 'none' : 'block';
  }
</script>
