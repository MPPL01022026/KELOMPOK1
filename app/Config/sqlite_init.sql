PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    username TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL,
    password TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'kasir' CHECK(role IN ('admin', 'kasir')),
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_name TEXT NOT NULL UNIQUE,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    product_name TEXT NOT NULL,
    description TEXT NULL,
    image TEXT NULL,
    price REAL NOT NULL DEFAULT 0.00,
    status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'inactive')),
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS product_variants (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    size TEXT NOT NULL,
    color TEXT NOT NULL,
    stock INTEGER NOT NULL DEFAULT 0,
    min_stock INTEGER NOT NULL DEFAULT 3,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_variant_lookup ON product_variants(product_id, size, color);

CREATE TABLE IF NOT EXISTS sales (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_number TEXT NOT NULL UNIQUE,
    user_id INTEGER NOT NULL,
    total_amount REAL NOT NULL,
    paid_amount REAL NOT NULL,
    change_amount REAL NOT NULL DEFAULT 0.00,
    payment_method TEXT NOT NULL DEFAULT 'cash',
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_sales_invoice ON sales(invoice_number);
CREATE INDEX IF NOT EXISTS idx_sales_created ON sales(created_at);

CREATE TABLE IF NOT EXISTS sale_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sale_id INTEGER NOT NULL,
    variant_id INTEGER NOT NULL,
    quantity INTEGER NOT NULL,
    unit_price REAL NOT NULL,
    subtotal REAL NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS stock_movements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    variant_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    movement_type TEXT NOT NULL CHECK(movement_type IN ('sale', 'restock', 'adjustment')),
    quantity INTEGER NOT NULL,
    stock_before INTEGER NOT NULL,
    stock_after INTEGER NOT NULL,
    reference_type TEXT NULL,
    reference_id INTEGER NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_movements_created ON stock_movements(created_at);

-- Users (admin123 / kasir123)
INSERT OR IGNORE INTO users (id, name, username, email, password, role, is_active, created_at) VALUES
(1, 'Adit Apriansyah (Owner/Admin)', 'admin', 'admin@yundafashion.com', '$2y$10$D4Cu7FQsCE/mlZ9jk3Ak9uIEanwBl6NYsqV0IVShTkeucPfqUhtFS', 'admin', 1, datetime('now', 'localtime')),
(2, 'Kasir Toko', 'kasir', 'kasir@yundafashion.com', '$2y$10$Yg1qHkvZz0udWW0NaLVUCuIBzhOeiC10eg/AOUW4VzIymspw/IKXi', 'kasir', 1, datetime('now', 'localtime'));

-- 10 Categories
INSERT OR IGNORE INTO categories (id, category_name, created_at) VALUES
(1, 'Kemeja', datetime('now', 'localtime')),
(2, 'Blus', datetime('now', 'localtime')),
(3, 'Gamis', datetime('now', 'localtime')),
(4, 'Rok', datetime('now', 'localtime')),
(5, 'Celana Jeans', datetime('now', 'localtime')),
(6, 'Celana Kain', datetime('now', 'localtime')),
(7, 'Manset', datetime('now', 'localtime')),
(8, 'Legging', datetime('now', 'localtime')),
(9, 'Knitwear & Kaos', datetime('now', 'localtime')),
(10, 'Jaket & Outer', datetime('now', 'localtime'));

-- 15 Products
INSERT OR IGNORE INTO products (id, category_id, product_name, description, image, price, status, created_at) VALUES
(1, 3, 'Gamis Katun Rayon Floral', 'Gamis motif floral bahan katun rayon premium, adem, busui friendly dengan resleting depan.', 'gamis_rayon.jpg', 185000.00, 'active', datetime('now', 'localtime')),
(2, 2, 'Blus Crinkle Airflow Premium', 'Blus wanita lengan balon bahan crinkle airflow lembut tidak perlu disetrika, stylish dan elegan.', 'blus_crinkle.jpg', 95000.00, 'active', datetime('now', 'localtime')),
(3, 1, 'Kemeja Flanel Oversize Casual', 'Kemeja kotak-kotak katun flanel tebal bertekstur lembut model oversize ala korean look.', 'kemeja_flanel.jpg', 125000.00, 'active', datetime('now', 'localtime')),
(4, 4, 'Rok Plisket Premium Import', 'Rok lipit bahan hyget super tebal, jatuh, tidak menerawang, ban pinggang full karet nyaman.', 'rok_plisket.jpg', 85000.00, 'active', datetime('now', 'localtime')),
(5, 5, 'Boyfriend Jeans Denim Highwaist', 'Celana jeans model boyfriend potongan highwaist non-stretch denim berkualitas awet.', 'boyfriend_jeans.jpg', 145000.00, 'active', datetime('now', 'localtime')),
(6, 6, 'Celana Kulot Linen Scuba', 'Kulot panjang wanita bahan scuba linen adem dan jatuh dengan saku kanan-kiri aktif.', 'kulot_linen.jpg', 110000.00, 'active', datetime('now', 'localtime')),
(7, 7, 'Manset Baju Spandek Rayon', 'Inner manset badan bahan spandek rayon adem menyerap keringat, pas di badan dan lentur.', 'manset_spandek.jpg', 35000.00, 'active', datetime('now', 'localtime')),
(8, 8, 'Legging Stretch Seamless Premium', 'Legging wanita lentur anti robek bahan spandex lycra tebal cocok untuk harian maupun dalaman gamis.', 'legging_stretch.jpg', 45000.00, 'active', datetime('now', 'localtime')),
(9, 6, 'Celana Cargo Twill Highwaist', 'Celana cargo wanita model highwaist bahan katun twill stretch nyaman dengan saku samping fungsional ala streetwear remaja.', 'cargo_twill.jpg', 135000.00, 'active', datetime('now', 'localtime')),
(10, 9, 'Cardigan Rajut Ribbed Korea', 'Cardigan rajut kancing depan tekstur rib lembut kekinian model loose ala Korean look, nyaman untuk kuliah maupun hangout.', 'cardigan_rajut.jpg', 115000.00, 'active', datetime('now', 'localtime')),
(11, 10, 'Jaket Denim Sherpa Korean Look', 'Jaket denim wanita kerah bulu sherpa lembut bergaya kasual Korea, bahan jeans washed tebal dengan saku dada kancing.', 'jaket_denim_sherpa.jpg', 195000.00, 'active', datetime('now', 'localtime')),
(12, 10, 'Jaket Bomber Parasut Oversize', 'Jaket bomber wanita potongan oversize bahan parasut taslan ringan tahan angin, resleting depan penuh dan manset rib elastis.', 'jaket_bomber_terracotta.jpg', 165000.00, 'active', datetime('now', 'localtime')),
(13, 10, 'Hoodie Crop Half-Zip Fleece', 'Sweater hoodie model half-zip kerah resleting pendek bahan cotton fleece tebal lembut dengan saku depan sporty kasual.', 'hoodie_halfzip.jpg', 139000.00, 'active', datetime('now', 'localtime')),
(14, 1, 'Kemeja Salur Stripe Poplin', 'Kemeja motif garis vertikal bahan katun poplin adem berpotongan rapi, cocok untuk gaya semi-formal kuliah maupun hangout.', 'kemeja_stripe.jpg', 118000.00, 'active', datetime('now', 'localtime')),
(15, 9, 'Kaos Oversize Cotton Combed 24s', 'Kaos basic oversize bahan cotton combed 24s tebal tidak menerawang, potongan drop-shoulder santai ala outfit remaja.', 'kaos_oversize.jpg', 68000.00, 'active', datetime('now', 'localtime'));

-- 57 Product Variants
INSERT OR IGNORE INTO product_variants (id, product_id, size, color, stock, min_stock) VALUES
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
(57, 15, 'XL', 'Hitam', 9, 5);

-- Sample Stock Movements
INSERT OR IGNORE INTO stock_movements (id, variant_id, user_id, movement_type, quantity, stock_before, stock_after, reference_type, reference_id, created_at) VALUES
(1, 1, 1, 'restock', 15, 0, 15, 'initial_setup', NULL, datetime('now', 'localtime', '-5 days')),
(2, 2, 1, 'restock', 10, 0, 10, 'initial_setup', NULL, datetime('now', 'localtime', '-5 days')),
(3, 3, 1, 'restock', 5, 0, 5, 'initial_setup', NULL, datetime('now', 'localtime', '-5 days')),
(4, 7, 1, 'restock', 20, 0, 20, 'initial_setup', NULL, datetime('now', 'localtime', '-5 days')),
(5, 15, 1, 'restock', 30, 0, 30, 'initial_setup', NULL, datetime('now', 'localtime', '-5 days')),
(6, 18, 1, 'restock', 20, 0, 20, 'initial_setup', NULL, datetime('now', 'localtime', '-5 days')),
(7, 26, 1, 'restock', 50, 0, 50, 'initial_setup', NULL, datetime('now', 'localtime', '-5 days'));

-- Sample Sales
INSERT OR IGNORE INTO sales (id, invoice_number, user_id, total_amount, paid_amount, change_amount, payment_method, created_at) VALUES
(1, 'INV-20261028-0001', 2, 280000.00, 300000.00, 20000.00, 'cash', datetime('now', 'localtime', '-2 days')),
(2, 'INV-20261029-0002', 2, 230000.00, 250000.00, 20000.00, 'cash', datetime('now', 'localtime', '-1 days')),
(3, 'INV-20261030-0003', 2, 370000.00, 400000.00, 30000.00, 'cash', datetime('now', 'localtime'));

INSERT OR IGNORE INTO sale_items (id, sale_id, variant_id, quantity, unit_price, subtotal) VALUES
(1, 1, 1, 1, 185000.00, 185000.00),
(2, 1, 7, 1, 95000.00, 95000.00),
(3, 2, 5, 1, 145000.00, 145000.00),
(4, 2, 4, 1, 85000.00, 85000.00),
(5, 3, 1, 2, 185000.00, 370000.00);

INSERT OR IGNORE INTO stock_movements (id, variant_id, user_id, movement_type, quantity, stock_before, stock_after, reference_type, reference_id, created_at) VALUES
(8, 1, 2, 'sale', -1, 16, 15, 'sale', 1, datetime('now', 'localtime', '-2 days')),
(9, 7, 2, 'sale', -1, 19, 18, 'sale', 1, datetime('now', 'localtime', '-2 days')),
(10, 1, 2, 'sale', -2, 17, 15, 'sale', 3, datetime('now', 'localtime'));

