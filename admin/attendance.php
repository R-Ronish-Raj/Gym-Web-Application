<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/attendance.php';
requireLogin();

$date = sanitize($_GET['date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');
$rows = getAttendanceForDate($date);
$visitsByMember = getAttendanceVisitsByMemberForDate($date);

$pageTitle  = 'Attendance';
$activePage = 'attendance';
include __DIR__ . '/../includes/header.php';
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <form method="GET" class="search-wrap">
    <input class="form-input" type="date" name="date" value="<?= htmlspecialchars($date) ?>" style="width:auto;">
    <button class="btn btn-primary" type="submit">View</button>
  </form>
  <a href="../scanner/login.php" class="btn btn-ghost" target="_blank">Open Scanner Portal</a>
</div>

<div class="panel">
  <div class="panel-header">
    <span class="panel-title">Attendance - <?= date('d M Y', strtotime($date)) ?></span>
    <span style="font-size:.78rem;color:var(--muted)">Absent is auto-marked after 10:00 PM for members without scans.</span>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Photo</th>
          <th>Member ID</th>
          <th>Name</th>
          <th>First In</th>
          <th>Last Out</th>
          <th>Visits</th>
          <th>Status</th>
          <th>Log</th>
        </tr>
      </thead>
      <tbody id="attendanceBody">
      <?php if (empty($rows)): ?>
        <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--muted)">No active members found.</td></tr>
      <?php else: foreach ($rows as $row): ?>
        <?php
          $memberVisits = $visitsByMember[(int)$row['id']] ?? [];
          $visitRows = [];
          foreach ($memberVisits as $visit) {
              $visitRows[] = [
                  'check_in' => date('h:i A', strtotime($visit['check_in_time'])),
                  'check_out' => $visit['check_out_time'] ? date('h:i A', strtotime($visit['check_out_time'])) : 'Inside now',
                  'status' => $visit['status'],
              ];
          }
        ?>
        <tr>
          <td>
            <?php if (!empty($row['photo']) && file_exists(UPLOAD_PATH . $row['photo'])): ?>
              <img src="<?= UPLOAD_URL . htmlspecialchars($row['photo']) ?>" class="member-thumb" alt="">
            <?php else: ?>
              <div class="member-thumb-placeholder"><img class="ui-icon" src="../assets/icons/user-trust.png" alt=""></div>
            <?php endif; ?>
          </td>
          <td><span class="member-id-badge"><?= htmlspecialchars($row['member_code']) ?></span></td>
          <td style="font-weight:500"><?= htmlspecialchars($row['name']) ?></td>
          <td><?= $row['first_check_in'] ? date('h:i A', strtotime($row['first_check_in'])) : '<span style="color:var(--muted)">-</span>' ?></td>
          <td><?= $row['last_check_out'] ? date('h:i A', strtotime($row['last_check_out'])) : '<span style="color:var(--muted)">-</span>' ?></td>
          <td>
            <?= (int)$row['visit_count'] ?>
            <?php if ((int)$row['open_visits'] > 0): ?>
              <div style="font-size:.68rem;color:var(--gold);margin-top:4px;">Inside now</div>
            <?php endif; ?>
          </td>
          <td>
            <?php
              $statusClass = $row['attendance_status'] === 'present' ? 'active' : ($row['attendance_status'] === 'absent' ? 'expired' : 'inactive');
            ?>
            <span class="status-badge status-<?= $statusClass ?>"><?= htmlspecialchars($row['attendance_status']) ?></span>
          </td>
          <td>
            <button
              class="btn btn-ghost btn-sm"
              type="button"
              onclick='openVisitLog(<?= json_encode([
                  'member_id' => $row['member_code'],
                  'name' => $row['name'],
                  'visits' => $visitRows,
              ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'
            >View Log</button>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-overlay" id="visitLogModal">
  <div class="modal" style="max-width:720px;width:min(720px,92vw);">
    <div class="modal-title">Visit Log</div>
    <div style="color:var(--muted);font-size:.86rem;margin-bottom:14px;">
      <span id="visitLogMember"></span> - <?= date('d M Y', strtotime($date)) ?>
    </div>
    <div style="overflow-x:auto">
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Check In</th>
            <th>Check Out</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody id="visitLogRows"></tbody>
      </table>
    </div>
    <div class="modal-actions">
      <button class="btn btn-ghost" type="button" onclick="closeVisitLog()">Close</button>
    </div>
  </div>
</div>

<script>
function openVisitLog(data) {
  document.getElementById('visitLogMember').textContent = `${data.member_id} - ${data.name}`;
  const body = document.getElementById('visitLogRows');

  if (!data.visits || data.visits.length === 0) {
    body.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:28px;color:var(--muted)">No visits recorded for this member.</td></tr>';
  } else {
    body.innerHTML = data.visits.map((visit, index) => `
      <tr>
        <td>${index + 1}</td>
        <td>${escapeHtml(visit.check_in)}</td>
        <td>${escapeHtml(visit.check_out)}</td>
        <td><span class="status-badge status-${visit.status === 'closed' ? 'active' : 'inactive'}">${escapeHtml(visit.status)}</span></td>
      </tr>
    `).join('');
  }

  document.getElementById('visitLogModal').classList.add('active');
}

function closeVisitLog() {
  document.getElementById('visitLogModal').classList.remove('active');
}

document.getElementById('visitLogModal').addEventListener('click', function(e) {
  if (e.target === this) closeVisitLog();
});

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));
}

(() => {
  const pollDelay = 5000;
  const tableBody = document.getElementById('attendanceBody');

  async function refreshAttendanceTable() {
    if (document.hidden || document.querySelector('.modal-overlay.active')) return;

    try {
      const response = await fetch(window.location.href, {
        headers: {'X-Requested-With': 'fetch'},
        cache: 'no-store'
      });
      if (!response.ok) return;

      const html = await response.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const nextBody = doc.getElementById('attendanceBody');

      if (tableBody && nextBody && tableBody.innerHTML !== nextBody.innerHTML) {
        tableBody.innerHTML = nextBody.innerHTML;
      }
    } catch (error) {
      // Keep the current table visible if a poll fails.
    }
  }

  setInterval(refreshAttendanceTable, pollDelay);
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
