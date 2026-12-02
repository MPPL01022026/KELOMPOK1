-- ==============================================================
-- DATABASE FULL EXPORT (SCHEMA + SEEDERS) FOR INFINITYFREE / CPANEL
-- Sistem Kasir dan Monitoring Stok Yunda Fashion
-- Catatan: File ini sudah dioptimalkan tanpa 'CREATE DATABASE' / 'USE'
-- sehingga aman di-import langsung ke database InfinityFree.
-- ==============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Tabel Users
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Categories
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_name` VARCHAR(100) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Products
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NOT NULL,
    `product_name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `image` VARCHAR(255) NULL,
    `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) 
        REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Product Variants
CREATE TABLE IF NOT EXISTS `product_variants` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `size` VARCHAR(50) NOT NULL,
    `color` VARCHAR(50) NOT NULL,
    `stock` INT NOT NULL DEFAULT 0,
    `min_stock` INT NOT NULL DEFAULT 3,
    CONSTRAINT `fk_variants_product` FOREIGN KEY (`product_id`) 
        REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_variant_lookup` (`product_id`, `size`, `color`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Sales
CREATE TABLE IF NOT EXISTS `sales` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `total_amount` DECIMAL(12,2) NOT NULL,
    `paid_amount` DECIMAL(12,2) NOT NULL,
    `change_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `payment_method` ENUM('cash') NOT NULL DEFAULT 'cash',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sales_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_sales_invoice` (`invoice_number`),
    INDEX `idx_sales_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Sale Items
CREATE TABLE IF NOT EXISTS `sale_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sale_id` INT NOT NULL,
    `variant_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(12,2) NOT NULL,
    `subtotal` DECIMAL(12,2) NOT NULL,
    CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) 
        REFERENCES `sales` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sale_items_variant` FOREIGN KEY (`variant_id`) 
        REFERENCES `product_variants` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Stock Movements
CREATE TABLE IF NOT EXISTS `stock_movements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `variant_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `movement_type` ENUM('sale', 'restock', 'adjustment') NOT NULL,
    `quantity` INT NOT NULL,
    `stock_before` INT NOT NULL,
    `stock_after` INT NOT NULL,
    `reference_type` VARCHAR(50) NULL,
    `reference_id` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_movements_variant` FOREIGN KEY (`variant_id`) 
        REFERENCES `product_variants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_movements_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_movements_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================
-- DATA AWAL (SEEDERS)
-- ==============================================================

-- 1. Akun Pengguna (Admin: admin123 | Kasir: kasir123)
INSERT INTO `users` (`id`, `name`, `username`, `email`, `password`, `role`, `is_active`, `created_at`) VALUES
(1, 'Adit Apriansyah (Owner/Admin)', 'admin', 'admin@yundafashion.com', '$2y$10$D4Cu7FQsCE/mlZ9jk3Ak9uIEanwBl6NYsqV0IVShTkeucPfqUhtFS', 'admin', 1, NOW()),
(2, 'Kasir Toko', 'kasir', 'kasir@yundafashion.com', '$2y$10$Yg1qHkvZz0udWW0NaLVUCuIBzhOeiC10eg/AOUW4VzIymspw/IKXi', 'kasir', 1, NOW())
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`), `username`=VALUES(`username`), `email`=VALUES(`email`), `is_active`=1;

-- 2. Kategori Pakaian Wanita
INSERT INTO `categories` (`id`, `category_name`, `created_at`) VALUES
(1, 'Kemeja', NOW()),
(2, 'Blus', NOW()),
(3, 'Gamis', NOW()),
(4, 'Rok', NOW()),
(5, 'Celana Jeans', NOW()),
(6, 'Celana Kain', NOW()),
(7, 'Manset', NOW()),
(8, 'Legging', NOW()),
(9, 'Knitwear & Kaos', NOW()),
(10, 'Jaket & Outer', NOW())
ON DUPLICATE KEY UPDATE `category_name`=VALUES(`category_name`);

