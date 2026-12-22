# TRUECARE – Online Home Cleaning Services Platform
## Setup, WampServer Configuration & Testing Guide

---

## 1. Prerequisites
- **WampServer** (Windows, Apache, MySQL/MariaDB, PHP 8.0+ recommended)
- **phpMyAdmin** (included with WampServer)
- Modern web browser (Chrome, Edge, Firefox)

---

## 2. WampServer Deployment Instructions
1. Install and start **WampServer** (wait until the system tray icon turns **green**).
2. Copy or move the entire `Truecare` project folder into your WampServer web root:
   ```text
   C:\wamp64\www\Truecare\
   ```
   *(If you use 32-bit WampServer, the path is `C:\wamp\www\Truecare\`.)*
3. Ensure Apache `mod_authz_core` is enabled (enabled by default in WampServer) so the `.htaccess` protections in `includes/`, `database/`, and `assets/uploads/` are active.

---

## 3. MySQL Database Import Instructions (phpMyAdmin)
1. Open your browser and go to:
   - `http://localhost/phpmyadmin/`
2. Sign in to phpMyAdmin:
   - Default WampServer MySQL username: `root`
   - Default WampServer MySQL password: *(blank / empty)*
   - *(Note: If you have a standalone MySQL 8.0 server on port 3306 with a custom root password, update `includes/config.php` accordingly.)*
3. Click the **Import** tab at the top.
4. Click **Choose File** and select:
   ```text
   C:\wamp64\www\Truecare\database\truecare.sql
   ```
5. Click **Import** (or **Go**).
6. Verify that the `truecare` database is created with **14 tables**:
   - `users`, `customer_profiles`, `worker_profiles`, `service_categories`, `service_subcategories`, `booking_time_slots`, `bookings`, `worker_assignments`, `payments`, `invoices`, `reviews`, `notifications`, `contact_enquiries`, `activity_logs`.
   - Seeded with **7 main categories**, **35 subcategories**, **6 time slots**, and sample users, bookings, payments, invoices, reviews, and enquiries.

---

## 4. Database Configuration (`includes/config.php`)
Open `includes/config.php` and verify your local MySQL credentials:
```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'truecare');
define('DB_USER', 'root');
define('DB_PASS', ''); // Set your MySQL password if not blank
```
`BASE_URL` is auto-detected automatically for both `http://localhost/Truecare/` and custom VirtualHosts.

---

## 5. Seeded Login Credentials
All seeded accounts use bcrypt-hashed passwords (`password`). **Change these passwords immediately in Profile / Admin after first login.**

| Role | Login URL | Email | Password |
| :--- | :--- | :--- | :--- |
| **Admin** | `http://localhost/Truecare/auth/admin-login.php` | `admin@truecare.com` | `password` |
| **Customer** | `http://localhost/Truecare/auth/login.php` | `customer@truecare.com` | `password` |
| **Worker 1** | `http://localhost/Truecare/auth/worker-login.php` | `worker1@truecare.com` | `password` |
| **Worker 2** | `http://localhost/Truecare/auth/worker-login.php` | `worker2@truecare.com` | `password` |
| **Worker 3** | `http://localhost/Truecare/auth/worker-login.php` | `worker3@truecare.com` | `password` |
| **Worker 4** | `http://localhost/Truecare/auth/worker-login.php` | `worker4@truecare.com` | `password` |

---

## 6. End-to-End Testing Checklist
Open `http://localhost/Truecare/` and verify every flow:
1. **Public Site & Catalog**:
   - Visit `index.php`, `about.php`, `services.php` (7 categories), `category-services.php` (subcategories per category), `service-details.php`, `contact.php`, `privacy-policy.php`, `terms.php`.
   - Submit an enquiry on `contact.php` and verify it appears in Admin &rarr; Contact Enquiries.
2. **Authentication & Role Isolation**:
   - Register a new customer on `auth/register.php`.
   - Test Customer (`auth/login.php`), Worker (`auth/worker-login.php`), and Admin (`auth/admin-login.php`) logins.
   - Confirm cross-role access (e.g., customer visiting `admin/dashboard.php`) redirects cleanly with access denied.
   - Test `auth/forgot-password.php` &rarr; `auth/reset-password.php`.
3. **10-Step Booking & Scheduling**:
   - In Customer Portal &rarr; `customer/bookings/create.php`, pick Category &rarr; Subcategory &rarr; Future Date &rarr; Available Time Slot &rarr; Address &rarr; Confirm.
   - Verify live slot availability blocks past slots and duplicate customer bookings in the same date/slot.
4. **Admin Operations & Conflict Prevention**:
   - Confirm Pending booking &rarr; Assign available Worker (`admin/bookings/view.php`).
   - Verify an already-booked worker for the same date &amp; slot is flagged with `Overlapping Slot Conflict` and blocked.
   - Test Category &amp; Subcategory CRUD + image upload (`admin/categories/index.php`, `admin/subcategories/index.php`).
5. **Worker Workflow**:
   - Log in as the assigned worker &rarr; Accept assignment (`worker/assignments/index.php`) &rarr; Start (`In Progress`) &rarr; Complete (`Completed`).
   - Verify invoice is auto-generated upon completion.
6. **Payments, Invoices, Reviews & Reports**:
   - In `admin/payments/index.php`, mark Cash on Delivery / Pay After Service payment as `Paid` (note: Online Payment stays explicitly labeled unavailable unless a live gateway is configured).
   - View, Print, and Download Invoice from `customer/invoices/view.php` and `admin/invoices/view.php`.
   - Submit a Review from `customer/reviews/index.php` for a Completed booking.
   - Check Chart.js charts on `admin/dashboard.php` and date-filtered CSV export on `admin/reports/index.php`.
