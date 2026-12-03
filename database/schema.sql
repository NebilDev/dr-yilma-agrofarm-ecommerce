CREATE DATABASE IF NOT EXISTS dr_yilma_agro_db CHARACTER SET utf8mb4;
USE dr_yilma_agro_db;

CREATE TABLE users(
    user_id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name        VARCHAR(100) NOT NULL,
    email            VARCHAR(150) NOT NULL UNIQUE,
    password_hash    VARCHAR(255) NOT NULL,
    role             ENUM('owner', 'employee', 'read_only') NOT NULL,
    is_active        TINYINT(1) DEFAULT 1,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories(
    category_id      INT AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE products(
    product_id       INT AUTO_INCREMENT PRIMARY KEY,
    category_id      INT NOT NULL,
    name             VARCHAR(150) NOT NULL,
    description      TEXT NOT NULL,
    specifications   TEXT NULL,
    unit             VARCHAR(50) NOT NULL,
    price            DECIMAL(10, 2) NOT NULL,
    stock_status     ENUM('in_stock', 'low_stock', 'out_of_stock') DEFAULT 'in_stock',
    image_path       VARCHAR(255) NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE RESTRICT
);

CREATE TABLE orders(
    order_id         INT AUTO_INCREMENT PRIMARY KEY,
    order_reference  VARCHAR(30) NOT NULL UNIQUE,
    customer_name    VARCHAR(100) NOT NULL,
    phone            VARCHAR(30) NOT NULL,
    email            VARCHAR(150) NULL,
    delivery_address TEXT NOT NULL,
    city_area        VARCHAR(100) NOT NULL,
    delivery_notes   TEXT NULL,
    total_amount     DECIMAL(10, 2) NOT NULL,
    status           ENUM('received', 'confirmed', 'processing', 'dispatched', 'completed', 'cancelled') DEFAULT 'received',
    is_notified      TINYINT(1) DEFAULT 0,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE order_items(
    order_item_id    INT AUTO_INCREMENT PRIMARY KEY,
    order_id         INT NOT NULL,
    product_id       INT NOT NULL,
    quantity         INT NOT NULL,
    unit_price       DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE RESTRICT
);

CREATE TABLE contact_messages(
    message_id       INT AUTO_INCREMENT PRIMARY KEY,
    sender_name      VARCHAR(100) NOT NULL,
    sender_email     VARCHAR(150) NOT NULL,
    phone            VARCHAR(30) NULL,
    message          TEXT NOT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);