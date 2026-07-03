<?php
$currentDept = $currentDept ?? '';
$userDepts   = $userDepts ?? [];
$deptIcons   = $deptIcons ?? [];
?>
<div class="sidebar">
  <div class="brand">Event<span>Ease</span></div>
  <a href="index.php/dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
    <span>Dashboard</span>
  </a>
  <a href="index.php/team_members" class="<?= $page === 'team_members' ? 'active' : '' ?>">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    <span>Team Member</span>
  </a>
  <a href="index.php/calendar" class="<?= $page === 'calendar' ? 'active' : '' ?>">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
    <span>Calendar</span>
  </a>
  <a href="index.php/budget" class="<?= $page === 'budget' ? 'active' : '' ?>">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
    <span>Budget</span>
  </a>
  <div class="nav-label" style="margin-top:16px">Departments</div>
  <?php foreach ($userDepts as $d): ?>
  <?php if ($d === 'Buffet Service'): ?>
  <div class="nav-group">
    <a href="#" class="nav-toggle<?= ($d === $currentDept) ? ' active' : '' ?>" onclick="toggleDept(event)">
      <?= $deptIcons[$d] ?? '' ?> <span><?= htmlspecialchars($d) ?></span>
      <svg class="arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
    </a>
    <div class="nav-sub"<?= $d === $currentDept ? " style='display:block'" : '' ?>>
      <a href="index.php/department?dept=<?= urlencode($d) ?>" class="nav-sub-item<?= $d === $currentDept ? ' active' : '' ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        <span>Budget</span>
      </a>
      <a href="index.php/menu" class="nav-sub-item<?= $page === 'menu' ? ' active' : '' ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
        <span>Add Menu</span>
      </a>
    </div>
  </div>
  <?php else: ?>
  <a href="index.php/department?dept=<?= urlencode($d) ?>" class="<?= $d === $currentDept ? 'active' : '' ?>">
    <?= $deptIcons[$d] ?? '' ?> <span><?= htmlspecialchars($d) ?></span>
  </a>
  <?php endif; ?>
  <?php endforeach; ?>
  <div class="spacer"></div>
  <a href="../index.php?logout=1" class="logout">Sign Out</a>
</div>
