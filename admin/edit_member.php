<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/members.php';
requireLogin();

$id     = (int)($_GET['id'] ?? 0);
$member = $id ? getMemberById($id) : null;
if (!$member) { header('Location: members.php'); exit; }

$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $formError = 'Security check failed.';
    } else {
        $data = [
            'name'            => sanitize($_POST['name'] ?? ''),
            'age'             => (int)($_POST['age'] ?? 0),
            'phone'           => sanitize($_POST['phone'] ?? ''),
            'email'           => sanitize($_POST['email'] ?? ''),
            'admission_date'  => sanitize($_POST['admission_date'] ?? ''),
            'membership_plan' => sanitize($_POST['membership_plan'] ?? 'Basic'),
            'notes'           => sanitize($_POST['notes'] ?? ''),
        ];
        if (!$data['name'] || !$data['phone']) {
            $formError = 'Name and phone are required.';
        } else {
            if (!empty($_FILES['photo']['name'])) {
                $upload = handlePhotoUpload($_FILES['photo'], $member['member_id']);
                if ($upload['success']) $data['photo'] = $upload['path'];
                else $formError = $upload['error'];
            }
            if (!$formError) {
                $result = updateMember($id, $data);
                if ($result['success']) {
                    $feeAction = sanitize($_POST['fee_action'] ?? 'no_change');
                    if (in_array($feeAction, ['paid', 'unpaid'], true)) {
                        $feeResult = updateMemberFeeStatus($id, $feeAction);
                        if (!$feeResult['success']) {
                            $formError = $feeResult['error'];
                        }
                    }
                }
                if (!$formError && !empty($result['success'])) {
                    logActivity($_SESSION['admin_id'], 'EDIT_MEMBER', "Updated member: {$member['member_id']}");
                    header('Location: members.php?updated=1');
                    exit;
                }
                $formError = $formError ?: $result['error'];
            }
        }
    }
}

$pageTitle  = 'Edit Member';
$activePage = 'members';
$csrf       = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="content-narrow">
<div class="panel">
  <div class="panel-header">
    <span class="panel-title"><img class="ui-icon" src="../assets/icons/task-checklist.png" alt=""> Edit Member - <span class="member-id-inline"><?= htmlspecialchars($member['member_id']) ?></span></span>
    <a href="members.php" class="btn btn-ghost btn-sm"><img class="ui-icon" src="../assets/icons/arrow-left.png" alt=""> Back</a>
  </div>
  <div class="panel-body">
  <?php if ($formError): ?>
    <div style="background:rgba(232,69,69,.1);border:1px solid rgba(232,69,69,.25);border-radius:10px;padding:14px 18px;margin-bottom:20px;color:var(--red);font-size:.88rem;display:flex;gap:8px;align-items:center;"><img class="ui-icon" src="../assets/icons/cross-small.png" alt=""> <?= htmlspecialchars($formError) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input class="form-input" type="text" name="name" value="<?= htmlspecialchars($member['name']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Age *</label>
        <input class="form-input" type="number" name="age" value="<?= $member['age'] ?>" min="10" max="100" required>
      </div>
      <div class="form-group">
        <label class="form-label">Phone *</label>
        <input class="form-input" type="tel" name="phone" value="<?= htmlspecialchars($member['phone']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input class="form-input" type="email" name="email" value="<?= htmlspecialchars($member['email']) ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Admission Date</label>
        <input class="form-input" type="date" name="admission_date" value="<?= $member['admission_date'] ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Membership Plan</label>
        <select class="form-select" name="membership_plan">
          <?php foreach (['Basic','Standard','Premium','Annual'] as $p): ?>
          <option value="<?= $p ?>" <?= $member['membership_plan']===$p?'selected':'' ?>><?= $p ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Update Photo</label>
        <input type="file" name="photo" class="form-input" accept="image/*">
        <?php if (!empty($member['photo']) && file_exists(UPLOAD_PATH . $member['photo'])): ?>
        <div style="margin-top:8px;"><img src="<?= UPLOAD_URL . htmlspecialchars($member['photo']) ?>" style="width:60px;height:60px;border-radius:8px;object-fit:cover;border:2px solid var(--border2);" alt="Current"></div>
        <?php endif; ?>
      </div>
      <div class="form-group full">
        <label class="form-label">Notes</label>
        <textarea class="form-textarea" name="notes" rows="2"><?= htmlspecialchars($member['notes']) ?></textarea>
      </div>
      <div class="form-group full fee-editor">
        <div>
          <label class="form-label">Member Status</label>
          <div class="status-line">
            <span class="status-badge status-<?= $member['status'] ?>"><?= htmlspecialchars($member['status']) ?></span>
            <span class="field-help">Status updates automatically after QR scan activity. No scan for 30 days marks the member inactive.</span>
          </div>
        </div>
        <div>
          <label class="form-label">Update Fees</label>
          <div class="fee-editor-grid">
            <div class="fee-current">
              <span class="status-badge status-<?= $member['fee_status'] === 'paid' ? 'active' : 'expired' ?>"><?= htmlspecialchars($member['fee_status']) ?></span>
              <?php if (!empty($member['fee_paid_until'])): ?>
                <span>Valid until <?= date('d M Y', strtotime($member['fee_paid_until'])) ?></span>
              <?php else: ?>
                <span>No validity date recorded</span>
              <?php endif; ?>
            </div>
            <select class="form-select" name="fee_action">
              <option value="no_change">Keep current fee status</option>
              <option value="paid">Mark paid and extend one month</option>
              <option value="unpaid">Mark unpaid</option>
            </select>
          </div>
        </div>
      </div>
    </div>
    <div style="margin-top:20px;display:flex;gap:12px;justify-content:flex-end;">
      <a href="members.php" class="btn btn-ghost">Cancel</a>
      <button type="submit" class="btn btn-primary"><img class="ui-icon" src="../assets/icons/badge-check.png" alt=""> Update Member</button>
    </div>
  </form>
  </div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
