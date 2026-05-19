<?php
require_once __DIR__ . '/../includes/auth.php';
startSecureSession();
if (isScannerLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Please try again.';
    } else {
        $result = loginScanner($_POST['username'] ?? '', $_POST['password'] ?? '');
        if ($result['success']) {
            header('Location: index.php');
            exit;
        }
        $error = $result['error'];
    }
}
$csrf = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SP Galaxy Gym - Scanner Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root { --bg:#07070d; --panel:#111118; --border:#222236; --gold:#f5c842; --gold2:#e8a800; --red:#e84545; --text:#e8e8f0; --muted:#8585a5; }
  * { box-sizing:border-box; margin:0; padding:0; }
  body { min-height:100vh; display:grid; place-items:center; background:var(--bg); color:var(--text); font-family:'DM Sans',sans-serif; padding:20px; }
  .card { width:min(420px,100%); background:var(--panel); border:1px solid var(--border); border-radius:18px; padding:38px; box-shadow:0 28px 70px rgba(0,0,0,.55); }
  .brand { text-align:center; margin-bottom:28px; }
  .mark { width:62px; height:62px; margin:0 auto 14px; border-radius:16px; display:grid; place-items:center; background:linear-gradient(135deg,var(--gold),var(--gold2)); color:#09090f; font-size:28px; }
  h1 { font-family:'Bebas Neue'; letter-spacing:3px; color:var(--gold); font-size:2rem; }
  .sub { color:var(--muted); font-size:.78rem; text-transform:uppercase; letter-spacing:1.5px; }
  label { display:block; color:var(--muted); font-size:.76rem; text-transform:uppercase; letter-spacing:1px; margin:16px 0 8px; font-weight:700; }
  input { width:100%; background:#0b0b12; border:1px solid var(--border); border-radius:10px; color:var(--text); padding:13px 15px; font:inherit; outline:none; }
  input:focus { border-color:var(--gold); box-shadow:0 0 0 3px rgba(245,200,66,.1); }
  button { width:100%; border:0; border-radius:10px; padding:14px; margin-top:22px; background:linear-gradient(135deg,var(--gold),var(--gold2)); color:#09090f; font-weight:800; cursor:pointer; }
  .error { background:rgba(232,69,69,.12); border:1px solid rgba(232,69,69,.28); color:var(--red); border-radius:10px; padding:12px 14px; font-size:.86rem; margin-bottom:16px; }
  .hint { text-align:center; color:var(--muted); font-size:.78rem; margin-top:18px; }
  .hint strong { color:var(--gold); }

  /* Modern scanner login treatment */
  :root {
    --bg:#050505;
    --panel:#ffffff;
    --border:#d9d9ce;
    --gold:#dfff16;
    --gold2:#b8ff00;
    --red:#d73333;
    --text:#050505;
    --muted:#6c6c61;
  }
  body {
    background:
      linear-gradient(135deg, rgba(5,5,5,.92), rgba(5,5,5,.72)),
      linear-gradient(160deg, #050505 0%, #151515 58%, #202900 100%);
    padding: 24px;
  }
  body::before {
    content: 'QR ATTENDANCE';
    position: fixed;
    inset: auto 28px 28px auto;
    color: rgba(223,255,22,.14);
    font-family: 'Bebas Neue', sans-serif;
    font-size: clamp(4rem, 12vw, 12rem);
    letter-spacing: 8px;
    line-height: .8;
    pointer-events: none;
  }
  .card {
    position: relative;
    z-index: 1;
    width: min(460px,100%);
    background: var(--panel);
    color: var(--text);
    border: 1px solid rgba(255,255,255,.16);
    border-radius: 32px;
    padding: 34px;
    box-shadow: 0 34px 90px rgba(0,0,0,.48);
  }
  .brand {
    text-align: left;
  }
  .mark {
    margin: 0 0 16px;
    border-radius: 999px;
    background: #050505;
    color: var(--gold);
  }
  h1 {
    color: #050505;
    font-size: 2.7rem;
    letter-spacing: .5px;
    line-height: .9;
  }
  .sub,
  label,
  .hint {
    color: var(--muted);
  }
  input {
    background: #fff;
    color: #050505;
    border: 1px solid var(--border);
    border-radius: 999px;
    padding: 16px 18px;
  }
  input:focus {
    border-color: #050505;
    box-shadow: 0 0 0 5px rgba(223,255,22,.42);
  }
  button {
    background: var(--gold);
    color: #050505;
    border-radius: 999px;
    padding: 16px;
    box-shadow: 0 18px 34px rgba(223,255,22,.28);
  }
  .error {
    background: #ffe0de;
    border-color: #ffc4bf;
    color: var(--red);
    border-radius: 18px;
  }
  .hint {
    background: #f3f3ea;
    border-radius: 18px;
    padding: 12px;
  }
  .hint strong {
    color: #050505;
  }
</style>
</head>
<body>
  <div class="card">
    <div class="brand">
      <div class="mark">▦</div>
      <h1>SP Galaxy Gym</h1>
      <div class="sub">Attendance Scanner</div>
    </div>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <label>Username</label>
      <input type="text" name="username" required autofocus>
      <label>Password</label>
      <input type="password" name="password" required>
      <button type="submit">SIGN IN</button>
    </form>
    <div class="hint">Default: <strong>scanner</strong> / <strong>Scanner@123</strong></div>
  </div>
</body>
</html>
