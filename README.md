# Dr. Yilma Agro-farm — E-Commerce & Order Management System

A full-stack web application built for **Dr. Yilma Agro-farm**, an agricultural product distribution company. The platform enables farmers, retailers, and institutional buyers to explore agricultural products, manage a shopping cart, and submit delivery orders online, while providing staff with a secure, role-based administration dashboard.

---

## Core Features

### Customer Storefront
* **Company Profile & Contact:** Presents company background, mission, customer segments, business hours, location details, and a validated inquiry form.
* **Product Catalogue & Filtering:** Displays agricultural products with specifications, unit/package sizes, pricing, availability status, category filters, and keyword search.
* **Session Shopping Cart:** Allows visitors to add items, adjust quantities, remove products, and review calculated order subtotals in real time.
* **Order Checkout & Confirmation:** Collects customer contact and delivery details, displays a final order review, saves orders atomically via database transactions, and generates a unique order reference (e.g., `DYA-2026-0001`).

### Administration & Role-Based Access Control (RBAC)
* **Owner / Administrator:** Full system access, including creating staff accounts, assigning or revoking roles, deactivating accounts, managing products, and processing orders.
* **Product Manager:** Adds new agricultural products, updates descriptions, pricing, images, and stock availability.
* **Order Manager:** Reviews incoming customer orders, verifies delivery details, and updates fulfillment statuses (`received` → `confirmed` → `processing` → `dispatched` → `completed`).
* **Read-Only Staff:** Views selected product and order records without modification rights.
* **Order Notifications:** Displays new-order alerts in the admin dashboard and supports fault-tolerant email notifications for incoming orders.

---

## Tech Stack

* **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5
* **Backend:** PHP 8+ (PDO with prepared statements)
* **Database:** MySQL (`InnoDB` relational schema)
* **Security:** Server-side input validation (`filter_var`), XSS output escaping (`htmlspecialchars`), `password_hash()` / `password_verify()` authentication, session regeneration, and CSRF token protection

---

## Project Structure

```text
dr-yilma-agrofarm/
├── admin/              # Protected staff dashboard, products, orders & user management
├── assets/             # Bootstrap CSS/JS, custom brand styles, and logo
├── config/             # Database connection config (database.example.php template)
├── includes/           # Reusable header, footer, auth/role guards, and CSRF helpers
├── uploads/products/   # Uploaded product imagery (ignored in Git)
├── index.php           # Home page & featured products
├── about.php           # Company information & mission
├── products.php        # Searchable & filterable product catalogue
├── product_details.php # Single product view & add-to-cart form
├── cart.php            # Shopping cart summary & quantity updates
├── checkout.php        # Customer delivery details & order submission
├── contact.php         # Company contact details & inquiry form
└── database/schema.sql # MySQL database schema