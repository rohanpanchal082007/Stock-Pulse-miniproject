# StockPulse IMS — Inventory Management System

**Course:** BT504(A) – Internet & Web Technology (IWT)  
**Class:** CS-4 (III Year)  
**Topic:** Inventory Management (`Items`, `Add Stock`, `Stock Out`, `Suppliers`, `Reports`)

---

## Project Structure

```text
d:\IWT\
├── config/
│   └── db.php                 # MySQLi database connection & HTML escaping helper
├── includes/
│   ├── auth.php               # PHP Sessions, login guard, flash alerts, file-handling logger
│   ├── header.php             # Shared HTML5 header, responsive nav, cookie tracking
│   └── footer.php             # Shared footer + JS bundle
├── assets/
│   ├── css/style.css          # Responsive layout, cards, forms, tables, print styles
│   └── js/main.js             # Client-side validation, DOM events, live search, stock preview
├── storage/
│   ├── activity_log.txt       # Audit log written via PHP file handling
│   └── contact_messages.txt   # Archived contact form inquiries via PHP file handling
├── database.sql               # MySQL schema (5 related tables) + seed data
├── index.php                  # Mandatory: Home Page + Live Overview
├── login.php                  # Mandatory: Login Page (Session + Remember Me Cookie)
├── register.php               # Mandatory: Registration Page (Validation + password_hash)
├── logout.php                 # Session Logout Handler
├── about.php                  # Mandatory: About Us & Contact Us Page (DB + File Handling)
├── items.php                  # Inventory Items (Full CRUD + Live Search/Category Filter)
├── add_stock.php              # Stock In (Transactional quantity increment + History)
├── stock_out.php              # Stock Out (Availability check + Transactional deduction)
├── suppliers.php              # Suppliers Directory (Full CRUD)
├── reports.php                # Valuation, Low-Stock Alerts, Ledger Filter, Audit Log Viewer
└── export_report.php          # Downloadable CSV Reports via PHP fputcsv()
```

---

## Requirements Mapping

1. **Mandatory Common Web Pages:**
   - **Home Page:** `index.php`
   - **Login Page:** `login.php`
   - **Registration Page:** `register.php`
   - **About Us / Contact Us Page:** `about.php`
2. **HTML & CSS:**
   - Consistent, responsive grid/flex layout with sticky navigation bar, mobile hamburger menu, styled forms, badges, and tables across all pages (`assets/css/style.css`).
3. **JavaScript (`assets/js/main.js`):**
   - Client-side validation for login, registration, contact, items, suppliers, add stock, and stock out forms.
   - DOM events: mobile nav toggle, compact-mode toggle, live table search/category filtering, dynamic stock level preview, delete confirmation dialogs, and alert auto-dismiss.
4. **PHP:**
   - **Sessions:** `login.php`, `register.php`, `logout.php`, `includes/auth.php` (`require_login()`, `session_regenerate_id()`).
   - **Cookies:** Remember Username (`remember_user`), Compact View toggle (`compact_mode`), and Last Visit timestamp (`last_visit`).
   - **File Handling:** Activity audit log (`storage/activity_log.txt` using `fopen`/`fwrite`/`fclose`/`file`), Contact Us archive (`storage/contact_messages.txt`), and CSV report export (`export_report.php` using `fputcsv`).
5. **MySQL (`database.sql`):**
   - **5 Related Tables:** `users`, `suppliers`, `items` (FK -> `suppliers`), `stock_transactions` (FKs -> `items`, `users`, `suppliers`), and `contact_messages`.
   - **Full CRUD:** Create, Read, Update, Delete implemented across `items.php` and `suppliers.php`, plus transactional Stock In/Out records in `add_stock.php`, `stock_out.php`, and `reports.php`.

---

## How to Run (XAMPP / WAMP / Laragon)

1. Copy or point your web server document root to `d:\IWT` (e.g., place folder in `C:\xampp\htdocs\iwt` or configure an Apache VirtualHost / PHP built-in server).
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), create or import `database.sql` (it creates `inventory_db` and inserts sample suppliers, items, transactions, and demo users).
4. If your MySQL credentials differ from `root` with an empty password, update `config/db.php`.
5. Open `http://localhost/iwt/` (or `http://localhost:8000/` if using `php -S localhost:8000`).
6. **Demo Login:**
   - **Username:** `admin` (or `staff`)
   - **Password:** `Admin@123`
   - Or register a brand-new user on `register.php`.

