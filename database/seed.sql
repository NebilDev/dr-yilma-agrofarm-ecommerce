-- Seed data for dr_yilma_agro_db
-- Import db/schema.sql FIRST, then import this file.

USE dr_yilma_agro_db;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- 1. Users (5 accounts: 1 owner, 1 employee, 3 customers)
-- --------------------------------------------------------
INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `is_active`, `created_at`) VALUES
(1, 'Dr. Yilma Bekele', 'owner@dryilmaagro.com', '+251911000001', '$2y$10$GGfYhdq8mu13jwM5xMoWnurcNe2.739kyiuRiG43KiiFSQHc8gHb2', 'owner', 1, '2026-12-12 10:17:17'),
(2, 'Abebe Kebede', 'employee@dryilmaagro.com', '+251911000002', '$2y$10$GGfYhdq8mu13jwM5xMoWnurcNe2.739kyiuRiG43KiiFSQHc8gHb2', 'employee', 1, '2026-12-12 10:17:17'),
(3, 'Tigist Alemu', 'customer@dryilmaagro.com', '+251911000003', '$2y$10$GGfYhdq8mu13jwM5xMoWnurcNe2.739kyiuRiG43KiiFSQHc8gHb2', 'customer', 1, '2026-12-12 10:17:17'),
(4, 'Nebil Abdulfetah', 'user@dryilmaagro.com', '906076557', '$2y$10$GAon2IHA3ZNyuRTlWeSnNudF.2Fj.NqKRu9DDQ4ezB3g/VkgbBBYO', 'customer', 1, '2026-12-13 05:42:00'),
(5, 'test customer', 'test@cust.com', '+2519123456', '$2y$10$szfhOMUFZp0cmaqayEPYgutKHVC8mf2qnY3EQojF/4Ql5BSCEF3Um', 'customer', 1, '2026-12-13 10:03:58');

-- --------------------------------------------------------
-- 2. Categories (Your 5 core categories)
-- --------------------------------------------------------
INSERT INTO `categories` (`category_id`, `name`, `description`, `created_at`) VALUES
(1, 'Dairy & Milk', 'Fresh raw milk, pasteurized dairy, and artisanal farm butter', '2026-12-12 10:17:17'),
(2, 'Poultry & Eggs', 'Free-range farm eggs and fresh dressed poultry', '2026-12-12 10:17:17'),
(3, 'Fresh Produce', 'Organic seasonal vegetables, herbs, and leafy greens', '2026-12-12 10:17:17'),
(4, 'Grains & Honey', 'Pure highland honey, teff, and farm-milled grains', '2026-12-12 10:17:17'),
(5, 'Fertilizers', 'different types of fertilizers for your farming activities', '2026-12-13 07:28:48');

-- --------------------------------------------------------
-- 3. Products (Your 5 existing + 15 new = 20 total)
-- --------------------------------------------------------
INSERT INTO `products` (`product_id`, `category_id`, `name`, `description`, `price`, `unit`, `stock_status`, `image_path`, `created_at`) VALUES
-- Existing 5 products (keeps your uploaded images & order_items references)
(1, 1, 'Fresh Farm Cow Milk', 'Morning-milked, chilled whole milk from grass-fed dairy cows.', 95.00, 'per liter', 'in_stock', 'uploads/prod_5ecba779dab177ce.webp', '2026-12-12 10:17:17'),
(2, 2, 'Free-Range Brown Eggs', 'Nutrient-rich farm eggs collected daily.', 420.00, 'per tray (30 eggs)', 'in_stock', 'uploads/prod_ee9b22992c927c9e.jpg', '2026-12-12 10:17:17'),
(3, 3, 'Organic Red Onions', 'Crisp highland-grown red onions harvested this week.', 85.00, 'per kg', 'low_stock', 'uploads/prod_ae4e4641c1a2dc5a.jpg', '2026-12-12 10:17:17'),
(4, 4, 'Pure White Highland Honey', 'Unprocessed raw honey harvested from farm apiaries.', 950.00, 'per kg', 'out_of_stock', 'uploads/prod_586619bdd141327f.jpg', '2026-12-12 10:17:17'),
(5, 5, 'Fertilizer 1', 'High quality fertilizer', 4500.00, 'kg', 'in_stock', 'uploads/prod_8a3dcbede7787356.webp', '2026-12-13 07:30:33'),

-- New Dairy & Milk (category_id = 1)
(6, 1, 'Traditional Spiced Butter (Kibe)', 'Slow-clarified farm butter infused with traditional Ethiopian herbs and spices.', 750.00, 'per 500 g', 'in_stock', NULL, '2026-12-20 08:00:00'),
(7, 1, 'Fresh Farm Cottage Cheese (Ayib)', 'Mild, crumbly homemade cheese prepared daily from fresh skimmed milk.', 320.00, 'per 500 g', 'in_stock', NULL, '2026-12-20 08:05:00'),
(8, 1, 'Natural Cultured Yogurt (Ergo)', 'Thick, creamy traditional fermented yogurt with no added preservatives.', 160.00, 'per liter', 'low_stock', NULL, '2026-12-20 08:10:00'),

