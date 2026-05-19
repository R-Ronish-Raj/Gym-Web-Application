<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/members.php';
requireLogin();

// Handle delete AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'delete') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) jsonResponse(['success'=>false,'error'=>'Security check failed']);
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) jsonResponse(['success'=>false,'error'=>'Invalid ID']);
    $member = getMemberById($id);
    $name = $member ? $member['name'] : 'Unknown';
    $result = deleteMember($id);
    if ($result['success']) logActivity($_SESSION['admin_id'], 'DELETE_MEMBER', "Deleted member ID $id ($name)");
    jsonResponse($result);
}

$search   = sanitize($_GET['search'] ?? '');
$searchBy = in_array($_GET['by'] ?? '', ['name','member_id','phone']) ? $_GET['by'] : 'name';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 10;
$result   = getAllMembers($search, $searchBy, $page, $perPage);
$members  = $result['members'];
$total    = $result['total'];
$pages    = $result['pages'];

$pageTitle  = 'Members List';
$activePage = 'members';
$csrf       = generateCSRFToken();

if (isset($_GET['added'])) {
    $flashMsg = 'Member added successfully!';
}
if (isset($_GET['updated'])) {
    $flashMsg = 'Member updated successfully!';
}

include __DIR__ . '/../includes/header.php';
?>

<?php if (isset($flashMsg)): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= htmlspecialchars($flashMsg) ?>', 'success'));</script>
<?php endif; ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <div style="font-size:.9rem;color:var(--muted)">
    <?= $total ?> member<?= $total !== 1 ? 's' : '' ?> found
  </div>
  <a href="add_member.php" class="btn btn-primary"><img class="ui-icon" src="../assets/icons/plus (1).png" alt=""> Add New Member</a>
</div>

