# Dr. Yilma Agro-farm Web Application

A full-stack farm-to-table e-commerce and operations management web application built with **PHP**, **MySQL (InnoDB / 3NF)**, **Bootstrap**, and vanilla **JavaScript**.

## Key Features
- **3-Role RBAC (`owner`, `employee`, `customer`)**: Secure login/registration with `password_hash()`, `HttpOnly`/`SameSite=Lax` sessions, inactivity timeout, and a custom full-bleed `403 Access Denied` page.
- **Public Storefront & Customer Flow**: Browse, search, filter, sort, and paginate farm products (`index.php`), inspect item details (`product_detail.php`), manage a session shopping cart (`cart.php`), place orders with **ACID transactions** (`checkout.php`), track order history (`customer_dashboard.php`), and submit inquiries (`contact.php`).
- **Back-Office Management (`admin/`)**:
  - Role-specific dashboards (`admin/index.php`)
  - Category & Product CRUD with image uploads (`admin/products.php`, `admin/product_form.php`)
  - Order fulfillment & status updates (`admin/orders.php`)
  - Customer inquiry inbox (`admin/messages.php`)
  - Grouped sales & category reports with date filtering (`admin/reports.php`)
  - Staff management for Owners only (`admin/users.php`)

## Local Setup Instructions
1. Place the project folder inside your local server web root (e.g., `htdocs/dr-yilma-agrofarm` or `www/dr-yilma-agrofarm`).
2. Start **Apache** and **MySQL**, then open **phpMyAdmin**.
3. Create or import **`db/schema.sql`** (includes `ENGINE=InnoDB` tables, foreign keys, and sample seed data).
4. Verify your database credentials in **`config/database.php`** (default: `root` / empty password, database `dr_yilma_agro_db`).
5. Visit `http://localhost/dr-yilma-agrofarm/` in your browser.

## Demo Login Credentials
| Role | Email | Password |
| :--- | :--- | :--- |
| **Owner** | `owner@example.com` | `Admin@123` |
| **Employee** | `employee@example.com` | `Admin@123` |
| **Customer** | `customer@example.com` | `12345678` |

## Folder Structure
- `admin/` — Owner & employee back-office portal
- `assets/` — Bootstrap CSS, custom styles (`style.css`), validation JS (`app.js`), logo, and 403 artwork
- `config/` — PDO database connection (`database.php`)
- `db/` — Normalized MySQL schema & seed data (`schema.sql`)
- `includes/` — Shared headers/footers, auth/RBAC middleware (`auth_check.php`), and `403.php`
- `uploads/` — Uploaded product images