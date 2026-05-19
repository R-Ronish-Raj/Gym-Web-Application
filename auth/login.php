<?php
require_once __DIR__ . '/../includes/auth.php';
startSecureSession();
if (isLoggedIn()) { header('Location: ../admin/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Please try again.';
    } else {
        $result = loginAdmin($_POST['username'] ?? '', $_POST['password'] ?? '');
        if ($result['success']) {
            header('Location: ../admin/dashboard.php');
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
<title>SP Galaxy Gym – Admin Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #0a0a0f;
    --panel: #111118;
    --border: #1e1e2e;
    --gold: #f5c842;
    --gold2: #e8a800;
    --red: #e84545;
    --text: #e8e8f0;
    --muted: #6b6b8a;
    --input-bg: #0d0d15;
  }
  * { margin:0; padding:0; box-sizing:border-box; }
  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
  }
  .bg-grid {
    position: fixed; inset:0;
    background-image:
      linear-gradient(rgba(245,200,66,.04) 1px, transparent 1px),
      linear-gradient(90deg, rgba(245,200,66,.04) 1px, transparent 1px);
    background-size: 60px 60px;
    pointer-events: none;
  }
  .login-card {
    position: relative; z-index:10;
    width: 420px;
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 48px 40px;
    box-shadow: 0 40px 80px rgba(0,0,0,.7), 0 0 0 1px rgba(245,200,66,.05);
    animation: slideUp .5s ease;
  }
  @keyframes slideUp { from { opacity:0; transform:translateY(24px); } to { opacity:1; transform:translateY(0); } }
  .logo-area { text-align:center; margin-bottom:36px; }
  .logo-icon {
    width:64px; height:64px; border-radius:16px;
    background: linear-gradient(135deg, var(--gold), var(--gold2));
    display:inline-flex; align-items:center; justify-content:center;
    font-size:28px; margin-bottom:16px;
    box-shadow: 0 8px 24px rgba(245,200,66,.3);
  }
  .gym-name {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 2rem; letter-spacing: 3px;
    color: var(--gold);
  }
  .gym-sub { font-size:.75rem; color: var(--muted); letter-spacing:2px; text-transform:uppercase; margin-top:2px; }
  .form-title { font-size:.85rem; color:var(--muted); margin-bottom:28px; text-align:center; }
  .field { margin-bottom:20px; }
  label { display:block; font-size:.78rem; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:8px; }
  input {
    width:100%; padding:13px 16px;
    background: var(--input-bg); border: 1px solid var(--border);
    border-radius:10px; color:var(--text); font-family:'DM Sans',sans-serif; font-size:.95rem;
    transition: border-color .2s, box-shadow .2s;
    outline: none;
  }
  input:focus { border-color: var(--gold); box-shadow: 0 0 0 3px rgba(245,200,66,.12); }
  .btn-login {
    width:100%; padding:14px; margin-top:8px;
    background: linear-gradient(135deg, var(--gold), var(--gold2));
    color: #0a0a0f; font-family:'DM Sans',sans-serif; font-weight:700;
    font-size:1rem; letter-spacing:1px; border:none; border-radius:10px;
    cursor:pointer; transition: transform .15s, box-shadow .15s;
    box-shadow: 0 4px 16px rgba(245,200,66,.3);
  }
  .btn-login:hover { transform:translateY(-1px); box-shadow: 0 8px 24px rgba(245,200,66,.4); }
  .btn-login:active { transform:translateY(0); }
  .error-msg {
    background: rgba(232,69,69,.12); border:1px solid rgba(232,69,69,.3);
    color: var(--red); border-radius:8px; padding:12px 16px;
    font-size:.85rem; margin-bottom:20px;
    animation: shake .3s ease;
  }
  @keyframes shake { 0%,100%{transform:translateX(0)} 25%{transform:translateX(-6px)} 75%{transform:translateX(6px)} }
  .default-creds {
    margin-top:20px; padding:12px;
    background: rgba(245,200,66,.05); border:1px solid rgba(245,200,66,.1);
    border-radius:8px; text-align:center; font-size:.78rem; color:var(--muted);
  }
  .default-creds strong { color:var(--gold); }

  /* Modern SP Galaxy login treatment */
  :root {
    --bg: #050505;
    --panel: #ffffff;
    --border: #d9d9ce;
    --gold: #dfff16;
    --gold2: #b8ff00;
    --red: #d73333;
    --text: #050505;
    --muted: #6c6c61;
    --input-bg: #ffffff;
  }
  body {
    align-items: stretch;
    justify-content: flex-end;
    overflow: auto;
    padding: 30px;
    background:
      linear-gradient(90deg, rgba(5,5,5,.58), rgba(5,5,5,.92)),
      linear-gradient(135deg, #111 0%, #050505 60%, #1e2300 100%);
  }
  body::before {
    content: 'SP GALAXY';
    position: fixed;
    left: 42px;
    top: 38px;
    color: rgba(223,255,22,.12);
    font-family: 'Bebas Neue', sans-serif;
    font-size: clamp(5rem, 14vw, 15rem);
    letter-spacing: 8px;
    line-height: .82;
    max-width: 620px;
    pointer-events: none;
  }
  body::after {
    content: 'Manage members, attendance, fees, and QR admissions from one clear command center.';
    position: fixed;
    left: 54px;
    bottom: 54px;
    width: min(460px, 42vw);
    color: rgba(255,255,255,.78);
    font-size: 1rem;
    line-height: 1.5;
    pointer-events: none;
  }
  .bg-grid {
    display: none;
  }
  .login-card {
    align-self: center;
    width: min(470px, 100%);
    margin-left: auto;
    background: var(--panel);
    color: var(--text);
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 32px;
    padding: 34px;
    box-shadow: 0 34px 90px rgba(0,0,0,.48);
  }
  .logo-area {
    text-align: left;
    margin-bottom: 28px;
  }
  .logo-icon {
    width: 58px;
    height: 58px;
    border-radius: 999px;
    background: #050505;
    color: var(--gold);
    box-shadow: none;
  }
  .gym-name {
    color: #050505;
    font-size: 2.7rem;
    letter-spacing: .5px;
    line-height: .9;
  }
  .gym-sub,
  .form-title,
  label,
  .default-creds {
    color: var(--muted);
  }
  .form-title {
    text-align: left;
    font-size: .95rem;
    margin-bottom: 24px;
  }
  input {
    background: var(--input-bg);
    color: #050505;
    border: 1px solid var(--border);
    border-radius: 999px;
    padding: 16px 18px;
  }
  input:focus {
    border-color: #050505;
    box-shadow: 0 0 0 5px rgba(223,255,22,.42);
  }
  .btn-login {
    background: var(--gold);
    color: #050505;
    border-radius: 999px;
    padding: 16px;
    box-shadow: 0 18px 34px rgba(223,255,22,.28);
  }
  .btn-login:hover {
    background: #cfff00;
    box-shadow: 0 22px 42px rgba(223,255,22,.32);
  }
  .error-msg {
    background: #ffe0de;
    border-color: #ffc4bf;
    color: var(--red);
    border-radius: 18px;
  }
  .default-creds {
    background: #f3f3ea;
    border-color: #e4e4d8;
    border-radius: 18px;
  }
  .default-creds strong {
    color: #050505;
  }
  @media (max-width: 820px) {
    body {
      display: grid;
      place-items: center;
      padding: 18px;
    }
    body::before,
    body::after {
      display: none;
    }
    .login-card {
      margin: 0;
    }
  }
</style>
</head>
<body>
<div class="bg-grid"></div>
<div class="login-card">
  <div class="logo-area">
    <div class="logo-icon"><img src="../assets/icons/badge-check.png" alt="" style="width:24px;height:24px;object-fit:contain;"></div>
    <div class="gym-name">SP Galaxy Gym</div>
    <div class="gym-sub">Admin Portal</div>
  </div>
  <p class="form-title">Sign in to your account</p>
  <?php if ($error): ?><div class="error-msg">! <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="POST" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <div class="field">
      <label>Username</label>
      <input type="text" name="username" placeholder="Enter username" required autofocus>
    </div>
    <div class="field">
      <label>Password</label>
      <input type="password" name="password" placeholder="Enter password" required>
    </div>
    <button type="submit" class="btn-login">SIGN IN →</button>
  </form>
  <div class="default-creds">
    Default: <strong>admin</strong> / <strong>Admin@123</strong>
  </div>
</div>
</body>
</html>
