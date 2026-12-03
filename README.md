# 🎓 Campus ESAMP (Campus ESAMP)

## Quick Setup Guide

### Requirements
- PHP 7.4+
- MySQL 5.7+ / MariaDB
- Apache / XAMPP / WAMP / Laragon

---

## Installation Steps

### 1. Copy Project
Place the `college_ems` folder inside your web root:
- **XAMPP**: `C:/xampp/htdocs/college_ems`
- **WAMP**: `C:/wamp64/www/college_ems`
- **Laragon**: `C:/laragon/www/college_ems`
- **Linux**: `/var/www/html/college_ems`

### 2. Import Database
1. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Create a new database named `college_ems`
3. Click **Import** → choose `database.sql` → click **Go**

### 3. Configure Database
Open `includes/dbconnect.php` and update if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL username
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'college_ems');
define('BASE_URL', 'http://localhost/college_ems');
```

### 4. Set Folder Permissions
Make sure these folders are writable:
- `uploads/posters/`
- `uploads/certificates/`
- `uploads/results/`

### 5. Open in Browser
Visit: `http://localhost/college_ems`

---

## Demo Login Accounts
| Role | Email | Password |
|------|-------|----------|
| Admin | admin@college.edu | password |
| Faculty | faculty@college.edu | password |
| Organizer | organizer@college.edu | password |
| Participant | participant@college.edu | password |

---

## Features Included

### Roles
- **Admin** — Full control, user approvals, analytics
- **Faculty Coordinator** — Approve events, monitor registrations
- **Organizer** — Create/manage events, mark attendance, upload results
- **Participant** — Browse/register for events, entry passes, certificates
- **Judge** — Assigned to events (extensible)

### Modules
- ✅ Authentication (login, register, role-based)
- ✅ Admin Dashboard with analytics
- ✅ Event creation & management
- ✅ Participant registration & entry passes
- ✅ Attendance management
- ✅ Results & certificates
- ✅ Payment tracking
- ✅ Announcements & notifications
- ✅ Feedback & ratings
- ✅ CSV export reports
- ✅ Faculty event approval workflow
- ✅ Volunteer management

---

## File Structure
```
college_ems/
├── index.php           - Homepage
├── login.php           - Login
├── register.php        - Registration
├── events.php          - Browse events
├── event_detail.php    - Event details + registration
├── notifications.php   - Notifications
├── database.sql        - Full database schema + seed data
├── includes/
│   ├── dbconnect.php   - DB connection + helper functions
│   ├── header.php      - Common header/navbar
│   └── footer.php      - Common footer
├── admin/              - Admin panel pages
├── organizer/          - Organizer panel pages
├── participant/        - Participant panel pages
├── faculty/            - Faculty panel pages
├── images/             - 15 event images
└── uploads/            - User uploaded files
    ├── posters/
    ├── certificates/
    └── results/
```

---

Built with PHP, MySQL, Font Awesome & Google Fonts.
