<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'SP Galaxy Gym Admin') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
<style>
  :root {
    --bg:      #07070d;
    --sidebar: #0d0d16;
    --panel:   #111118;
    --panel2:  #14141e;
    --border:  #1a1a28;
    --border2: #222236;
    --gold:    #f5c842;
    --gold2:   #e8a800;
    --gold-dim:#3a2e00;
    --blue:    #4a9eff;
    --green:   #2dce89;
    --red:     #e84545;
    --orange:  #ff7c1a;
    --text:    #e4e4f0;
    --text2:   #9898b8;
    --muted:   #5a5a78;
    --sidebar-w: 260px;
    --header-h:  64px;
  }
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  html, body { height:100%; }
  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    display: flex;
    min-height: 100vh;
  }

  /* ─── SIDEBAR ─── */
  .sidebar {
    width: var(--sidebar-w);
    background: var(--sidebar);
    border-right: 1px solid var(--border);
    display: flex; flex-direction:column;
    position: fixed; top:0; left:0; bottom:0;
    z-index:100; transition: transform .3s ease;
  }
  .sidebar-logo {
    padding: 24px 20px;
    border-bottom: 1px solid var(--border);
    display:flex; align-items:center; gap:12px;
  }
  .logo-badge {
    width:40px; height:40px; border-radius:10px;
    background: linear-gradient(135deg, var(--gold), var(--gold2));
    display:flex; align-items:center; justify-content:center;
    font-size:18px; flex-shrink:0;
    box-shadow: 0 4px 12px rgba(245,200,66,.25);
  }
  .logo-text { font-family:'Bebas Neue'; font-size:1.2rem; letter-spacing:2px; color:var(--gold); line-height:1.1; }
  .logo-sub  { font-size:.65rem; color:var(--muted); letter-spacing:1.5px; text-transform:uppercase; }

  .nav-section { padding:20px 12px 8px; }
  .nav-section-label { font-size:.65rem; font-weight:600; color:var(--muted); letter-spacing:2px; text-transform:uppercase; padding:0 8px; margin-bottom:6px; }
  .nav-item {
    display:flex; align-items:center; gap:10px;
    padding:10px 12px; border-radius:10px;
    color:var(--text2); text-decoration:none;
    font-size:.875rem; font-weight:500;
    transition: all .2s; margin-bottom:2px;
  }
  .nav-item:hover { background:var(--border); color:var(--text); }
  .nav-item.active { background: rgba(245,200,66,.1); color:var(--gold); border-left:3px solid var(--gold); padding-left:9px; }
  .nav-icon { font-size:1rem; width:20px; text-align:center; }
  .nav-badge {
    margin-left:auto; background:var(--gold); color:#0a0a0f;
    font-size:.65rem; font-weight:700; padding:2px 7px; border-radius:20px;
  }

  .sidebar-footer {
    margin-top:auto; padding:16px 12px;
    border-top:1px solid var(--border);
  }
  .admin-info { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:10px; }
  .admin-avatar {
    width:34px; height:34px; border-radius:8px;
    background: linear-gradient(135deg, var(--gold), var(--gold2));
    display:flex; align-items:center; justify-content:center;
    font-size:.9rem; font-weight:700; color:#0a0a0f;
    flex-shrink:0;
  }
  .admin-name  { font-size:.82rem; font-weight:600; }
  .admin-role  { font-size:.7rem; color:var(--muted); }
  .logout-btn {
    display:flex; align-items:center; gap:8px;
    padding:9px 12px; border-radius:8px; margin-top:4px;
    color:var(--red); text-decoration:none; font-size:.82rem; font-weight:500;
    transition: background .2s;
  }
  .logout-btn:hover { background: rgba(232,69,69,.1); }

  /* ─── MAIN LAYOUT ─── */
  .main-wrap {
    flex:1; margin-left:var(--sidebar-w);
    display:flex; flex-direction:column; min-height:100vh;
  }
  .topbar {
    height:var(--header-h); background:var(--panel);
    border-bottom:1px solid var(--border);
    display:flex; align-items:center; padding:0 28px;
    position:sticky; top:0; z-index:50;
    gap:16px;
  }
  .hamburger {
    display:none; background:none; border:none; color:var(--text);
    font-size:1.4rem; cursor:pointer; padding:4px;
  }
  .topbar-title { font-family:'Bebas Neue'; font-size:1.4rem; letter-spacing:2px; color:var(--text); }
  .topbar-right { margin-left:auto; display:flex; align-items:center; gap:12px; }
  .topbar-date  { font-size:.78rem; color:var(--muted); }

  .main-content { flex:1; padding:28px; }

  /* ─── CARDS ─── */
  .stat-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:16px; margin-bottom:28px; }
  .stat-card {
    background:var(--panel); border:1px solid var(--border); border-radius:14px;
    padding:20px 22px; position:relative; overflow:hidden;
    transition: transform .2s, border-color .2s;
  }
  .stat-card:hover { transform:translateY(-2px); border-color:var(--border2); }
  .stat-card::before {
    content:''; position:absolute; top:0; left:0; right:0; height:3px;
  }
  .stat-card.gold::before  { background:linear-gradient(90deg,var(--gold),var(--gold2)); }
  .stat-card.blue::before  { background:linear-gradient(90deg,#4a9eff,#0066cc); }
  .stat-card.green::before { background:linear-gradient(90deg,var(--green),#00b070); }
  .stat-card.red::before   { background:linear-gradient(90deg,var(--orange),var(--red)); }
  .stat-icon { font-size:2rem; margin-bottom:12px; }
  .stat-value { font-family:'Bebas Neue'; font-size:2.4rem; letter-spacing:1px; line-height:1; }
  .stat-label { font-size:.75rem; color:var(--muted); text-transform:uppercase; letter-spacing:1px; margin-top:4px; }

  /* ─── PANELS ─── */
  .panel {
    background:var(--panel); border:1px solid var(--border); border-radius:14px;
    overflow:hidden; margin-bottom:24px;
  }
  .panel-header {
    padding:18px 22px; border-bottom:1px solid var(--border);
    display:flex; align-items:center; justify-content:space-between;
  }
  .panel-title { font-size:1rem; font-weight:600; }
  .panel-body  { padding:22px; }

  /* ─── TABLE ─── */
  .data-table { width:100%; border-collapse:collapse; font-size:.875rem; }
  .data-table th {
    text-align:left; padding:11px 14px;
    font-size:.7rem; font-weight:600; color:var(--muted);
    text-transform:uppercase; letter-spacing:1px;
    border-bottom:1px solid var(--border); background:var(--panel2);
  }
  .data-table td {
    padding:13px 14px; border-bottom:1px solid var(--border);
    vertical-align:middle;
  }
  .data-table tr:last-child td { border-bottom:none; }
  .data-table tr:hover td { background: rgba(255,255,255,.02); }
  .member-thumb {
    width:38px; height:38px; border-radius:8px; object-fit:cover;
    border:2px solid var(--border2);
    background:var(--border);
  }
  .member-thumb-placeholder {
    width:38px; height:38px; border-radius:8px;
    background:linear-gradient(135deg,var(--gold-dim),#1a1a00);
    display:flex; align-items:center; justify-content:center;
    font-size:1.1rem; border:2px solid var(--border2);
  }
  .member-id-badge {
    font-family:monospace; font-size:.78rem;
    background:var(--gold-dim); color:var(--gold);
    padding:3px 8px; border-radius:5px; font-weight:600;
  }
  .status-badge {
    display:inline-block; font-size:.7rem; font-weight:700;
    padding:3px 10px; border-radius:20px; text-transform:uppercase; letter-spacing:.5px;
  }
  .status-active   { background:rgba(45,206,137,.12); color:var(--green); }
  .status-inactive { background:rgba(90,90,120,.15);  color:var(--text2); }
  .status-expired  { background:rgba(232,69,69,.12);  color:var(--red); }

  /* ─── BUTTONS ─── */
  .btn {
    display:inline-flex; align-items:center; gap:6px;
    padding:8px 16px; border-radius:8px; font-family:'DM Sans';
    font-size:.82rem; font-weight:600; cursor:pointer;
    border:none; transition: all .2s; text-decoration:none;
  }
  .btn-primary { background:linear-gradient(135deg,var(--gold),var(--gold2)); color:#0a0a0f; box-shadow:0 3px 12px rgba(245,200,66,.25); }
  .btn-primary:hover { box-shadow:0 6px 20px rgba(245,200,66,.4); transform:translateY(-1px); }
  .btn-ghost   { background:transparent; color:var(--text2); border:1px solid var(--border2); }
  .btn-ghost:hover { background:var(--border); color:var(--text); }
  .btn-danger  { background:rgba(232,69,69,.12); color:var(--red); border:1px solid rgba(232,69,69,.2); }
  .btn-danger:hover { background:rgba(232,69,69,.22); }
  .btn-sm { padding:5px 11px; font-size:.78rem; }
  .btn-icon { padding:6px; border-radius:7px; }

  /* ─── FORM ─── */
  .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
  .form-group { display:flex; flex-direction:column; gap:6px; }
  .form-group.full { grid-column:1/-1; }
  .form-label { font-size:.75rem; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:1px; }
  .form-input, .form-select, .form-textarea {
    background:var(--bg); border:1px solid var(--border2);
    border-radius:9px; padding:11px 14px; color:var(--text);
    font-family:'DM Sans'; font-size:.9rem; outline:none; width:100%;
    transition: border-color .2s, box-shadow .2s;
  }
  .form-input:focus, .form-select:focus, .form-textarea:focus {
    border-color:var(--gold); box-shadow:0 0 0 3px rgba(245,200,66,.1);
  }
  .form-input.error { border-color:var(--red); }
  .form-error { font-size:.75rem; color:var(--red); margin-top:2px; }
  .form-select option { background:var(--panel); }

  /* ─── TOAST ─── */
  #toast-container { position:fixed; top:20px; right:20px; z-index:9999; display:flex; flex-direction:column; gap:10px; }
  .toast {
    background:var(--panel2); border:1px solid var(--border2);
    border-radius:10px; padding:14px 18px;
    display:flex; align-items:center; gap:10px;
    min-width:280px; max-width:360px;
    box-shadow:0 8px 24px rgba(0,0,0,.5);
    animation: toastIn .3s ease;
  }
  @keyframes toastIn { from{opacity:0;transform:translateX(20px)} to{opacity:1;transform:none} }
  .toast.success { border-left:3px solid var(--green); }
  .toast.error   { border-left:3px solid var(--red); }
  .toast.info    { border-left:3px solid var(--blue); }
  .toast-icon { font-size:1.1rem; }
  .toast-msg  { font-size:.85rem; flex:1; }

  /* ─── MODAL ─── */
  .modal-overlay {
    display:none; position:fixed; inset:0;
    background:rgba(0,0,0,.75); backdrop-filter:blur(4px);
    z-index:200; align-items:center; justify-content:center;
  }
  .modal-overlay.active { display:flex; }
  .modal {
    background:var(--panel); border:1px solid var(--border2);
    border-radius:16px; padding:32px;
    width:90%; max-width:500px;
    box-shadow:0 40px 80px rgba(0,0,0,.8);
    animation: modalIn .25s ease;
  }
  @keyframes modalIn { from{opacity:0;transform:scale(.95)} to{opacity:1;transform:none} }
  .modal-title { font-size:1.2rem; font-weight:700; margin-bottom:16px; }
  .modal-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:24px; }

  /* ─── SEARCH BAR ─── */
  .search-wrap { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
  .search-input-wrap { position:relative; flex:1; min-width:200px; }
  .search-input-wrap input { padding-left:38px; }
  .search-icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:.9rem; }

  /* ─── PAGINATION ─── */
  .pagination { display:flex; gap:6px; align-items:center; justify-content:flex-end; padding:16px 22px 0; }
  .page-btn {
    padding:6px 11px; border-radius:7px; border:1px solid var(--border2);
    background:transparent; color:var(--text2); cursor:pointer; font-size:.8rem; font-family:'DM Sans';
    transition: all .2s;
  }
  .page-btn:hover { background:var(--border); color:var(--text); }
  .page-btn.active { background:var(--gold); color:#0a0a0f; border-color:var(--gold); font-weight:700; }

  /* ─── QR PREVIEW ─── */
  .qr-img { width:80px; height:80px; border-radius:8px; border:1px solid var(--border2); object-fit:contain; background:white; }

  /* ─── RESPONSIVE ─── */
  @media (max-width:768px) {
    .sidebar { transform:translateX(-100%); }
    .sidebar.open { transform:translateX(0); }
    .main-wrap { margin-left:0; }
    .hamburger { display:block; }
    .form-grid { grid-template-columns:1fr; }
    .stat-grid { grid-template-columns:1fr 1fr; }
  }
  @media (max-width:480px) {
    .stat-grid { grid-template-columns:1fr; }
    .main-content { padding:16px; }
  }

  /* ─── LOADING ─── */
  .spinner {
    display:inline-block; width:18px; height:18px;
    border:2px solid rgba(255,255,255,.2);
    border-top-color:var(--gold);
    border-radius:50%; animation:spin .7s linear infinite;
  }
  @keyframes spin { to{transform:rotate(360deg)} }

  /* Modern black / white / yellow interface */
  :root {
    --bg: #050505;
    --sidebar: #050505;
    --panel: #ffffff;
    --panel2: #f4f4ef;
    --border: #1d1d1a;
    --border2: #d8d8ce;
    --gold: #dfff16;
    --member-id-color: #a8c300;
    --gold2: #b8ff00;
    --gold-dim: #efffb8;
    --blue: #2f2f2a;
    --green: #15b86a;
    --red: #d73333;
    --orange: #ffb21a;
    --text: #0a0a08;
    --text2: #3b3b35;
    --muted: #737368;
    --sidebar-w: 280px;
    --header-h: 76px;
  }

  body {
    background:
      linear-gradient(135deg, #111 0%, #050505 58%, #151900 100%);
    color: var(--text);
  }

  .sidebar {
    background: #050505;
    border-right: 1px solid rgba(255,255,255,.14);
    padding: 12px;
  }
  .sidebar-logo {
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 24px;
    background: linear-gradient(145deg, #151513, #070707);
    margin-bottom: 10px;
  }
  .logo-badge,
  .admin-avatar {
    border-radius: 999px;
    background: linear-gradient(135deg, var(--gold), var(--gold2));
    color: #050505;
    box-shadow: 0 12px 32px rgba(223,255,22,.22);
  }
  .logo-text {
    color: #f6ffd2;
    font-size: 1.45rem;
    letter-spacing: 1px;
  }
  .logo-sub,
  .nav-section-label,
  .admin-role {
    color: rgba(255,255,255,.48);
  }
  .nav-item {
    color: rgba(255,255,255,.72);
    border: 1px solid transparent;
    border-radius: 999px;
    padding: 12px 14px;
    margin-bottom: 7px;
  }
  .nav-item:hover {
    background: rgba(255,255,255,.08);
    color: #fff;
  }
  .nav-item.active {
    background: var(--gold);
    border-left: 0;
    color: #050505;
    padding-left: 14px;
    box-shadow: 0 14px 30px rgba(223,255,22,.18);
  }
  .nav-badge {
    background: #fff;
    color: #050505;
  }
  .sidebar-footer {
    border-top: 1px solid rgba(255,255,255,.12);
  }
  .admin-info {
    background: rgba(255,255,255,.06);
    color: #fff;
  }
  .logout-btn {
    color: #fff;
    border: 1px solid rgba(255,255,255,.14);
    border-radius: 999px;
  }

  .main-wrap {
    background: #f4f4ee;
    min-width: 0;
  }
  .topbar {
    height: var(--header-h);
    background: rgba(244,244,238,.92);
    border-bottom: 1px solid rgba(5,5,5,.08);
    backdrop-filter: blur(18px);
    padding: 0 32px;
  }
  .topbar-title {
    color: #050505;
    font-size: 2rem;
    letter-spacing: .5px;
  }
  .topbar-title::after {
    content: '';
    display: inline-block;
    width: 12px;
    height: 12px;
    margin-left: 12px;
    border-radius: 999px;
    background: #deff11;
    box-shadow: 0 0 0 6px rgb(223 255 22 / 33%);
    vertical-align: middle;
  }
  .topbar-date {
    color: var(--muted);
    background: #fff;
    border: 1px solid var(--border2);
    border-radius: 999px;
    padding: 8px 12px;
    font-weight: 700;
  }
  .main-content {
    padding: 32px;
    min-width: 0;
  }

  .stat-grid {
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
  }
  .stat-card,
  .panel,
  .modal {
    background: #fff;
    border: 1px solid rgba(5,5,5,.08);
    border-radius: 24px;
    box-shadow: 0 18px 44px rgba(5,5,5,.08);
  }
  .stat-card {
    min-height: 150px;
    padding: 24px;
  }
  .stat-card::before {
    height: 100%;
    width: 8px;
    right: auto;
    background: var(--gold) !important;
  }
  .stat-card:hover {
    border-color: rgba(5,5,5,.16);
    transform: translateY(-4px);
  }
  .stat-icon {
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 999px;
    background: #ffffff00;
    color: var(--gold);
    font-size: 1.35rem;
  }
  .stat-value {
    color: #050505;
    font-size: 3rem;
  }
  .stat-label,
  .form-label,
  .data-table th {
    color: var(--muted);
    letter-spacing: .7px;
  }

  .panel {
    overflow: hidden;
  }
  .panel-header {
    background: #fff;
    border-bottom: 1px solid rgba(5,5,5,.08);
    padding: 20px 24px;
  }
  .panel-title {
    color: #050505;
    font-size: 1.05rem;
    font-weight: 900;
  }
  .panel-body {
    padding: 24px;
  }
  .content-narrow {
    width: min(100%, 980px);
    margin: 0 auto;
  }
  .content-wide {
    width: min(100%, 1180px);
    margin: 0 auto;
  }
  .ui-icon {
    width: 1.08em;
    height: 1.08em;
    object-fit: contain;
    flex: 0 0 auto;
    vertical-align: -0.16em;
  }
  .nav-icon .ui-icon,
  .stat-icon .ui-icon {
    width: 100%;
    height: 100%;
  }
  .btn .ui-icon {
    width: 18px;
    height: 18px;
  }

  .data-table {
    color: #141411;
    border-collapse: separate;
    border-spacing: 0;
  }
  .data-table th {
    background: #050505;
    color: #f9ffe2;
    border-bottom: 0;
    padding: 14px 16px;
  }
  .data-table th:first-child {
    border-top-left-radius: 16px;
  }
  .data-table th:last-child {
    border-top-right-radius: 16px;
  }
  .data-table td {
    border-bottom: 1px solid rgba(5,5,5,.08);
    padding: 15px 16px;
  }
  .data-table tr:hover td {
    background: #f8ffd8;
  }

  .member-thumb,
  .member-thumb-placeholder,
  .qr-img {
    border-color: #050505;
    border-radius: 14px;
  }
  .member-thumb-placeholder {
    background: #f1ffc2;
    color: #050505;
  }
  .member-id-badge {
    background: #050505;
    color: var(--member-id-color);
    border-radius: 999px;
    padding: 5px 10px;
  }
  .member-id-inline,
  .member-id-display {
    color: #8da400 !important;
    font-family: monospace;
  }
  .detail-field-card {
    background: #050505;
    border: 1px solid rgba(5,5,5,.12);
    border-radius: 14px;
    padding: 16px;
    min-width: 0;
  }
  .detail-field-card .detail-label {
    color: rgba(255,255,255,.66);
    font-size: .72rem;
    margin-bottom: 6px;
  }
  .detail-field-card .detail-value {
    color: #ffffff;
    font-size: .94rem;
    font-weight: 700;
    overflow-wrap: anywhere;
    line-height: 1.45;
  }
  .notes-cell {
    min-width: 220px;
    max-width: 360px;
    white-space: normal;
    overflow-wrap: anywhere;
    line-height: 1.45;
  }
  .fee-editor {
    background: #f7f7ee;
    border: 1px solid rgba(5,5,5,.1);
    border-radius: 18px;
    padding: 18px;
    gap: 18px;
  }
  .fee-editor-grid {
    display: grid;
    grid-template-columns: minmax(180px, .8fr) minmax(220px, 1fr);
    gap: 12px;
    align-items: center;
    margin-top: 8px;
  }
  .fee-current,
  .status-line {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    color: var(--text2);
    font-size: .86rem;
  }
  .field-help {
    color: var(--muted);
    font-size: .78rem;
    line-height: 1.4;
  }
  .status-badge {
    border-radius: 999px;
    padding: 5px 11px;
  }
  .status-active {
    background: #d1ffad;
    color: #007838;
  }
  .status-inactive {
    background: #ededdf;
    color: #5c5c51;
  }
  .status-expired {
    background: #ffe0de;
    color: #a92724;
  }

  .btn,
  .page-btn {
    border-radius: 999px;
    min-height: 38px;
    font-weight: 900;
  }
  .btn-primary {
    background: var(--gold);
    color: #050505;
    box-shadow: 0 14px 26px rgba(223,255,22,.22);
  }
  .btn-primary:hover {
    background: #cfff00;
    box-shadow: 0 18px 34px rgba(223,255,22,.28);
  }
  .btn-ghost {
    background: #fff;
    color: #050505;
    border: 1px solid rgba(5,5,5,.14);
  }
  .btn-ghost:hover {
    background: #adadad;
    color: #fff;
  }
  .btn-danger {
    background: #ffcbcb;
    color: #fff;
    
  }

  .form-input,
  .form-select,
  .form-textarea {
    background: #fff;
    border: 1px solid rgba(5,5,5,.16);
    border-radius: 16px;
    color: #050505;
    padding: 13px 15px;
  }
  .form-input:focus,
  .form-select:focus,
  .form-textarea:focus {
    border-color: #050505;
    box-shadow: 0 0 0 4px rgba(223,255,22,.42);
  }
  .search-input-wrap input {
    padding-left: 42px;
  }
  .search-icon {
    color: #050505;
  }
  .page-btn {
    background: #fff;
    color: #050505;
    text-decoration: none;
  }
  .page-btn.active {
    background: #050505;
    color: var(--gold);
    border-color: #050505;
  }

  .modal-overlay {
    background: rgba(5,5,5,.72);
    backdrop-filter: blur(10px);
  }
  .modal-title {
    color: #050505;
    font-weight: 900;
  }
  .toast {
    background: #050505;
    color: #fff;
    border-color: rgba(255,255,255,.14);
    border-radius: 18px;
  }
  .spinner {
    border-color: rgba(5,5,5,.18);
    border-top-color: #050505;
  }

  @media (max-width:768px) {
    .sidebar {
      padding: 10px;
    }
    .main-content {
      padding: 18px;
    }
    .topbar {
      padding: 0 18px;
    }
    .topbar-title {
      font-size: 1.55rem;
    }
    .topbar-right {
      display: none;
    }
    .panel-header,
    .modal-actions {
      align-items: stretch;
      flex-direction: column;
    }
    .search-wrap,
    .search-input-wrap,
    .search-wrap .form-select,
    .search-wrap .btn {
      width: 100% !important;
    }
    .data-table {
      min-width: 720px;
    }
    .fee-editor-grid {
      grid-template-columns: 1fr;
    }
    .modal {
      padding: 22px;
      width: calc(100vw - 24px);
      max-height: calc(100vh - 24px);
      overflow: auto;
    }
    .btn {
      justify-content: center;
      min-width: 0;
    }
    #toast-container {
      left: 12px;
      right: 12px;
      top: 12px;
    }
    .toast {
      min-width: 0;
      max-width: none;
      width: 100%;
    }
  }
  @media (max-width:480px) {
    .topbar {
      min-width: 0;
    }
    .panel,
    .stat-card,
    .modal {
      border-radius: 18px;
    }
    .panel-body {
      padding: 18px;
    }
    .stat-value {
      font-size: 2.45rem;
    }
  }
  @media (min-width:1440px) {
    .main-content {
      padding: 42px;
    }
    .stat-grid {
      grid-template-columns: repeat(4, minmax(220px, 1fr));
    }
  }
  @media (min-width:1900px) {
    .main-content {
      max-width: 1800px;
      width: 100%;
      margin: 0 auto;
    }
  }
</style>
</head>
<body>
<div id="toast-container"></div>

<!-- Sidebar Overlay -->
<div id="sidebar-overlay" onclick="closeSidebar()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:99;"></div>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-badge"><img class="ui-icon" src="../assets/icons/badge-check.png" alt=""></div>
    <div>
      <div class="logo-text">SP Galaxy</div>
      <div class="logo-sub">Gym Admin</div>
    </div>
  </div>

  <div class="nav-section">
    <div class="nav-section-label">Main</div>
    <a href="../admin/dashboard.php" class="nav-item <?= ($activePage??'')==='dashboard'?'active':'' ?>">
      <span class="nav-icon"><img class="ui-icon" src="../assets/icons/dashboard-panel.png" alt=""></span> Dashboard
    </a>
    <a href="../admin/add_member.php" class="nav-item <?= ($activePage??'')==='add_member'?'active':'' ?>">
      <span class="nav-icon"><img class="ui-icon" src="../assets/icons/plus.png" alt=""></span> Add Member
    </a>
    <a href="../admin/members.php" class="nav-item <?= ($activePage??'')==='members'?'active':'' ?>">
      <span class="nav-icon"><img class="ui-icon" src="../assets/icons/users-alt.png" alt=""></span> Members List
    </a>
    <a href="../admin/attendance.php" class="nav-item <?= ($activePage??'')==='attendance'?'active':'' ?>">
      <span class="nav-icon"><img class="ui-icon" src="../assets/icons/task-checklist.png" alt=""></span> Attendance
    </a>
  </div>

  <div class="sidebar-footer">
    <div class="admin-info">
      <div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin_name']??'A',0,1)) ?></div>
      <div>
        <div class="admin-name"><?= htmlspecialchars($_SESSION['admin_name']??'Admin') ?></div>
        <div class="admin-role">Administrator</div>
      </div>
    </div>
    <a href="../auth/logout.php" class="logout-btn"><img class="ui-icon" src="../assets/icons/cross-small.png" alt=""> Sign Out</a>
  </div>
</aside>

<div class="main-wrap">
  <header class="topbar">
    <button class="hamburger" onclick="toggleSidebar()">☰</button>
    <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></div>
    <div class="topbar-right">
      <span class="topbar-date" id="topbar-date"></span>
    </div>
  </header>
  <main class="main-content">
<script>
  // Topbar date
  document.getElementById('topbar-date').textContent = new Date().toLocaleDateString('en-IN',{weekday:'short',day:'numeric',month:'short',year:'numeric'});

  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebar-overlay').style.display = document.getElementById('sidebar').classList.contains('open') ? 'block' : 'none';
  }
  function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebar-overlay').style.display = 'none';
  }

  function showToast(msg, type='info', duration=4000) {
    const icons = {
      success: '<img class="ui-icon" src="../assets/icons/badge-check.png" alt="">',
      error: '<img class="ui-icon" src="../assets/icons/cross-small.png" alt="">',
      info: '<img class="ui-icon" src="../assets/icons/pending.png" alt="">'
    };
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = `<span class="toast-icon">${icons[type]||icons.info}</span><span class="toast-msg">${msg}</span>`;
    document.getElementById('toast-container').appendChild(t);
    setTimeout(() => { t.style.opacity='0'; t.style.transition='opacity .3s'; setTimeout(()=>t.remove(),300); }, duration);
  }
</script>
