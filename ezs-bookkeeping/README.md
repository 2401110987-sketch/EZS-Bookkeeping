# EZS Bookkeeping Services System

## Requirements
- PHP 7.4+ with MySQLi extension
- MySQL 5.7+ or MariaDB 10.3+
- Apache with mod_rewrite enabled
- XAMPP / WAMP / LAMP stack recommended

## Installation Steps

1. **Copy project** to your web server root (e.g. `htdocs/ezs-bookkeeping/`)
2. **Import database**: Run `/sql/ezs_database.sql` in phpMyAdmin or MySQL CLI
3. **Configure DB**: Edit `/config/database.php` with your MySQL credentials
4. **Set APP_URL**: Change `http://localhost/ezs-bookkeeping` to your actual URL
5. **Set permissions**: `uploads/` folder must be writable (`chmod 755`)
6. **Access the system**: `http://localhost/ezs-bookkeeping/`

## Default Credentials
| Role  | Email                         | Password   |
|-------|-------------------------------|------------|
| Admin | admin@ezsbookkeeping.com      | Admin@123  |
| Client| juan@sample.com               | Client@123 |

> **Change passwords immediately after first login!**

## File Structure
```
ezs-bookkeeping/
├── index.php              # Login & Register
├── logout.php
├── .htaccess
├── config/
│   └── database.php       # DB config + helper functions
├── includes/
│   ├── auth.php           # Session, login, registration, CSRF
│   ├── upload.php         # File upload handler
│   ├── header.php         # Shared navbar + sidebar
│   └── footer.php
├── admin/
│   ├── dashboard.php
│   ├── clients.php        # CRUD: Clients
│   ├── requests.php       # View all requests
│   ├── request_detail.php # Two-step approval
│   ├── files.php
│   ├── reports.php
│   ├── audit.php
│   └── profile.php
├── client/
│   ├── dashboard.php
│   ├── submit_request.php
│   ├── my_requests.php
│   ├── request_view.php
│   ├── upload.php
│   ├── my_files.php
│   ├── notifications.php
│   └── profile.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── uploads/
│   ├── documents/
│   └── reports/
└── sql/
    └── ezs_database.sql
```

## Security Features
- Prepared statements (MySQLi)
- CSRF token on all forms
- Password hashing (bcrypt cost 12)
- Session regeneration on login
- Rate limiting on login (5 attempts/15 min)
- File type + MIME validation
- .htaccess blocks PHP execution in uploads/
- Input sanitization with htmlspecialchars