<div class="panel">
  <div class="panel-header">
    <!-- Search -->
    <form method="GET" class="search-wrap" style="width:100%">
      <div class="search-input-wrap">
        <span class="search-icon"><img class="ui-icon" src="../assets/icons/search.png" alt=""></span>
        <input class="form-input" type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search members...">
      </div>
      <select class="form-select" name="by" style="width:auto;min-width:140px;">
        <option value="name"      <?= $searchBy==='name'?'selected':'' ?>>By Name</option>
        <option value="member_id" <?= $searchBy==='member_id'?'selected':'' ?>>By Member ID</option>
        <option value="phone"     <?= $searchBy==='phone'?'selected':'' ?>>By Phone</option>
      </select>
      <button type="submit" class="btn btn-primary">Search</button>
      <?php if ($search): ?><a href="members.php" class="btn btn-ghost">Clear</a><?php endif; ?>
    </form>
  </div>

  <div style="overflow-x:auto">
  <table class="data-table">
    <thead>
      <tr>
        <th>Photo</th>
        <th>Member ID</th>
        <th>Name</th>
        <th>Age</th>
        <th>Phone</th>
        <th>Email</th>
        <th>QR</th>
        <th>Admission</th>
        <th>Fees</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($members)): ?>
      <tr><td colspan="11" style="text-align:center;padding:40px;color:var(--muted)">
        <?= $search ? 'No members match your search.' : 'No members yet.' ?>
        <?php if (!$search): ?><br><a href="add_member.php" style="color:var(--gold);margin-top:8px;display:inline-block;">Add First Member →</a><?php endif; ?>
      </td></tr>
    <?php else: foreach ($members as $m): ?>
      <tr>
        <td>
          <?php if (!empty($m['photo']) && file_exists(UPLOAD_PATH . $m['photo'])): ?>
            <img src="<?= UPLOAD_URL . htmlspecialchars($m['photo']) ?>" class="member-thumb" alt="">
          <?php else: ?>
            <div class="member-thumb-placeholder"><img class="ui-icon" src="../assets/icons/user-trust.png" alt=""></div>
          <?php endif; ?>
        </td>
        <td><span class="member-id-badge"><?= htmlspecialchars($m['member_id']) ?></span></td>
        <td style="font-weight:500"><?= htmlspecialchars($m['name']) ?></td>
        <td><?= $m['age'] ?></td>
        <td><?= htmlspecialchars($m['phone']) ?></td>
        <td style="color:var(--muted);font-size:.82rem"><?= htmlspecialchars($m['email']) ?></td>
        <td>
          <?php if (!empty($m['qr_code']) && file_exists(UPLOAD_PATH . $m['qr_code'])): ?>
            <img src="<?= UPLOAD_URL . htmlspecialchars($m['qr_code']) ?>" class="qr-img" alt="QR">
          <?php else: ?>
            <span style="color:var(--muted);font-size:.75rem">—</span>
          <?php endif; ?>
        </td>
        <td style="white-space:nowrap"><?= date('d M Y', strtotime($m['admission_date'])) ?></td>
        <td style="white-space:nowrap">
          <span class="status-badge status-<?= $m['fee_status'] === 'paid' ? 'active' : 'expired' ?>"><?= htmlspecialchars($m['fee_status']) ?></span>
          <?php if (!empty($m['fee_paid_until'])): ?>
            <div style="font-size:.68rem;color:var(--muted);margin-top:4px;">Until <?= date('d M Y', strtotime($m['fee_paid_until'])) ?></div>
          <?php endif; ?>
        </td>
        <td><span class="status-badge status-<?= $m['status'] ?>"><?= $m['status'] ?></span></td>
        <td style="white-space:nowrap">
          <a href="view_member.php?id=<?= $m['id'] ?>" class="btn btn-ghost btn-sm btn-icon" title="View"><img class="ui-icon" src="../assets/icons/eye.png" alt="View"></a>
          <a href="edit_member.php?id=<?= $m['id'] ?>" class="btn btn-ghost btn-sm btn-icon" title="Edit"><img class="ui-icon" src="../assets/icons/pencil.png" alt="Edit"></a>
          <?php if (!empty($m['qr_code']) && file_exists(UPLOAD_PATH . $m['qr_code'])): ?>
          <a href="<?= UPLOAD_URL . htmlspecialchars($m['qr_code']) ?>" download="<?= $m['member_id'] ?>_QR.png" class="btn btn-ghost btn-sm btn-icon" title="Download QR"><img class="ui-icon" src="../assets/icons/download.png" alt="Download"></a>
          <?php endif; ?>
          <button class="btn btn-danger btn-sm btn-icon" onclick="confirmDelete(<?= $m['id'] ?>, '<?= htmlspecialchars(addslashes($m['name'])) ?>')" title="Delete"><img class="ui-icon" src="../assets/icons/trash.png" alt="Delete"></button>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
  <div class="pagination">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a href="?page=<?= $i ?><?= $search ? '&search='.urlencode($search).'&by='.$searchBy : '' ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Delete Confirm Modal -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal">
    <div class="modal-title"><img class="ui-icon" src="../assets/icons/trash.png" alt=""> Delete Member</div>
    <p style="color:var(--text2);font-size:.9rem;">Are you sure you want to delete <strong id="deleteMemberName"></strong>? This action cannot be undone and will remove all associated files.</p>
    <div class="modal-actions">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
    </div>
  </div>
</div>

<script>
let deleteTarget = null;
const csrf = '<?= $csrf ?>';

function confirmDelete(id, name) {
  deleteTarget = id;
  document.getElementById('deleteMemberName').textContent = name;
  document.getElementById('deleteModal').classList.add('active');
}
function closeModal() {
  document.getElementById('deleteModal').classList.remove('active');
  deleteTarget = null;
}

document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
  if (!deleteTarget) return;
  this.innerHTML = '<span class="spinner"></span>';
  this.disabled = true;

  const fd = new FormData();
  fd.append('id', deleteTarget);
  fd.append('csrf_token', csrf);

  fetch('members.php?action=delete', { method:'POST', body: fd })
    .then(r => r.json())
    .then(d => {
      closeModal();
      if (d.success) {
        showToast('Member deleted successfully.', 'success');
        setTimeout(() => location.reload(), 800);
      } else {
        showToast('Error: ' + d.error, 'error');
      }
    })
    .catch(() => showToast('Network error.', 'error'))
    .finally(() => { this.textContent = 'Delete'; this.disabled = false; });
});

// Close modal on overlay click
document.getElementById('deleteModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
