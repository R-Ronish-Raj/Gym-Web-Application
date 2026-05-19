<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/members.php';
requireLogin();

// Handle AJAX: generate member ID
if (isset($_GET['action']) && $_GET['action'] === 'gen_id') {
    $date = $_GET['date'] ?? date('Y-m-d');
    jsonResponse(['member_id' => generateMemberID($date)]);
}

// Handle AJAX: save QR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'save_qr') {
    requireLogin();
    $data     = json_decode(file_get_contents('php://input'), true);
    $memberId = preg_replace('/[^A-Za-z0-9]/', '', $data['member_id'] ?? '');
    $qrData   = $data['qr_data'] ?? '';
    if ($memberId && $qrData) {
        $result = saveQRCode($qrData, $memberId);
        jsonResponse($result);
    }
    jsonResponse(['success' => false, 'error' => 'Missing data']);
}

// Handle POST: submit form
$formError  = '';
$formSuccess= '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['action'])) {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $formError = 'Security check failed.';
    } else {
        // Validate
        $name    = sanitize($_POST['name'] ?? '');
        $age     = (int)($_POST['age'] ?? 0);
        $phone   = sanitize($_POST['phone'] ?? '');
        $email   = sanitize($_POST['email'] ?? '');
        $admDate = sanitize($_POST['admission_date'] ?? '');
        $plan    = sanitize($_POST['membership_plan'] ?? 'Basic');
        $memberId= sanitize($_POST['member_id'] ?? '');
        $notes   = sanitize($_POST['notes'] ?? '');

        if (!$name || !$age || !$phone || !$admDate || !$memberId) {
            $formError = 'Please fill all required fields.';
        } elseif ($age < 10 || $age > 100) {
            $formError = 'Enter a valid age (10-100).';
        } elseif (!preg_match('/^\d{7,15}$/', $phone)) {
            $formError = 'Enter a valid phone number.';
        } elseif ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $formError = 'Enter a valid email address.';
        } else {
            // Handle photo
            $photoPath = '';
            if (!empty($_FILES['photo']['name'])) {
                $upload = handlePhotoUpload($_FILES['photo'], $memberId);
                if (!$upload['success']) { $formError = $upload['error']; }
                else { $photoPath = $upload['path']; }
            }

            // Handle QR (already saved via AJAX, just get path from POST)
            $qrPath = sanitize($_POST['qr_path'] ?? '');

            if (!$formError) {
                $result = addMember([
                    'member_id'       => $memberId,
                    'name'            => $name,
                    'age'             => $age,
                    'phone'           => $phone,
                    'email'           => $email,
                    'photo'           => $photoPath,
                    'qr_code'         => $qrPath,
                    'admission_date'  => $admDate,
                    'membership_plan' => $plan,
                    'notes'           => $notes,
                ]);

                if ($result['success']) {
                    logActivity($_SESSION['admin_id'], 'ADD_MEMBER', "Added member: $memberId ($name)");
                    header('Location: members.php?added=1');
                    exit;
                }
                $formError = $result['error'];
            }
        }
    }
}

$pageTitle  = 'Add Member';
$activePage = 'add_member';
$csrf       = generateCSRFToken();
$today      = date('Y-m-d');
include __DIR__ . '/../includes/header.php';
?>

