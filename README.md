# Library Management System (LMS)

Web-based **Library Management System** built completely from scratch using **Native PHP 8, MySQL (PDO), Pure HTML5, CSS3, and Vanilla JavaScript** — with **zero external frameworks**.

- **University:** Islamic University of Gaza — Faculty of Information Technology
- **Course:** Web and Multimedia Engineering (`WDMM 3314`)
- **Instructor:** Dr. Abdelkareem Alashqar
- **Student:** Abdullah Samir Atta Al-Hallaq (`120220485`)
- **Semester:** 1st Semester 2026/2027

---

## Architecture (Matches Chapter 3 Design)

The codebase mirrors the three UML packages defined in the project design document:

1. **`packages/UserManagement/`** — `User.php`, `AuthControl.php`, `UserControl.php` (`login.php`, `users.php`)
2. **`packages/CatalogManagement/`** — `Book.php`, `CatalogControl.php` (`catalog.php`, `search.php`)
3. **`packages/CirculationManagement/`** — `Reservation.php`, `Loan.php`, `Fine.php`, `CirculationControl.php`, `ReportControl.php` (`reserve.php`, `circulation.php`, `reports.php`)

---

## Implemented Use Cases

- **UC1: User Login (`login.php`)** — Role-based session authentication (`Admin`, `Librarian`, `Student`) with `password_verify()` bcrypt hashing.
- **UC2: Manage User Accounts (`users.php`)** — Create, view, activate, and suspend user accounts (Admin).
- **UC3: Manage Book Catalog (`catalog.php`)** — Add, edit, delete, or safely archive books (Librarian/Admin).
- **UC4: Search Book Catalog (`search.php`)** — Keyword & category search with real-time copy availability.
- **UC5: Reserve Book Online (`reserve.php`)** — Transactional online reservation using MySQL InnoDB `SELECT ... FOR UPDATE` row-level locking to prevent concurrent double-booking.
- **UC6: Borrow & Return Book + Overdue Fine (`circulation.php`)** — Issue 14-day loans, process returns, and automatically calculate overdue fines (`$1.00/day`).
- **UC7: Generate Inventory Reports (`reports.php`)** — Real-time inventory, loan, and fine summaries filtered by date range.

---

## Local Setup Instructions (XAMPP)

1. Copy this folder into your XAMPP web root (e.g., `C:\xampp\htdocs\lms`).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), go to the **Import** tab, and import `database/lms_database.sql`.
4. (Optional) Adjust database credentials in `config/Database.php` if your MySQL user/password differs from XAMPP defaults (`root` / empty password).
5. Open your browser and visit `http://localhost/lms/login.php`.

### Demo Login Credentials
| Role | Email | Password |
| :--- | :--- | :--- |
| **Library Administrator** | `admin@iugaza.edu.ps` | `password` |
| **Librarian** | `librarian@iugaza.edu.ps` | `password` |
| **Student** | `abdullah@iugaza.edu.ps` | `password` |

---

## Running Unit Tests

From the project root directory, run:
```bash
php tests/run_unit_tests.php
```
