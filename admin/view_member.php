<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/members.php';
requireLogin();

$id     = (int)($_GET['id'] ?? 0);
$member = $id ? getMemberById($id) : null;
if (!$member) { header('Location: members.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'save_qr') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) jsonResponse(['success' => false, 'error' => 'Security check failed']);

    $qrData = $_POST['qr_data'] ?? '';
    if (!$qrData) jsonResponse(['success' => false, 'error' => 'Missing QR data']);

    $result = saveQRCode($qrData, $member['member_id']);
    if ($result['success']) {
        updateMember($id, ['qr_code' => $result['path']]);
        logActivity($_SESSION['admin_id'], 'REGENERATE_QR', "Regenerated QR for {$member['member_id']}");
    }
    jsonResponse($result);
}

$feePayments = getFeePaymentsForMember($id);
$csrf = generateCSRFToken();

$pageTitle  = 'Member Details';
$activePage = 'members';
include __DIR__ . '/../includes/header.php';
?>

<div class="content-wide">
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
    <a href="members.php" class="btn btn-ghost btn-sm"><img class="ui-icon" src="../assets/icons/arrow-left.png" alt=""> Back</a>
    <a href="edit_member.php?id=<?= $id ?>" class="btn btn-ghost btn-sm"><img class="ui-icon" src="../assets/icons/task-checklist.png" alt=""> Edit</a>
    <button class="btn btn-ghost btn-sm" type="button" onclick="regenerateQR()">Regenerate QR</button>
    <?php if (!empty($member['qr_code']) && file_exists(UPLOAD_PATH . $member['qr_code'])): ?>
    <a href="<?= UPLOAD_URL . htmlspecialchars($member['qr_code']) ?>" download="<?= $member['member_id'] ?>_QR.png" class="btn btn-primary btn-sm"><img class="ui-icon" src="../assets/icons/download.png" alt=""> Download QR</a>
    <?php endif; ?>
  </div>

  <div class="panel">
    <div class="panel-body">
      <div style="display:flex;gap:24px;align-items:flex-start;flex-wrap:wrap;margin-bottom:28px;">
        <!-- Photo -->
        <div style="flex-shrink:0;">
          <?php if (!empty($member['photo']) && file_exists(UPLOAD_PATH . $member['photo'])): ?>
            <img src="<?= UPLOAD_URL . htmlspecialchars($member['photo']) ?>" style="width:120px;height:120px;border-radius:16px;object-fit:cover;border:3px solid var(--border2);" alt="">
          <?php else: ?>
            <div style="width:120px;height:120px;border-radius:16px;background:var(--gold-dim);display:flex;align-items:center;justify-content:center;font-size:3rem;border:3px solid var(--border2);"><img class="ui-icon" src="../assets/icons/user-trust.png" alt=""></div>
          <?php endif; ?>
        </div>
        <!-- Info -->
        <div style="flex:1;min-width:200px;">
          <div style="font-size:.7rem;color:var(--muted);letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Member ID</div>
          <div class="member-id-display" style="font-size:1.6rem;font-weight:700;letter-spacing:3px;margin-bottom:8px;"><?= htmlspecialchars($member['member_id']) ?></div>
          <div style="font-size:1.4rem;font-weight:700;margin-bottom:4px;"><?= htmlspecialchars($member['name']) ?></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
            <span class="status-badge status-<?= $member['status'] ?>"><?= $member['status'] ?></span>
            <span style="background: rgb(245 200 66 / 22%); color: #9c9900;font-size:.78rem;font-weight:600;padding:3px 10px;border-radius:20px;"><?= htmlspecialchars($member['membership_plan']) ?></span>
          </div>
        </div>
        <!-- QR -->
        <?php if (!empty($member['qr_code']) && file_exists(UPLOAD_PATH . $member['qr_code'])): ?>
        <div style="text-align:center;">
          <img src="<?= UPLOAD_URL . htmlspecialchars($member['qr_code']) ?>?v=<?= filemtime(UPLOAD_PATH . $member['qr_code']) ?>" style="width:220px;height:220px;border-radius:10px;border:2px solid var(--border2);background:white;" alt="QR">
          <div style="font-size:.7rem;color:var(--muted);margin-top:6px;">Member QR</div>
        </div>
        <?php endif; ?>
      </div>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;">
        <?php
        $fields = [
          ['Phone', $member['phone']],
          ['Email', $member['email'] ?: '-'],
          ['Age', $member['age'] . ' years'],
          ['Admission', date('d M Y', strtotime($member['admission_date']))],
          ['Registered', date('d M Y, H:i', strtotime($member['created_at']))],
          ['Notes', $member['notes'] ?: '-'],
        ];
        foreach ($fields as [$label, $value]):
        ?>
        <div class="detail-field-card">
          <div class="detail-label"><?= $label ?></div>
          <div class="detail-value"><?= htmlspecialchars($value) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="panel" style="margin-top:18px;">
    <div class="panel-header">
      <span class="panel-title">Fee Payment History</span>
    </div>
    <div style="overflow-x:auto">
      <table class="data-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Type</th>
            <th>Status</th>
            <th>Plan</th>
            <th>Amount</th>
            <th>Valid From</th>
            <th>Valid Until</th>
            <th>Recorded By</th>
            <th>Notes</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($feePayments)): ?>
          <tr><td colspan="9" style="text-align:center;padding:28px;color:var(--muted)">No fee history found.</td></tr>
        <?php else: foreach ($feePayments as $payment): ?>
          <tr>
            <td style="white-space:nowrap"><?= date('d M Y, h:i A', strtotime($payment['payment_date'])) ?></td>
            <td><?= htmlspecialchars(str_replace('_', ' ', $payment['payment_type'])) ?></td>
            <td><span class="status-badge status-<?= $payment['fee_status'] === 'paid' ? 'active' : 'expired' ?>"><?= htmlspecialchars($payment['fee_status']) ?></span></td>
            <td><?= htmlspecialchars($payment['membership_plan'] ?: '-') ?></td>
            <td><?= number_format((float)$payment['amount'], 2) ?></td>
            <td><?= $payment['paid_from'] ? date('d M Y', strtotime($payment['paid_from'])) : '-' ?></td>
            <td><?= $payment['paid_until'] ? date('d M Y', strtotime($payment['paid_until'])) : '-' ?></td>
            <td><?= htmlspecialchars($payment['recorded_by_name'] ?: 'System') ?></td>
            <td class="notes-cell"><?= htmlspecialchars($payment['notes'] ?: '-') ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div id="qrRegenBox" style="position:absolute;left:-9999px;top:-9999px;"></div>
