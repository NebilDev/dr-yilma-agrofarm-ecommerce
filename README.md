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
3. Import **`db/schema.sql`** first to create the `dr_yilma_agro_db` database and all `ENGINE=InnoDB` tables with foreign keys.
4. Import **`db/seed.sql`** next to populate the database with 5 categories, 20 products, demo user accounts, sample orders, and contact messages.
5. Verify your database credentials in **`config/database.php`** (default: `root` / empty password, database `dr_yilma_agro_db`).
6. Visit `http://localhost/dr-yilma-agrofarm/` in your browser.

## Demo Login Credentials
| Role | Email | Password |
| :--- | :--- | :--- |
| **Owner** | `owner@dryilmaagro.com` | `Admin@123` |
| **Employee** | `employee@dryilmaagro.com` | `Admin@123` |
| **Customer** | `customer@dryilmaagro.com` | `12345678` |

## Folder Structure
- `admin/` — Owner & employee back-office portal
- `assets/` — Bootstrap CSS, custom styles (`style.css`), validation JS (`app.js`), logo, and 403 artwork
- `config/` — PDO database connection (`database.php`)
- `db/` — Normalized MySQL schema (`schema.sql`) and sample seed data (`seed.sql`)
- `includes/` — Shared headers/footers, auth/RBAC middleware (`auth_check.php`), and `403.php`
- `uploads/` — Uploaded product images