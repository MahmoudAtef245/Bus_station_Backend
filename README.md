# TransitHub — Backend (PHP / MySQL)

This folder contains the **complete server-side application** for the TransitHub Bus Station Management System.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Runtime | PHP 8.x |
| Database | MySQL 8.x (via `mysqli`) |
| Web Server | Apache (XAMPP recommended) |
| Notifications | Twilio WhatsApp API (optional) |
| Session Auth | PHP native sessions + bcrypt |

---

## Setup Instructions

### 1. Prerequisites
- XAMPP (or any Apache + PHP 8 + MySQL stack)
- Place this folder inside `htdocs/My_trip_backend/`

### 2. Database Setup
1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin`
3. Create a new database named **`bus_station_db`**
4. Import the SQL schema:
   - Go to the **Import** tab
   - Choose `sql/setup.sql`
   - Click **Go**

### 3. Database Credentials
Edit `config/database.php` to match your MySQL setup:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // your MySQL user
define('DB_PASS', '');           // your MySQL password
define('DB_NAME', 'bus_station_db');
```

### 4. Launch the Application
Open your browser and go to:
```
http://localhost/My_trip_backend/
```

---

## Folder Structure

```
My_trip_backend/
│
├── api/                    # JSON API endpoints (used by JS)
│   ├── book.php            # Ticket booking endpoint
│   ├── buses.php           # Bus seat data endpoint
│   ├── passengers.php      # Passenger lookup
│   ├── routes.php          # Route data
│   ├── schedules.php       # Schedule data
│   └── stations.php        # Station list
│
├── config/
│   ├── database.php        # DB connection + utility helpers (CSRF, flash, sanitize)
│   └── twilio.php          # Twilio API credentials (optional)
│
├── includes/
│   ├── auth.php            # Session management + role-based access control (RBAC)
│   ├── header.php          # Shared HTML header + navigation
│   ├── footer.php          # Shared HTML footer + main.js
│   └── notifications.php   # WhatsApp booking notification via Twilio
│
├── sql/
│   └── setup.sql           # Full database schema (DDL + sample data)
│
├── css/ & js/              # Front-end assets (shared with full app)
│
│── index.php               # Homepage + statistics dashboard
├── login.php               # Passenger login
├── register.php            # Passenger registration
├── employee_login.php      # Staff login portal
├── logout.php              # Session destruction
│
├── stations.php            # Station CRUD
├── routes.php              # Route CRUD (with multi-select stops)
├── buses.php               # Bus CRUD (Minibus / Standard / Articulated)
├── schedules.php           # Trip scheduling CRUD
├── tickets.php             # Ticket booking (seat selection + payment)
├── passengers.php          # Passenger management (Regular / VIP)
├── employees.php           # Employee management (Driver / Mechanic / Manager)
├── maintenance.php         # Maintenance record CRUD
├── payments.php            # Payment history (read-only)
│
├── dashboard_driver.php    # Driver role dashboard (trip accept/view)
├── dashboard_mechanic.php  # Mechanic role dashboard (repair overview)
│
└── .htaccess               # URL rewrite + security rules
```

---

## Role-Based Access Control

| Role | Default Dashboard | Access |
|---|---|---|
| **Manager** | `index.php` | Full access to all pages |
| **Driver** | `dashboard_driver.php` | Schedules, Routes, own trips |
| **Mechanic** | `dashboard_mechanic.php` | Maintenance records only |
| **Passenger** | `index.php` | Tickets, Schedules (public pages) |

---

## API Endpoints (used internally by `tickets.php`)

| Endpoint | Method | Returns |
|---|---|---|
| `api/schedules.php` | GET | JSON list of upcoming trips |
| `api/buses.php?trip_id=X` | GET | JSON seat availability for a trip |
| `api/passengers.php` | GET | JSON passenger list |
| `api/stations.php` | GET | JSON station list |
| `api/routes.php` | GET | JSON route list |
| `api/book.php` | POST | Ticket creation + payment + notification |

---

## Security Features

- **CSRF tokens** on all mutating forms (`csrfField()` + `validateCsrfToken()`)
- **Bcrypt password hashing** (`password_hash` / `password_verify`)
- **Prepared statements** on all database queries (no raw string interpolation)
- **`htmlspecialchars()`** on all output to prevent XSS
- **Role enforcement** via `requireViewAccess()` / `requireEmployee()` guards
- **Session fixation prevention** via `session_regenerate_id(true)` on login
- **`config/.htaccess`** blocks direct HTTP access to `database.php`

---

## Twilio WhatsApp Notifications (Optional)

To enable WhatsApp booking confirmations:
1. Create a Twilio account and get a WhatsApp sandbox number
2. Edit `config/twilio.php` with your credentials:
```php
define('TWILIO_SID', 'your_account_sid');
define('TWILIO_TOKEN', 'your_auth_token');
define('TWILIO_FROM', 'whatsapp:+14155238886');
```
3. Notifications are sent automatically after a successful booking via `includes/notifications.php`

---

*TransitHub — Backend Submission | 2026*