<script src="../assets/js/qrcode.min.js"></script>
<script>
const qrMember = {
  id: '<?= htmlspecialchars($member['member_id'], ENT_QUOTES) ?>',
  name: '<?= htmlspecialchars($member['name'], ENT_QUOTES) ?>',
  phone: '<?= htmlspecialchars($member['phone'], ENT_QUOTES) ?>'
};
const csrf = '<?= $csrf ?>';

function regenerateQR() {
  const box = document.getElementById('qrRegenBox');
  box.innerHTML = '';
  const qrText = `Member ID: ${qrMember.id}\nName: ${qrMember.name}\nPhone: ${qrMember.phone}`;

  new QRCode(box, {
    text: qrText,
    width: 360,
    height: 360,
    colorDark: '#000000',
    colorLight: '#ffffff',
    correctLevel: QRCode.CorrectLevel.H
  });

  setTimeout(() => {
    const src = box.querySelector('img') || box.querySelector('canvas');
    if (!src) {
      showToast('Could not generate QR.', 'error');
      return;
    }

    const canvas = document.createElement('canvas');
    canvas.width = 360;
    canvas.height = 360;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, 360, 360);

    const save = () => {
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('qr_data', canvas.toDataURL('image/png'));

      fetch(`view_member.php?id=<?= $id ?>&action=save_qr`, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
          if (d.success) {
            showToast('QR regenerated at higher resolution.', 'success');
            setTimeout(() => location.reload(), 700);
          } else {
            showToast('Error: ' + d.error, 'error');
          }
        })
        .catch(() => showToast('Network error while saving QR.', 'error'));
    };

    if (src.tagName === 'CANVAS') {
      ctx.drawImage(src, 0, 0, 360, 360);
      save();
      return;
    }

    const img = new Image();
    img.onload = () => {
      ctx.drawImage(img, 0, 0, 360, 360);
      save();
    };
    img.src = src.src;
  }, 300);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
