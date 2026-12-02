-- ==============================================================
-- UPDATE DATA KATALOG: Tambahan 2 Kategori & 7 Produk Tren Remaja (Total 15 Produk)
-- Aman dijalankan di localhost maupun InfinityFree phpMyAdmin (tanpa CREATE DATABASE/USE)
-- ==============================================================

INSERT INTO `categories` (`id`, `category_name`, `created_at`) VALUES
(9, 'Knitwear & Kaos', NOW()),
(10, 'Jaket & Outer', NOW())
ON DUPLICATE KEY UPDATE `category_name`=VALUES(`category_name`);

INSERT INTO `products` (`id`, `category_id`, `product_name`, `description`, `image`, `price`, `status`, `created_at`) VALUES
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

INSERT INTO `product_variants` (`id`, `product_id`, `size`, `color`, `stock`, `min_stock`) VALUES
-- #9 Celana Cargo Twill Highwaist
(32, 9, 'M', 'Cream', 14, 3),
(33, 9, 'L', 'Cream', 8, 3),
(34, 9, 'XL', 'Cream', 3, 3),
(35, 9, 'L', 'Hitam', 12, 3),

-- #10 Cardigan Rajut Ribbed Korea
(36, 10, 'All Size', 'Cream', 15, 4),
(37, 10, 'All Size', 'Ivory', 11, 4),
(38, 10, 'All Size', 'Abu Muda', 7, 4),
(39, 10, 'All Size', 'Mocca', 3, 4),

-- #11 Jaket Denim Sherpa Korean Look
(40, 11, 'M', 'Light Wash', 10, 3),
(41, 11, 'L', 'Light Wash', 6, 3),
(42, 11, 'XL', 'Light Wash', 2, 3),
(43, 11, 'L', 'Snow Blue', 9, 3),

-- #12 Jaket Bomber Parasut Oversize
(44, 12, 'M', 'Terracotta', 12, 3),
(45, 12, 'L', 'Terracotta', 7, 3),
(46, 12, 'XL', 'Hitam', 14, 3),
(47, 12, 'L', 'Sage Green', 3, 3),

-- #13 Hoodie Crop Half-Zip Fleece
(48, 13, 'M', 'Mustard', 13, 3),
(49, 13, 'L', 'Mustard', 5, 3),
(50, 13, 'XL', 'Cream', 11, 3),
(51, 13, 'L', 'Hitam', 3, 3),

-- #14 Kemeja Salur Stripe Poplin
(52, 14, 'M', 'Stripe Hitam Putih', 15, 3),
(53, 14, 'L', 'Stripe Hitam Putih', 8, 3),
(54, 14, 'XL', 'Stripe Biru Putih', 3, 3),

-- #15 Kaos Oversize Cotton Combed 24s
(55, 15, 'M', 'Putih', 22, 5),
(56, 15, 'L', 'Putih', 16, 5),
(57, 15, 'XL', 'Hitam', 9, 5)
ON DUPLICATE KEY UPDATE
`stock`=VALUES(`stock`),
`min_stock`=VALUES(`min_stock`);