-- 3. Produk Pakaian (15 Katalog Lengkap)
INSERT INTO `products` (`id`, `category_id`, `product_name`, `description`, `image`, `price`, `status`, `created_at`) VALUES
(1, 3, 'Gamis Katun Rayon Floral', 'Gamis motif floral bahan katun rayon premium, adem, busui friendly dengan resleting depan.', 'gamis_rayon.jpg', 185000.00, 'active', NOW()),
(2, 2, 'Blus Crinkle Airflow Premium', 'Blus wanita lengan balon bahan crinkle airflow lembut tidak perlu disetrika, stylish dan elegan.', 'blus_crinkle.jpg', 95000.00, 'active', NOW()),
(3, 1, 'Kemeja Flanel Oversize Casual', 'Kemeja kotak-kotak katun flanel tebal bertekstur lembut model oversize ala korean look.', 'kemeja_flanel.jpg', 125000.00, 'active', NOW()),
(4, 4, 'Rok Plisket Premium Import', 'Rok lipit bahan hyget super tebal, jatuh, tidak menerawang, ban pinggang full karet nyaman.', 'rok_plisket.jpg', 85000.00, 'active', NOW()),
(5, 5, 'Boyfriend Jeans Denim Highwaist', 'Celana jeans model boyfriend potongan highwaist non-stretch denim berkualitas awet.', 'boyfriend_jeans.jpg', 145000.00, 'active', NOW()),
(6, 6, 'Celana Kulot Linen Scuba', 'Kulot panjang wanita bahan scuba linen adem dan jatuh dengan saku kanan-kiri aktif.', 'kulot_linen.jpg', 110000.00, 'active', NOW()),
(7, 7, 'Manset Baju Spandek Rayon', 'Inner manset badan bahan spandek rayon adem menyerap keringat, pas di badan dan lentur.', 'manset_spandek.jpg', 35000.00, 'active', NOW()),
(8, 8, 'Legging Stretch Seamless Premium', 'Legging wanita lentur anti robek bahan spandex lycra tebal cocok untuk harian maupun dalaman gamis.', 'legging_stretch.jpg', 45000.00, 'active', NOW()),
(9, 6, 'Celana Cargo Twill Highwaist', 'Celana cargo wanita model highwaist bahan katun twill stretch nyaman dengan saku samping fungsional ala streetwear remaja.', 'cargo_twill.jpg', 135000.00, 'active', NOW()),
(10, 9, 'Cardigan Rajut Ribbed Korea', 'Cardigan rajut kancing depan tekstur rib lembut kekinian model loose ala Korean look, nyaman untuk kuliah maupun hangout.', 'cardigan_rajut.jpg', 115000.00, 'active', NOW()),
(11, 10, 'Jaket Denim Sherpa Korean Look', 'Jaket denim wanita kerah bulu sherpa lembut bergaya kasual Korea, bahan jeans washed tebal dengan saku dada kancing.', 'jaket_denim_sherpa.jpg', 195000.00, 'active', NOW()),
(12, 10, 'Jaket Bomber Parasut Oversize', 'Jaket bomber wanita potongan oversize bahan parasut taslan ringan tahan angin, resleting depan penuh dan manset rib elastis.', 'jaket_bomber_terracotta.jpg', 165000.00, 'active', NOW()),
(13, 10, 'Hoodie Crop Half-Zip Fleece', 'Sweater hoodie model half-zip kerah resleting pendek bahan cotton fleece tebal lembut dengan saku depan sporty kasual.', 'hoodie_halfzip.jpg', 139000.00, 'active', NOW()),
(14, 1, 'Kemeja Salur Stripe Poplin', 'Kemeja motif garis vertikal bahan katun poplin adem berpotongan rapi, cocok untuk gaya semi-formal kuliah maupun hangout.', 'kemeja_stripe.jpg', 118000.00, 'active', NOW()),
(15, 9, 'Kaos Oversize Cotton Combed 24s', 'Kaos basic oversize bahan cotton combed 24s tebal tidak menerawang, potongan drop-shoulder santai ala outfit remaja.', 'kaos_oversize.jpg', 68000.00, 'active', NOW())
ON DUPLICATE KEY UPDATE
`category_id`=VALUES(`category_id`),
`product_name`=VALUES(`product_name`),
`description`=VALUES(`description`),
`image`=VALUES(`image`),
`price`=VALUES(`price`),
`status`=VALUES(`status`);

