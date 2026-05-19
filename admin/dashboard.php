<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/members.php';
requireLogin();
$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
$stats      = getDashboardStats();

if (($_GET['action'] ?? '') === 'live') {
    jsonResponse([
        'success' => true,
        'stats' => [
            'total' => $stats['total'],
            'active' => $stats['active'],
            'today' => $stats['today'],
            'monthly' => $stats['monthly'],
        ],
    ]);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card gold">
    <div class="stat-icon"><img class="ui-icon" src="../assets/icons/users-alt.png" alt=""></div>
    <div class="stat-value" data-stat="total"><?= $stats['total'] ?></div>
    <div class="stat-label">Total Members</div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon"><img class="ui-icon" src="../assets/icons/user-trust.png" alt=""></div>
    <div class="stat-value" data-stat="active"><?= $stats['active'] ?></div>
    <div class="stat-label">Active Members</div>
  </div>
  <div class="stat-card blue">
    <div class="stat-icon"><img class="ui-icon" src="../assets/icons/plus.png" alt=""></div>
    <div class="stat-value" data-stat="today"><?= $stats['today'] ?></div>
    <div class="stat-label">Today's Admissions</div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon"><img class="ui-icon" src="../assets/icons/dashboard-panel.png" alt=""></div>
    <div class="stat-value" data-stat="monthly"><?= $stats['monthly'] ?></div>
    <div class="stat-label">This Month</div>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <span class="panel-title"><img class="ui-icon" src="../assets/icons/pending.png" alt=""> Recent Members</span>
    <a href="members.php" class="btn btn-ghost btn-sm">View All</a>
  </div>
  <div style="overflow-x:auto">
  <table class="data-table">
    <thead>
      <tr>
        <th>Photo</th>
        <th>Member ID</th>
        <th>Name</th>
        <th>Phone</th>
        <th>Admission Date</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($stats['recent'])): ?>
      <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--muted)">No members yet. <a href="add_member.php" style="color:var(--gold)">Add first member →</a></td></tr>
    <?php else: foreach ($stats['recent'] as $m): ?>
      <tr>
        <td>
          <?php if (!empty($m['photo']) && file_exists(UPLOAD_PATH . $m['photo'])): ?>
            <img src="<?= UPLOAD_URL . htmlspecialchars($m['photo']) ?>" class="member-thumb" alt="">
          <?php else: ?>
            <div class="member-thumb-placeholder"><img class="ui-icon" src="../assets/icons/user-trust.png" alt=""></div>
          <?php endif; ?>
        </td>
        <td><span class="member-id-badge"><?= htmlspecialchars($m['member_id']) ?></span></td>
        <td><?= htmlspecialchars($m['name']) ?></td>
        <td><?= htmlspecialchars($m['phone']) ?></td>
        <td><?= date('d M Y', strtotime($m['admission_date'])) ?></td>
        <td><span class="status-badge status-<?= $m['status'] ?>"><?= $m['status'] ?></span></td>
        <td>
          <a href="view_member.php?id=<?= $m['id'] ?>" class="btn btn-ghost btn-sm">View</a>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>

<script>
(() => {
  const pollDelay = 5000;

  async function refreshDashboardStats() {
    if (document.hidden) return;

    try {
      const response = await fetch('dashboard.php?action=live', {
        headers: {'X-Requested-With': 'fetch'},
        cache: 'no-store'
      });
      if (!response.ok) return;

      const data = await response.json();
      if (!data.success || !data.stats) return;

      Object.entries(data.stats).forEach(([key, value]) => {
        const node = document.querySelector(`[data-stat="${key}"]`);
        if (node && node.textContent !== String(value)) {
          node.textContent = value;
        }
      });
    } catch (error) {
      // Keep the visible dashboard as-is when a poll fails.
    }
  }

  setInterval(refreshDashboardStats, pollDelay);
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