-- New Poultry & Eggs (category_id = 2)
(9, 2, 'Whole Free-Range Chicken', 'Cleaned, ready-to-cook farm-raised chicken raised on natural grain feed.', 680.00, 'per bird', 'in_stock', NULL, '2026-12-20 08:15:00'),
(10, 2, 'Chicken Breast Fillets', 'Lean, tender skinless chicken breast packs ideal for grilling or stews.', 540.00, 'per 500 g', 'low_stock', NULL, '2026-12-20 08:20:00'),
(11, 2, 'Free-Range Farm Eggs (Dozen)', 'Smaller household pack of fresh daily-collected brown eggs.', 180.00, 'per dozen', 'in_stock', NULL, '2026-12-20 08:25:00'),

-- New Fresh Produce (category_id = 3)
(12, 3, 'Vine-Ripened Tomatoes', 'Firm, juicy red tomatoes picked fresh every morning from our greenhouse.', 95.00, 'per kg', 'in_stock', NULL, '2026-12-20 08:30:00'),
(13, 3, 'Ethiopian Kale (Gomen)', 'Tender dark-green leafy kale harvested before sunrise for crispness.', 45.00, 'per bunch', 'in_stock', NULL, '2026-12-20 08:35:00'),
(14, 3, 'Organic Carrots', 'Sweet, crunchy garden carrots grown in mineral-rich highland soil.', 80.00, 'per kg', 'in_stock', NULL, '2026-12-20 08:40:00'),
(15, 3, 'Fresh Rosemary Bundle', 'Fragrant garden rosemary sprigs for roasting, soups, and herbal tea.', 35.00, 'per bunch', 'in_stock', NULL, '2026-12-20 08:45:00'),

-- New Grains & Honey (category_id = 4)
(16, 4, 'Wildflower Raw Amber Honey', 'Unfiltered golden-amber honey with balanced sweetness and natural pollen.', 850.00, 'per 500 g jar', 'in_stock', NULL, '2026-12-20 08:50:00'),
(17, 4, 'Magna White Teff', 'Fine, clean highland white teff milled and packed directly from our harvest.', 140.00, 'per kg', 'in_stock', NULL, '2026-12-20 08:55:00'),
(18, 4, 'Red Teff Grain', 'Nutrient-dense whole red teff rich in iron and fiber.', 115.00, 'per kg', 'low_stock', NULL, '2026-12-20 09:00:00'),

-- New Fertilizers (category_id = 5)
(19, 5, 'Organic Vermicompost', 'Rich earthworm-processed compost ideal for vegetable beds and potted herbs.', 1800.00, 'per 50 kg bag', 'in_stock', NULL, '2026-12-20 09:05:00'),
(20, 5, 'Aged Farm Manure Fertilizer', 'Well-cured natural cattle manure to enrich soil structure and moisture.', 1200.00, 'per 50 kg bag', 'in_stock', NULL, '2026-12-20 09:10:00');

-- --------------------------------------------------------
-- 4. Orders (Your 4 existing orders)
-- --------------------------------------------------------
INSERT INTO `orders` (`order_id`, `user_id`, `order_reference`, `delivery_address`, `order_notes`, `total_amount`, `status`, `is_notified`, `created_at`) VALUES
(1, 4, 'ORD-2026-8B6FB1', 'harrar', NULL, 4500.00, 'received', 0, '2026-12-13 09:52:39'),
(2, 5, 'ORD-2026-D6A305', 'Mexico', NULL, 475.00, 'delivered', 1, '2026-12-13 10:05:05'),
(3, 4, 'ORD-2026-4361CF', 'Mexico', NULL, 570.00, 'cancelled', 1, '2026-12-13 16:45:17'),
(4, 4, 'ORD-2026-128A0A', 'Jemo1', 'I need this ASAP', 515.00, 'received', 0, '2026-12-25 05:16:52');

-- --------------------------------------------------------
-- 5. Order Items (Your 5 existing line items)
-- --------------------------------------------------------
INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `quantity`, `unit_price`) VALUES
(1, 1, 5, 1, 4500.00),
(2, 2, 1, 5, 95.00),
(3, 3, 1, 6, 95.00),
(4, 4, 1, 1, 95.00),
(5, 4, 2, 1, 420.00);

-- --------------------------------------------------------
-- 6. Contact Messages (Your 1 existing + 2 new)
-- --------------------------------------------------------
INSERT INTO `contact_messages` (`message_id`, `user_id`, `sender_name`, `sender_email`, `subject`, `message`, `is_read`, `created_at`) VALUES
(1, 4, 'Nebil Abdulfetah', 'user@dryilmaagro.com', 'products', 'please add more products we love the quality and want to buy more', 1, '2026-12-13 09:53:47'),
(2, 3, 'Tigist Alemu', 'customer@dryilmaagro.com', 'Bulk Teff Inquiry', 'Hi, can I order 25 kg of Magna White Teff for pickup this weekend?', 0, '2026-12-24 14:20:00'),
(3, NULL, 'Sara Tesfaye', 'sara.t@example.com', 'Organic Vermicompost Delivery', 'Do you deliver 50 kg bags of vermicompost inside Addis Ababa?', 0, '2026-12-25 09:15:00');

COMMIT;