-- 4. Varian Produk (Ukuran, Warna, Stok)
INSERT INTO `product_variants` (`id`, `product_id`, `size`, `color`, `stock`, `min_stock`) VALUES
(1, 1, 'M', 'Sage Green', 15, 3),
(2, 1, 'L', 'Sage Green', 6, 3),
(3, 1, 'XL', 'Sage Green', 2, 3),
(4, 1, 'M', 'Dusty Pink', 12, 3),
(5, 1, 'L', 'Dusty Pink', 5, 3),
(6, 1, 'XL', 'Terracotta', 3, 3),
(7, 2, 'All Size', 'Mocca', 18, 5),
(8, 2, 'All Size', 'Broken White', 4, 5),
(9, 2, 'All Size', 'Hitam', 22, 5),
(10, 2, 'All Size', 'Lilac', 3, 5),
(11, 3, 'M', 'Navy Black', 14, 3),
(12, 3, 'L', 'Navy Black', 7, 3),
(13, 3, 'XL', 'Red Tartan', 2, 3),
(14, 3, 'L', 'Choco Brown', 11, 3),
(15, 4, 'All Size', 'Hitam', 25, 4),
(16, 4, 'All Size', 'Mocca', 8, 4),
(17, 4, 'All Size', 'Army', 1, 4),
(18, 5, '28', 'Light Blue', 16, 3),
(19, 5, '29', 'Light Blue', 6, 3),
(20, 5, '30', 'Light Blue', 3, 3),
(21, 5, '29', 'Dark Blue', 14, 3),
(22, 5, '30', 'Dark Blue', 2, 3),
(23, 6, 'All Size', 'Hitam', 20, 4),
(24, 6, 'All Size', 'Broken White', 7, 4),
(25, 6, 'All Size', 'Sage Green', 2, 4),
(26, 7, 'All Size', 'Hitam', 40, 5),
(27, 7, 'All Size', 'Putih', 18, 5),
(28, 7, 'All Size', 'Kulit / Nude', 5, 5),
(29, 8, 'All Size', 'Hitam', 35, 5),
(30, 8, 'All Size', 'Abu Tua', 8, 5),
(31, 8, 'All Size', 'Navy', 3, 5),
(32, 9, 'M', 'Cream', 14, 3),
(33, 9, 'L', 'Cream', 8, 3),
(34, 9, 'XL', 'Cream', 3, 3),
(35, 9, 'L', 'Hitam', 12, 3),
(36, 10, 'All Size', 'Cream', 15, 4),
(37, 10, 'All Size', 'Ivory', 11, 4),
(38, 10, 'All Size', 'Abu Muda', 7, 4),
(39, 10, 'All Size', 'Mocca', 3, 4),
(40, 11, 'M', 'Light Wash', 10, 3),
(41, 11, 'L', 'Light Wash', 6, 3),
(42, 11, 'XL', 'Light Wash', 2, 3),
(43, 11, 'L', 'Snow Blue', 9, 3),
(44, 12, 'M', 'Terracotta', 12, 3),
(45, 12, 'L', 'Terracotta', 7, 3),
(46, 12, 'XL', 'Hitam', 14, 3),
(47, 12, 'L', 'Sage Green', 3, 3),
(48, 13, 'M', 'Mustard', 13, 3),
(49, 13, 'L', 'Mustard', 5, 3),
(50, 13, 'XL', 'Cream', 11, 3),
(51, 13, 'L', 'Hitam', 3, 3),
(52, 14, 'M', 'Stripe Hitam Putih', 15, 3),
(53, 14, 'L', 'Stripe Hitam Putih', 8, 3),
(54, 14, 'XL', 'Stripe Biru Putih', 3, 3),
(55, 15, 'M', 'Putih', 22, 5),
(56, 15, 'L', 'Putih', 16, 5),
(57, 15, 'XL', 'Hitam', 9, 5)
ON DUPLICATE KEY UPDATE `stock`=VALUES(`stock`), `min_stock`=VALUES(`min_stock`);

-- 5. Mutasi Restock Awal
INSERT INTO `stock_movements` (`variant_id`, `user_id`, `movement_type`, `quantity`, `stock_before`, `stock_after`, `reference_type`, `reference_id`, `created_at`) VALUES
(1, 1, 'restock', 15, 0, 15, 'initial_setup', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 1, 'restock', 10, 0, 10, 'initial_setup', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 1, 'restock', 5, 0, 5, 'initial_setup', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(7, 1, 'restock', 20, 0, 20, 'initial_setup', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(15, 1, 'restock', 30, 0, 30, 'initial_setup', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(18, 1, 'restock', 20, 0, 20, 'initial_setup', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(26, 1, 'restock', 50, 0, 50, 'initial_setup', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- 6. Sampel Penjualan & Item Transaksi
INSERT INTO `sales` (`id`, `invoice_number`, `user_id`, `total_amount`, `paid_amount`, `change_amount`, `payment_method`, `created_at`) VALUES
(1, 'INV-20261028-0001', 2, 280000.00, 300000.00, 20000.00, 'cash', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'INV-20261029-0002', 2, 230000.00, 250000.00, 20000.00, 'cash', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'INV-20261030-0003', 2, 370000.00, 400000.00, 30000.00, 'cash', NOW());

INSERT INTO `sale_items` (`id`, `sale_id`, `variant_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 1, 1, 185000.00, 185000.00),
(2, 1, 7, 1, 95000.00, 95000.00),
(3, 2, 5, 1, 145000.00, 145000.00),
(4, 2, 4, 1, 85000.00, 85000.00),
(5, 3, 1, 2, 185000.00, 370000.00);

INSERT INTO `stock_movements` (`variant_id`, `user_id`, `movement_type`, `quantity`, `stock_before`, `stock_after`, `reference_type`, `reference_id`, `created_at`) VALUES
(1, 2, 'sale', -1, 16, 15, 'sale', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(7, 2, 'sale', -1, 19, 18, 'sale', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 2, 'sale', -2, 17, 15, 'sale', 3, NOW());

SET FOREIGN_KEY_CHECKS = 1;

