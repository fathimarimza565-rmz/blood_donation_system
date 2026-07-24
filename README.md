# Online Blood Donation Management System

A working PHP + MySQL prototype built for a Software Engineering group assignment.
Architecture: **MVC-style, procedural PHP with Bootstrap 5 frontend**, running on
Apache/XAMPP (or any PHP 8 server) with MySQL.

## Actors & Roles
- **Donor** – registers, manages profile, schedules donations, views history
- **Blood Bank Staff** – manages donors/donations/stock, approves or rejects
  requests, manages user accounts, views reports
- **Hospital Staff** – submits blood requests (normal or emergency)

## Requirements
- PHP 8.0+
- MySQL 5.7+ / MariaDB
- Apache (XAMPP / WAMP / MAMP) or the PHP built-in server

## Setup Instructions

1. **Copy the project folder** into your server's web root, e.g.
   `C:\xampp\htdocs\blood_donation_system` (XAMPP) or `/var/www/html/blood_donation_system`.

2. **Create the database.**
   - Open phpMyAdmin (or the `mysql` CLI).
   - Import `sql/blood_donation_db.sql`. This creates the `blood_donation_db`
     database, all five tables, and seeds the `blood_stock` table with 0 units
     for each blood group.

3. **Configure the connection.**
   Edit `config/db.php` if your MySQL username/password differ from the
   XAMPP defaults (`root` / empty password):
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'blood_donation_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Run it.**
   - XAMPP: start Apache + MySQL, then visit `http://localhost/blood_donation_system/`
   - Or, from the project folder, run the built-in server:
     ```
     php -S localhost:8000
     ```
     and visit `http://localhost:8000/`

5. **Create accounts.** Go to `register.php` and create one account per role
   you want to test (Donor / Blood Bank Staff / Hospital Staff). Passwords
   are hashed with `password_hash()` — there are no pre-seeded logins.

## Project Structure (maps to the report's MVC chapter)

```
blood_donation_system/
├── config/db.php              # Database connection (Model layer support)
├── includes/                  # Shared "controller" helpers + header/footer views
│   ├── functions.php          # Auth guards, flash messages, helpers
│   ├── header.php / footer.php
├── assets/css/style.css       # Styling
├── assets/js/script.js        # Confirm dialogs, alert auto-dismiss
├── sql/blood_donation_db.sql  # Full schema (Model layer)
├── index.php                  # Home page (View)
├── register.php / login.php / logout.php       # AuthController equivalent
├── profile.php                                  # DonorController: profile mgmt
├── schedule_donation.php / donation_history.php # DonationController
├── donor_dashboard.php                          # Donor View
├── staff_dashboard.php                          # Staff View (role-aware)
├── search_donors.php                            # DonorController: search
├── blood_stock.php                               # BloodStockController
├── manage_donations.php                          # DonationController (staff side)
├── blood_request.php / manage_requests.php       # BloodRequestController
├── manage_users.php                               # AuthController: account mgmt
└── reports.php                                    # Reports/statistics
```

Each PHP page in the project root acts as a lightweight **Controller + View**
combined (a common, exam-friendly simplification of MVC for small PHP
projects); the `Model` responsibilities live in the SQL layer accessed via
PDO in `config/db.php`. If your module requires strict class-based Model/
Controller separation, this structure can be refactored into `models/*.php`
and `controllers/*.php` classes without changing the database design.

## Functional Requirements Covered
1. User registration ✔ (`register.php`)
2. Login/logout ✔ (`login.php`, `logout.php`)
3. Donor profile management ✔ (`profile.php`)
4. Donor search by blood group ✔ (`search_donors.php`)
5. Donation appointment scheduling ✔ (`schedule_donation.php`)
6. Blood stock management ✔ (`blood_stock.php`, `manage_donations.php`, auto-adjusted on approval/completion)
7. Blood request submission ✔ (`blood_request.php`)
8. Request approval/rejection ✔ (`manage_requests.php`)
9. Donation history tracking ✔ (`donation_history.php`)
10. Emergency request notifications ✔ (emergency flag + dashboard alert banner in `staff_dashboard.php`)
11. Dashboard statistics & reports ✔ (`reports.php`, plus dashboard cards)
12. User account management ✔ (`manage_users.php`)

## Notes for the Report
- Use the SQL file's `CREATE TABLE` statements directly for your Database
  Design chapter (Chapter 12).
- The relationships are: `Users 1—1 Donors`, `Donors 1—M Blood_Donations`,
  `Users 1—M Blood_Requests` (hospital staff), `Blood_Stock` is independent
  and updated by triggers in application logic (approval/completion actions).
- Screenshots of each page listed above can be used directly as your
  "Prototype Development" and "Testing" chapter evidence.