<div class="content-narrow">
<div class="panel">
  <div class="panel-header">
    <span class="panel-title"> <img class="ui-icon" src="../assets/icons/user-add.png" alt="" >   New Member Admission</span>
    <a href="members.php" class="btn btn-ghost btn-sm"><img class="ui-icon" src="../assets/icons/arrow-left.png" alt=""> Back to Members</a>
  </div>
  <div class="panel-body">

  <?php if ($formError): ?>
    <div style="background:rgba(232,69,69,.1);border:1px solid rgba(232,69,69,.25);border-radius:10px;padding:14px 18px;margin-bottom:20px;color:var(--red);font-size:.88rem;display:flex;gap:8px;align-items:center;"><img class="ui-icon" src="../assets/icons/cross-small.png" alt=""> <?= htmlspecialchars($formError) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" id="admissionForm" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <input type="hidden" name="member_id"  id="memberIdHidden">
    <input type="hidden" name="qr_path"    id="qrPathHidden">

    <!-- Member ID Display -->
    <div style="background:rgba(245,200,66,.07);border:1px solid rgba(245,200,66,.2);border-radius:10px;padding:16px 20px;margin-bottom:24px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
      <div>
        <div style="font-size:.7rem;color:var(--muted);letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Auto-Generated Member ID</div>
        <div id="memberIdDisplay" class="member-id-display" style="font-size:1.6rem;font-weight:700;letter-spacing:3px;">-</div>
      </div>
      <div style="margin-left:auto;font-size:.75rem;color:var(--muted)">Set on admission date selection</div>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input class="form-input" type="text" name="name" id="name" placeholder="John Doe" required>
        <span class="form-error" id="err-name"></span>
      </div>
      <div class="form-group">
        <label class="form-label">Age *</label>
        <input class="form-input" type="number" name="age" id="age" placeholder="25" min="10" max="100" required>
        <span class="form-error" id="err-age"></span>
      </div>
      <div class="form-group">
        <label class="form-label">Phone Number *</label>
        <input class="form-input" type="tel" name="phone" id="phone" placeholder="9876543210" required>
        <span class="form-error" id="err-phone"></span>
      </div>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input class="form-input" type="email" name="email" id="email" placeholder="john@example.com">
        <span class="form-error" id="err-email"></span>
      </div>
      <div class="form-group">
        <label class="form-label">Admission Date *</label>
        <input class="form-input" type="date" name="admission_date" id="admission_date" value="<?= $today ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Membership Plan</label>
        <select class="form-select" name="membership_plan">
          <option value="Basic">Basic – Monthly (₹999)</option>
          <option value="Standard">Standard – 3 Months (₹2699)</option>
          <option value="Premium">Premium – 6 Months (₹4999)</option>
          <option value="Annual">Annual – 12 Months (₹8999)</option>
        </select>
      </div>

      <!-- Photo Upload -->
      <div class="form-group full">
        <label class="form-label">Member Photo</label>
        <div style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap;">
          <div id="photo-preview-wrap" style="width:100px;height:100px;border-radius:12px;background:var(--bg);border:2px dashed var(--border2);display:flex;align-items:center;justify-content:center;font-size:2rem;overflow:hidden;flex-shrink:0;">
            <span id="photo-placeholder"><img class="ui-icon" src="../assets/icons/camera.png" alt=""></span>
            <img id="photo-preview" src="" alt="" style="display:none;width:100%;height:100%;object-fit:cover;">
          </div>
          <div>
            <input type="file" name="photo" id="photo" accept="image/*" style="display:none;" onchange="previewPhoto(this)">
            <button type="button" class="btn btn-ghost" onclick="document.getElementById('photo').click()"><img class="ui-icon" src="../assets/icons/cloud-upload-alt.png" alt=""> Choose Photo</button>
            <div style="font-size:.75rem;color:var(--muted);margin-top:8px;">JPG, PNG, WEBP — max 5MB</div>
          </div>
        </div>
      </div>

      <div class="form-group full">
        <label class="form-label">Notes</label>
        <textarea class="form-textarea" name="notes" rows="2" placeholder="Optional notes..."></textarea>
      </div>
    </div>

    <!-- QR Section -->
    <div style="margin-top:24px;border-top:1px solid var(--border);padding-top:24px;">
      <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:16px;">
        <div>
          <div style="font-size:.9rem;font-weight:600;">QR Code Generation</div>
          <div style="font-size:.78rem;color:var(--muted);margin-top:2px;">Fill all fields, then generate the QR code</div>
        </div>
        <button type="button" class="btn btn-ghost" id="btnGenQR" onclick="generateQR()" style="margin-left:auto;">
          <img class="ui-icon" src="../assets/icons/qr-scan.png" alt=""> Generate QR Code
        </button>
      </div>
      <div id="qr-area" style="display:none;background:var(--bg);border:1px solid var(--border2);border-radius:12px;padding:20px;display:none;align-items:center;gap:20px;flex-wrap:wrap;">
        <div>
          <canvas id="qrCanvas"></canvas>
        </div>
        <div>
          <div style="font-size:.85rem;font-weight:600;margin-bottom:8px;"><img class="ui-icon" src="../assets/icons/badge-check.png" alt=""> QR Code Generated</div>
          <div id="qr-content-preview" style="font-size:.75rem;color:var(--muted);font-family:monospace;white-space:pre;line-height:1.6;"></div>
          <button type="button" class="btn btn-ghost btn-sm" style="margin-top:10px;" onclick="downloadQR()"><img class="ui-icon" src="../assets/icons/download.png" alt=""> Download QR</button>
        </div>
      </div>
    </div>

    <!-- Submit -->
    <div style="margin-top:24px;border-top:1px solid var(--border);padding-top:20px;display:flex;gap:12px;justify-content:flex-end;">
      <a href="members.php" class="btn btn-ghost">Cancel</a>
      <button type="submit" class="btn btn-primary" id="btnSubmit" disabled><img class="ui-icon" src="../assets/icons/badge-check.png" alt=""> Save Member</button>
    </div>
  </form>
  </div>
</div>
</div>

<!-- QRCode.js -->
<script src="../assets/js/qrcode.min.js"></script>
<script>
const APP_URL = '<?= APP_URL ?>';
let qrGenerated = false;
let currentQRInstance = null;

// Auto-generate member ID when date changes
document.getElementById('admission_date').addEventListener('change', function() {
  refreshMemberId();
});

function refreshMemberId() {
  const date = document.getElementById('admission_date').value;
  if (!date) return;
  fetch(`../admin/add_member.php?action=gen_id&date=${date}`)
    .then(r=>r.json())
    .then(d => {
      document.getElementById('memberIdDisplay').textContent = d.member_id;
      document.getElementById('memberIdHidden').value = d.member_id;
      // Reset QR if date changed
      qrGenerated = false;
      document.getElementById('btnSubmit').disabled = true;
      document.getElementById('qr-area').style.display = 'none';
      document.getElementById('qrPathHidden').value = '';
    });
}

