# SP Galaxy Gym Management System

A complete web-based gym management application built with PHP, MySQL, HTML5, CSS3, and JavaScript.

---

## 🚀 Features

- **Admin Authentication** — Secure login with PHP sessions, CSRF protection, and password hashing
- **Dashboard** — Live stats: total members, today's admissions, monthly admissions, active members
- **Auto Member ID** — Format: `SP + MonthCode + Day + YearCode` (e.g., `SPMY0626`)
- **QR Code Generation** — Client-side QR code via QRCode.js; saved as PNG on server
- **Member CRUD** — Add, view, edit, delete members with confirmation
- **Attendance** — Daily table with member photo, ID, name, in time, out time, and absent marking after 10 PM
- **Scanner Portal** — Separate QR camera login for automatic in/out attendance marking
- **Manual Fees** — Members list fee status with manual paid/unpaid update and monthly due date
- **Photo Upload** — Upload and preview member photos before submission
- **Search & Pagination** — Search by name, member ID, or phone; paginated results
- **Responsive Design** — Mobile-friendly dark-themed admin portal

---

## 📁 Project Structure

```
sp-galaxy-gym/
├── index.php               # Root redirect
├── admin/
│   ├── dashboard.php       # Main dashboard
│   ├── add_member.php      # New member admission + QR
│   ├── members.php         # Members list with search/delete
│   ├── attendance.php      # Daily attendance table
│   ├── view_member.php     # Member detail page
│   └── edit_member.php     # Edit member
├── scanner/
│   ├── login.php           # Scanner portal login
│   ├── index.php           # Camera QR scanner
│   ├── scan.php            # Attendance scan endpoint
│   └── logout.php          # Scanner logout
├── auth/
│   ├── login.php           # Admin login
│   └── logout.php          # Logout handler
├── config/
│   └── database.php        # DB config + PDO singleton
├── database/
│   └── sp_galaxy_gym.sql   # Full database schema
├── includes/
│   ├── auth.php            # Session/auth helpers
│   ├── members.php         # Member functions + ID generation
│   ├── header.php          # Shared HTML header + sidebar
│   └── footer.php          # Shared HTML footer
└── uploads/
    ├── photos/             # Member photos (auto-created)
    └── qr/                 # QR code images (auto-created)
```

---

## ⚙️ Installation (XAMPP / LAMP)

### Prerequisites
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Apache with mod_rewrite

### Steps

1. **Copy project** to your web root:
   ```
   /xampp/htdocs/sp-galaxy-gym/   (Windows)
   /var/www/html/sp-galaxy-gym/   (Linux)
   ```

2. **Import database**:
   - Open phpMyAdmin → `http://localhost/phpmyadmin`
   - Click **Import** → choose `database/sp_galaxy_gym.sql`
   - Click **Go**

3. **Configure DB connection** (if needed):
   - Copy `config/database.example.php` to `config/database.php`
   - Update `DB_HOST`, `DB_USER`, `DB_PASS` for your environment

4. **Set permissions** (Linux):
   ```bash
   chmod -R 775 uploads/
   chown -R www-data:www-data uploads/
   ```

5. **Open in browser**:
   ```
   http://localhost/sp-galaxy-gym/
   ```

> If you install the project in a different folder, use that folder name instead of `sp-galaxy-gym`.

---

## 🔑 Credentials and Security

This project includes demo credentials for the database seed. For a public portfolio, do not keep default usernames or passwords in production.

- After import, update admin credentials in your database.
- Replace demo scanner credentials with a strong, unique password.
- Do not publish `config/database.php` or any real user data.

If the demo seed is used, the login page is available at:
```
http://localhost/sp-galaxy-gym/scanner/login.php
```

> Tip: Use phpMyAdmin or a SQL query to change passwords immediately after setup.
> ```sql
> UPDATE admins SET password = '$2y$12$YOUR_HASH' WHERE username = 'admin';
> ```
> Generate a hash in PHP with `password_hash('YourNewPass', PASSWORD_BCRYPT);`


---

## 🆔 Member ID Format

```
SP + MonthCode + Day(2-digit) + Year(2-digit)
```

| Month     | Code | Example (May 6, 2026) |
|-----------|------|----------------------|
| January   | JY   | SPJY0626             |
| February  | FY   | SPFY0626             |
| March     | MH   | SPMH0626             |
| April     | AL   | SPAL0626             |
| **May**   | **MY** | **SPMY0626**       |
| June      | JE   | SPJE0626             |
| July      | JY   | SPJY0626             |
| August    | AT   | SPAT0626             |
| September | SR   | SPSR0626             |
| October   | OR   | SPOR0626             |
| November  | NR   | SPNR0626             |
| December  | DR   | SPDR0626             |

Duplicate IDs on the same date get a numeric suffix: `SPMY0626`, `SPMY062602`, etc.

---

## 🔐 Security

- **Prepared Statements** — All DB queries use PDO prepared statements (SQL injection safe)
- **XSS Prevention** — All output escaped with `htmlspecialchars()`
- **CSRF Protection** — All forms include a CSRF token
- **Session Security** — HTTP-only cookies, session regeneration on login
- **Password Hashing** — bcrypt via `password_hash()` / `password_verify()`
- **File Validation** — MIME type + size checks on uploads

---

## 📦 Dependencies

- [QRCode.js](https://github.com/davidshimjs/qrcodejs) — Client-side QR generation
- [html5-qrcode](https://github.com/mebjas/html5-qrcode) — Local QR camera scanner bundle at `assets/js/html5-qrcode.min.js`
- [Google Fonts](https://fonts.google.com) — Bebas Neue + DM Sans

---

## 🛠 Troubleshooting

| Issue | Fix |
|-------|-----|
| Blank page | Enable PHP error reporting; check `config/database.php` credentials |
| Uploads failing | Ensure `uploads/` is writable; check PHP `upload_max_filesize` |
| QR not saving | Check `uploads/qr/` directory exists and is writable |
| Login fails | Verify DB imported correctly; check default credentials |

---

## 📄 License

MIT — Free for personal and commercial use.
