-- Library Management System (LMS) Database Schema
-- Islamic University of Gaza | WDMM 3314
-- Engine: InnoDB (Required for ACID transactions & row-level locking)

CREATE DATABASE IF NOT EXISTS lms_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE lms_db;

-- 1. Users Table (Package: UserManagement)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Librarian', 'Student') NOT NULL DEFAULT 'Student',
    status ENUM('Active', 'Suspended') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Books Table (Package: CatalogManagement)
CREATE TABLE IF NOT EXISTS books (
    book_id INT AUTO_INCREMENT PRIMARY KEY,
    isbn VARCHAR(30) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL,
    publication_year INT NOT NULL,
    total_copies INT NOT NULL DEFAULT 1,
    available_copies INT NOT NULL DEFAULT 1,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    INDEX idx_books_title (title),
    INDEX idx_books_author (author),
    INDEX idx_books_category (category)
) ENGINE=InnoDB;

-- 3. Reservations Table (Package: CirculationManagement)
CREATE TABLE IF NOT EXISTS reservations (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    reservation_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expiry_date DATETIME NOT NULL,
    status ENUM('Active', 'Fulfilled', 'Expired', 'Cancelled') NOT NULL DEFAULT 'Active',
    CONSTRAINT fk_res_user FOREIGN KEY (user_id) REFERENCES users(user_id),
    CONSTRAINT fk_res_book FOREIGN KEY (book_id) REFERENCES books(book_id)
) ENGINE=InnoDB;

-- 4. Loans Table (Package: CirculationManagement)
CREATE TABLE IF NOT EXISTS loans (
    loan_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('Active', 'Returned', 'Overdue') NOT NULL DEFAULT 'Active',
    CONSTRAINT fk_loan_user FOREIGN KEY (user_id) REFERENCES users(user_id),
    CONSTRAINT fk_loan_book FOREIGN KEY (book_id) REFERENCES books(book_id)
) ENGINE=InnoDB;

-- 5. Fines Table (Package: CirculationManagement - Composition child of Loan)
CREATE TABLE IF NOT EXISTS fines (
    fine_id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL UNIQUE,
    overdue_days INT NOT NULL,
    amount DECIMAL(8,2) NOT NULL,
    paid_status ENUM('Unpaid', 'Paid') NOT NULL DEFAULT 'Unpaid',
    CONSTRAINT fk_fine_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed Demo Users
INSERT INTO users (full_name, email, password_hash, role, status) VALUES
('System Administrator', 'admin@iugaza.edu.ps', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'Active'),
('Sara Al-Masri', 'librarian@iugaza.edu.ps', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Librarian', 'Active'),
('Abdullah Al-Hallaq', 'abdullah@iugaza.edu.ps', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Student', 'Active');

-- Seed Sample Academic Books
INSERT INTO books (isbn, title, author, category, publication_year, total_copies, available_copies) VALUES
('978-0133943030', 'Software Engineering (10th Edition)', 'Ian Sommerville', 'Software Engineering', 2016, 5, 4),
('978-0132350884', 'Clean Code: A Handbook of Agile Software Craftsmanship', 'Robert C. Martin', 'Software Engineering', 2008, 3, 3),
('978-0201633610', 'Design Patterns: Elements of Reusable Object-Oriented Software', 'Erich Gamma et al.', 'Software Engineering', 1994, 2, 1),
('978-0321193681', 'UML Distilled: A Brief Guide to the Standard Object Modeling Language', 'Martin Fowler', 'Modeling & UML', 2003, 4, 4),
('978-0133970777', 'Fundamentals of Database Systems', 'Ramez Elmasri & Shamkant Navathe', 'Databases', 2015, 3, 2),
('978-1491918661', 'Learning PHP, MySQL & JavaScript', 'Robin Nixon', 'Web Development', 2018, 1, 1);

-- Seed Sample Historical Loan (Overdue example for testing return + fine calculation)
INSERT INTO loans (user_id, book_id, borrow_date, due_date, return_date, status) VALUES
(3, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL, 'Active');