// Init on load
refreshMemberId();

function previewPhoto(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      document.getElementById('photo-placeholder').style.display = 'none';
      const img = document.getElementById('photo-preview');
      img.src = e.target.result;
      img.style.display = 'block';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

function validateForm() {
  let ok = true;
  const fields = [
    ['name',  v => v.length >= 2, 'Enter full name (min 2 chars)'],
    ['age',   v => v >= 10 && v <= 100, 'Age must be between 10–100'],
    ['phone', v => /^\d{7,15}$/.test(v), 'Enter valid phone number'],
    ['email', v => v === '' || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v), 'Enter valid email'],
  ];
  fields.forEach(([id, fn, msg]) => {
    const el  = document.getElementById(id);
    const err = document.getElementById('err-' + id);
    const val = el.value.trim();
    if (!fn(val)) {
      el.classList.add('error');
      if (err) err.textContent = msg;
      ok = false;
    } else {
      el.classList.remove('error');
      if (err) err.textContent = '';
    }
  });
  return ok;
}

function generateQR() {
  if (!validateForm()) {
    showToast('Please fill all required fields correctly.', 'error');
    return;
  }
  const memberId = document.getElementById('memberIdHidden').value;
  const name     = document.getElementById('name').value.trim();
  const phone    = document.getElementById('phone').value.trim();

  if (!memberId) {
    showToast('Select an admission date first.', 'error');
    return;
  }

  const qrText = `Member ID: ${memberId}\nName: ${name}\nPhone: ${phone}`;

  // Clear previous
  const canvas = document.getElementById('qrCanvas');
  canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
  const container = document.createElement('div');

  new QRCode(container, {
    text: qrText,
    width: 360, height: 360,
    colorDark: '#000000', colorLight: '#ffffff',
    correctLevel: QRCode.CorrectLevel.H
  });

  setTimeout(() => {
    const img = container.querySelector('img') || container.querySelector('canvas');
    // Draw to our canvas
    const tempImg = new Image();
    tempImg.onload = function() {
      canvas.width = 360; canvas.height = 360;
      const ctx = canvas.getContext('2d');
      ctx.fillStyle = '#ffffff'; ctx.fillRect(0,0,360,360);
      ctx.drawImage(tempImg, 0, 0, 360, 360);
      canvas.style.width = '180px';
      canvas.style.height = '180px';
      canvas.style.borderRadius = '8px';
      canvas.style.border = '2px solid var(--border2)';

      // Save QR to server
      const dataURL = canvas.toDataURL('image/png');
      fetch(`../admin/add_member.php?action=save_qr`, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ member_id: memberId, qr_data: dataURL })
      })
      .then(r => r.json())
      .then(d => {
        if (d.success) {
          document.getElementById('qrPathHidden').value = d.path;
          qrGenerated = true;
          document.getElementById('btnSubmit').disabled = false;
          document.getElementById('qr-area').style.display = 'flex';
          document.getElementById('qr-content-preview').textContent = qrText;
          showToast('QR Code generated! You can now submit.', 'success');
        } else {
          showToast('QR saved locally but not on server: ' + d.error, 'info');
          qrGenerated = true;
          document.getElementById('btnSubmit').disabled = false;
          document.getElementById('qr-area').style.display = 'flex';
          document.getElementById('qr-content-preview').textContent = qrText;
        }
      })
      .catch(() => {
        // Allow submit even if server save fails
        qrGenerated = true;
        document.getElementById('btnSubmit').disabled = false;
        document.getElementById('qr-area').style.display = 'flex';
        document.getElementById('qr-content-preview').textContent = qrText;
      });
    };
    tempImg.src = img ? (img.tagName === 'IMG' ? img.src : img.toDataURL()) : '';
    if (!img) {
      // Fallback: use QRCode directly on canvas
      showToast('QR Code generated!', 'success');
      qrGenerated = true;
      document.getElementById('btnSubmit').disabled = false;
      document.getElementById('qr-area').style.display = 'flex';
      document.getElementById('qr-content-preview').textContent = qrText;
    }
  }, 300);
}

function downloadQR() {
  const canvas = document.getElementById('qrCanvas');
  const memberId = document.getElementById('memberIdHidden').value || 'QR';
  const link = document.createElement('a');
  link.download = `${memberId}_QR.png`;
  link.href = canvas.toDataURL('image/png');
  link.click();
}

// Prevent submit without QR
document.getElementById('admissionForm').addEventListener('submit', function(e) {
  if (!qrGenerated) {
    e.preventDefault();
    showToast('Please generate QR Code before submitting.', 'error');
    return;
  }
  if (!validateForm()) {
    e.preventDefault();
    return;
  }
  document.getElementById('btnSubmit').innerHTML = '<span class="spinner"></span> Saving...';
  document.getElementById('btnSubmit').disabled = true;
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
