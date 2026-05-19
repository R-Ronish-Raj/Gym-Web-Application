<?php
require_once __DIR__ . '/../includes/auth.php';
requireScannerLogin();
$csrf = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SP Galaxy Gym - QR Attendance</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="../assets/js/html5-qrcode.min.js" defer></script>
<style>
  :root { --bg:#07070d; --panel:#111118; --panel2:#171722; --border:#24243a; --gold:#f5c842; --gold2:#e8a800; --green:#2dce89; --red:#e84545; --blue:#4a9eff; --text:#ececf6; --muted:#8b8bab; }
  * { box-sizing:border-box; margin:0; padding:0; }
  body { min-height:100vh; background:var(--bg); color:var(--text); font-family:'DM Sans',sans-serif; }
  header { height:64px; display:flex; align-items:center; gap:14px; padding:0 20px; border-bottom:1px solid var(--border); background:var(--panel); }
  .logo { width:40px; height:40px; border-radius:11px; display:grid; place-items:center; background:linear-gradient(135deg,var(--gold),var(--gold2)); color:#09090f; font-weight:900; }
  h1 { font-family:'Bebas Neue'; letter-spacing:2px; color:var(--gold); font-size:1.55rem; line-height:1; }
  .head-sub { color:var(--muted); font-size:.74rem; margin-top:2px; }
  .spacer { flex:1; }
  a { color:var(--muted); text-decoration:none; font-size:.84rem; }
  main { width:min(960px,100%); margin:0 auto; padding:22px; display:grid; grid-template-columns:1.2fr .8fr; gap:18px; }
  .panel { background:var(--panel); border:1px solid var(--border); border-radius:16px; overflow:hidden; }
  .panel-title { padding:16px 18px; border-bottom:1px solid var(--border); font-weight:800; display:flex; justify-content:space-between; gap:12px; align-items:center; }
  .camera-actions { display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end; }
  #reader { width:100%; min-height:420px; background:#050508; }
  #reader video { width:100% !important; height:100% !important; object-fit:cover; border-radius:0; }
  .body { padding:18px; }
  .status { min-height:280px; display:grid; place-items:center; text-align:center; padding:22px; background:var(--panel2); border:1px solid var(--border); border-radius:14px; }
  .status.good { border-color:rgba(45,206,137,.35); }
  .status.out { border-color:rgba(74,158,255,.38); }
  .status.error { border-color:rgba(232,69,69,.35); }
  .avatar { width:92px; height:92px; border-radius:18px; object-fit:cover; border:2px solid var(--border); margin:0 auto 14px; background:#0b0b12; display:grid; place-items:center; color:var(--muted); font-size:2rem; }
  .message { font-size:1.3rem; font-weight:900; margin-bottom:6px; }
  .meta { color:var(--muted); font-size:.92rem; line-height:1.6; }
  .time { font-family:'Bebas Neue'; letter-spacing:1px; font-size:2rem; color:var(--gold); margin-top:12px; }
  .btn { border:0; border-radius:10px; padding:10px 14px; background:linear-gradient(135deg,var(--gold),var(--gold2)); color:#09090f; font-weight:800; cursor:pointer; }
  .btn:disabled { opacity:.48; cursor:not-allowed; }
  .btn.secondary { background:transparent; color:var(--text); border:1px solid var(--border); }
  .camera-select { min-width:180px; max-width:260px; border:1px solid var(--border); border-radius:10px; padding:10px 12px; background:var(--panel2); color:var(--text); font:inherit; font-weight:700; }
  .hint { color:var(--muted); font-size:.82rem; line-height:1.5; margin-top:12px; }
  @media (max-width:800px) { main { grid-template-columns:1fr; padding:14px; } #reader { min-height:340px; } header { padding:0 14px; } }

  /* Modern scanner workspace */
  :root {
    --bg:#050505;
    --panel:#ffffff;
    --panel2:#f4f4ee;
    --border:#d9d9ce;
    --gold:#dfff16;
    --gold2:#b8ff00;
    --green:#15b86a;
    --red:#d73333;
    --blue:#050505;
    --text:#050505;
    --muted:#6c6c61;
  }
  body {
    background:
      linear-gradient(180deg, #f4f4ee 0%, #ededdf 100%);
    color: var(--text);
  }
  header {
    height: 76px;
    background: #050505;
    border-bottom: 0;
    padding: 0 28px;
  }
  .logo {
    border-radius: 999px;
    background: var(--gold);
    color: #050505;
  }
  h1 {
    color: #fff;
    font-size: 1.9rem;
    letter-spacing: .5px;
  }
  .head-sub {
    color: rgba(255,255,255,.55);
  }
  a {
    color: #050505;
    background: #fff;
    border-radius: 999px;
    padding: 10px 14px;
    font-weight: 800;
  }
  main {
    width: min(1180px,100%);
    grid-template-columns: minmax(0, 1.25fr) minmax(340px, .75fr);
    gap: 20px;
    padding: 28px;
  }
  .panel {
    background: #fff;
    border: 1px solid rgba(5,5,5,.08);
    border-radius: 28px;
    box-shadow: 0 18px 44px rgba(5,5,5,.08);
  }
  .panel-title {
    border-bottom: 1px solid rgba(5,5,5,.08);
    color: #050505;
    padding: 18px 20px;
    font-weight: 900;
  }
  #reader {
    min-height: 500px;
    background: #050505;
    border-radius: 0 0 28px 28px;
    overflow: hidden;
  }
  .body {
    padding: 20px;
  }
  .status {
    min-height: 340px;
    background: #f4f4ee;
    border: 1px solid rgba(5,5,5,.08);
    border-radius: 24px;
  }
  .status.good {
    background: #ecffd9;
    border-color: rgba(21,184,106,.22);
  }
  .status.out {
    background: #f0ffd0;
    border-color: rgba(5,5,5,.16);
  }
  .status.error {
    background: #ffe0de;
    border-color: rgba(215,51,51,.24);
  }
  .avatar {
    border-radius: 999px;
    border-color: #050505;
    background: #050505;
    color: var(--gold);
  }
  .message {
    color: #050505;
    font-size: 1.55rem;
  }
  .meta,
  .hint {
    color: var(--muted);
  }
  .time {
    color: #050505;
    font-size: 2.4rem;
  }
  .btn {
    border-radius: 999px;
    background: var(--gold);
    color: #050505;
    box-shadow: 0 14px 26px rgba(223,255,22,.22);
  }
  .btn.secondary {
    background: #fff;
    color: #050505;
    border: 1px solid rgba(5,5,5,.16);
    box-shadow: none;
  }
  .camera-select {
    background: #fff;
    color: #050505;
    border: 1px solid rgba(5,5,5,.16);
    border-radius: 999px;
  }
  .hint {
    background: #f4f4ee;
    border-radius: 18px;
    padding: 12px;
  }
  @media (max-width:800px) {
    main {
      grid-template-columns: 1fr;
      padding: 16px;
    }
    header {
      padding: 0 16px;
    }
    #reader {
      min-height: 360px;
    }
    a {
      padding: 8px 10px;
    }
    .panel-title {
      align-items: stretch;
      flex-direction: column;
    }
    .camera-actions,
    .camera-select,
    .camera-actions .btn {
      width: 100%;
    }
  }
</style>
</head>
<body>
<header>
  <div class="logo">▦</div>
  <div>
    <h1>QR Attendance</h1>
    <div class="head-sub"><?= htmlspecialchars($_SESSION['scanner_name'] ?? 'Scanner') ?></div>
  </div>
  <div class="spacer"></div>
  <a href="logout.php">Sign out</a>
</header>

<main>
  <section class="panel">
    <div class="panel-title">
      <span>Camera Scanner</span>
      <div class="camera-actions">
        <select class="camera-select" id="cameraSelect" aria-label="Camera selection"></select>
        <button class="btn" id="startBtn" type="button">Start Camera</button>
        <button class="btn secondary" id="stopBtn" type="button" disabled>Stop Camera</button>
        <button class="btn secondary" id="photoScanBtn" type="button">Scan QR Photo</button>
        <input id="photoScanInput" type="file" accept="image/*" capture="environment" style="display:none;">
      </div>
    </div>
    <div id="reader"></div>
  </section>

  <aside class="panel">
    <div class="panel-title">Scan Result</div>
    <div class="body">
      <div class="status" id="resultBox">
        <div>
          <div class="avatar">▦</div>
          <div class="message">Ready to scan</div>
          <div class="meta">Point the device camera at a member QR code.</div>
        </div>
      </div>
      <div class="hint">First scan marks in time and shows a welcome message. The next scan for the same member marks out time and shows a thank you message.</div>
      <div class="hint">On mobile, use Scan QR Photo if the browser blocks live camera access on your local network.</div>
    </div>
  </aside>
</main>

<script>
const csrf = '<?= $csrf ?>';
let scanner = null;
let locked = false;
let cameraRunning = false;
let cameraStarting = false;
let cameras = [];
let selectedCameraId = '';

window.addEventListener('load', () => {
  document.getElementById('startBtn').addEventListener('click', startScanner);
  document.getElementById('stopBtn').addEventListener('click', stopScanner);
  document.getElementById('photoScanBtn').addEventListener('click', () => document.getElementById('photoScanInput').click());
  document.getElementById('photoScanInput').addEventListener('change', scanQrPhoto);
  document.getElementById('cameraSelect').addEventListener('change', event => {
    selectedCameraId = event.target.value;
    if (cameraRunning) {
      stopScanner().then(startScanner);
    }
  });
  hydrateCameraList();
});

async function hydrateCameraList() {
  const select = document.getElementById('cameraSelect');
  select.innerHTML = '<option value="">Back camera</option>';

  if (!window.Html5Qrcode) return;
  if (!canUseLiveCamera()) return;

  try {
    cameras = await Html5Qrcode.getCameras();
    if (!cameras || cameras.length === 0) return;

    cameras.forEach((camera, index) => {
      const option = document.createElement('option');
      option.value = camera.id;
      option.textContent = camera.label || `Camera ${index + 1}`;
      select.appendChild(option);
    });

    const back = cameras.find(camera => /back|rear|environment|wide/i.test(camera.label || ''));
    selectedCameraId = back ? back.id : cameras[cameras.length - 1].id;
    select.value = selectedCameraId;
  } catch (error) {
    // Browsers often hide camera labels until the user grants permission.
  }
}

async function startScanner() {
  if (cameraRunning || cameraStarting) return;

  if (!window.Html5Qrcode) {
    showResult({success:false, error:'QR scanner library could not load. Check internet connection.'});
    return;
  }
  if (!canUseLiveCamera()) {
    showResult({success:false, error:'Live camera requires HTTPS when opened from another device using your computer IP address. Use https://, a local trusted tunnel, or the QR photo option.'});
    return;
  }

  if (!scanner) {
    scanner = new Html5Qrcode('reader', {
      formatsToSupport: window.Html5QrcodeSupportedFormats ? [Html5QrcodeSupportedFormats.QR_CODE] : undefined,
      useBarCodeDetectorIfSupported: true,
      experimentalFeatures: { useBarCodeDetectorIfSupported: true }
    });
  }

  cameraStarting = true;
  setCameraButtons(true);

  const cameraConfig = selectedCameraId ? selectedCameraId : { facingMode: { ideal: 'environment' } };
  const scannerConfig = {
    fps: 15,
    qrbox: getQrboxSize,
    aspectRatio: 1.777778,
    disableFlip: true
  };
  if (!selectedCameraId) {
    scannerConfig.videoConstraints = {
      facingMode: { ideal: 'environment' },
      width: { ideal: 1280 },
      height: { ideal: 720 }
    };
  }

  scanner.start(cameraConfig, scannerConfig, onScanSuccess, () => {}).then(async () => {
    cameraStarting = false;
    cameraRunning = true;
    setCameraButtons(true);
    await hydrateCameraList();
    improveCameraTrack();
  }).catch(err => {
    cameraStarting = false;
    cameraRunning = false;
    setCameraButtons(false);
    showResult({
      success:false,
      error: getCameraErrorMessage(err)
    });
  });
}

function canUseLiveCamera() {
  return window.isSecureContext || ['localhost', '127.0.0.1', '::1'].includes(location.hostname);
}

function getQrboxSize(viewfinderWidth, viewfinderHeight) {
  const edge = Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.72);
  const size = Math.max(220, Math.min(edge, 420));
  return { width: size, height: size };
}

function getCameraErrorMessage(error) {
  const message = String(error && (error.message || error) || '');
  if (!canUseLiveCamera()) {
    return 'Live camera is blocked because this page is opened over HTTP from your computer IP address. Mobile browsers require HTTPS for camera access.';
  }
  if (/NotAllowed|Permission|denied/i.test(message)) {
    return 'Camera permission was denied. Allow camera access in the browser settings and try again.';
  }
  if (/NotFound|Overconstrained|facingMode|device/i.test(message)) {
    return 'Could not open the selected camera. Try another camera from the dropdown.';
  }
  return 'Could not start the live camera scanner. Try another camera, refresh the page, or use Scan QR Photo.';
}

function improveCameraTrack() {
  if (!scanner || typeof scanner.applyVideoConstraints !== 'function') return;

  scanner.applyVideoConstraints({
    advanced: [
      { focusMode: 'continuous' },
      { exposureMode: 'continuous' },
      { whiteBalanceMode: 'continuous' }
    ]
  }).catch(() => {});
}

function stopScanner() {
  locked = false;
  if (!scanner || (!cameraRunning && !cameraStarting)) return Promise.resolve();

  setCameraButtons(false);
  return scanner.stop().then(() => {
    cameraStarting = false;
    cameraRunning = false;
    return scanner.clear();
  }).then(() => {
    scanner = null;
  }).catch(() => {
    cameraStarting = false;
    cameraRunning = false;
  });
}

function setCameraButtons(isRunning) {
  document.getElementById('startBtn').disabled = isRunning;
  document.getElementById('stopBtn').disabled = !isRunning;
}

window.addEventListener('beforeunload', () => {
  if (scanner && cameraRunning) {
    scanner.stop().catch(() => {});
  }
});

function onScanSuccess(decodedText) {
  if (locked) return;
  locked = true;
  markAttendance(decodedText).finally(() => setTimeout(() => { locked = false; }, 3500));
}

function markAttendance(decodedText) {
  const fd = new FormData();
  fd.append('qr_text', decodedText);
  fd.append('csrf_token', csrf);

  return fetch('scan.php', { method:'POST', body:fd })
    .then(r => r.json())
    .then(showResult)
    .catch(() => showResult({success:false, error:'Network error while marking attendance.'}));
}

function scanQrPhoto(event) {
  const file = event.target.files && event.target.files[0];
  event.target.value = '';
  if (!file) return;

  if (!window.Html5Qrcode) {
    showResult({success:false, error:'QR scanner library could not load. Check internet connection.'});
    return;
  }

  const scan = () => {
    if (!scanner) {
      scanner = new Html5Qrcode('reader');
    }
    const scanPromise = typeof scanner.scanFileV2 === 'function'
      ? scanner.scanFileV2(file, true).then(result => result.decodedText || result)
      : scanner.scanFile(file, true);

    scanPromise
      .then(markAttendance)
      .catch(() => showResult({success:false, error:'Could not read a QR code from this photo. Move closer, keep the QR flat, and try again.'}));
  };

  if (cameraRunning || cameraStarting) {
    stopScanner().then(scan);
  } else {
    scan();
  }
}

function showResult(data) {
  const box = document.getElementById('resultBox');
  box.className = 'status';

  if (!data.success) {
    box.classList.add('error');
    box.innerHTML = `<div><div class="avatar">!</div><div class="message">Scan failed</div><div class="meta">${escapeHtml(data.error || 'Unable to mark attendance.')}</div></div>`;
    return;
  }

  box.classList.add(data.type === 'out' ? 'out' : 'good');
  const photo = data.member && data.member.photo
    ? `<img class="avatar" src="${escapeHtml(data.member.photo)}" alt="">`
    : `<div class="avatar">ID</div>`;

  box.innerHTML = `
    <div>
      ${photo}
      <div class="message">${escapeHtml(data.message)}</div>
      <div class="meta">${escapeHtml(data.member.id)} · ${escapeHtml(data.member.name)}</div>
      <div class="time">${escapeHtml(data.time)}</div>
    </div>
  `;
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));
}
</script>
</body>
</html>
