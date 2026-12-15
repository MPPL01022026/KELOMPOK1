<?php
use App\Config\App;

$staffDashUrl = $baseUrl . '/login';
$staffBtnLabel = 'Masuk Staf';
if (!empty($currentUser)) {
    $staffDashUrl = (($currentUser['role'] ?? '') === 'admin') ? ($baseUrl . '/dashboard') : ($baseUrl . '/pos');
    $staffBtnLabel = (($currentUser['role'] ?? '') === 'admin') ? 'Dashboard Admin' : 'Buka Kasir POS';
}

$totalActiveStock = 0;
foreach ($products as $prod) {
    $totalActiveStock += (int)($prod['total_stock'] ?? 0);
}

$initialPublicProducts = [];
foreach ($products as $p) {
    $vars = [];
    foreach ($p['variants'] as $v) {
        $vars[] = [
            'size' => $v['size'],
            'color' => $v['color'],
            'stock' => (int)$v['stock'],
            'status_indicator' => $v['status_indicator'],
        ];
    }
    $initialPublicProducts[] = [
        'id' => (int)$p['id'],
        'product_name' => $p['product_name'],
        'description' => $p['description'] ?? '',
        'price' => (float)$p['price'],
        'image' => $p['image'],
        'category_id' => (int)$p['category_id'],
        'category_name' => $p['category_name'],
        'total_stock' => (int)$p['total_stock'],
        'overall_status' => $p['overall_status'],
        'variants' => $vars,
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yunda Fashion — Etalase Digital Twin & Katalog Stok Real-Time</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --brand: #be123c;
            --brand-hover: #9f1239;
            --brand-soft: #fff1f2;
            --ink: #0f172a;
            --muted: #64748b;
            --surface: #f8fafc;
            --border: #e2e8f0;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--surface);
            color: var(--ink);
            margin: 0;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4, h5, .brand-font {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        }

        /* Navbar */
        .store-navbar {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .brand-mark {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--brand);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .live-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: livePulse 1.8s infinite;
        }

        @keyframes livePulse {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        .btn-staff {
            background: var(--ink);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 0.85rem;
            font-weight: 600;
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: background 0.15s;
        }

        .btn-staff:hover {
            background: #1e293b;
            color: #fff;
        }

        /* Hero Banner */
        .hero-box {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 1.5rem 1.75rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }

        .hero-stat {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 0.75rem 1rem;
        }

        /* Category Pills */
        .cat-scroll {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 4px;
            scrollbar-width: thin;
        }

        .cat-pill {
            border: 1px solid var(--border);
            background: #fff;
            color: #334155;
            border-radius: 999px;
            padding: 7px 15px;
            font-size: 0.83rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            min-height: 38px;
            transition: all 0.15s;
        }

        .cat-pill:hover {
            border-color: var(--brand);
            color: var(--brand);
        }

        .cat-pill.active {
            background: var(--brand);
            border-color: var(--brand);
            color: #fff;
        }

        /* Store Product Card */
        .store-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }

        .store-card:hover {
            transform: translateY(-3px);
            border-color: #cbd5e1;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.07);
        }

        .store-photo-wrap {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 5;
            background: #f1f5f9;
            overflow: hidden;
            cursor: pointer;
        }

        .store-photo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.3s ease;
        }

        .store-card:hover .store-photo-wrap img {
            transform: scale(1.04);
        }

        .photo-badge-top {
            position: absolute;
            top: 10px;
            left: 10px;
            right: 10px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 6px;
            pointer-events: none;
        }

        .badge-cat-overlay {
            background: rgba(255, 255, 255, 0.92);
            color: var(--ink);
            border: 1px solid rgba(226, 232, 240, 0.9);
            font-size: 0.72rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .badge-stock-aman {
            background: rgba(236, 253, 245, 0.95);
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .badge-stock-menipis {
            background: rgba(255, 251, 235, 0.95);
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .badge-stock-kritis {
            background: rgba(255, 241, 242, 0.96);
            color: #9f1239;
            border: 1px solid #fecdd3;
        }

        .badge-stock-habis {
            background: rgba(241, 245, 249, 0.96);
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .variant-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.72rem;
            padding: 3px 8px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: #334155;
        }

        .variant-chip.empty {
            opacity: 0.55;
            text-decoration: line-through;
        }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .btn-detail {
            background: var(--brand-soft);
            color: var(--brand);
            border: 1px solid #fecdd3;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.84rem;
            min-height: 40px;
            transition: all 0.15s;
        }

        .btn-detail:hover {
            background: var(--brand);
            border-color: var(--brand);
            color: #fff;
        }

        .store-footer {
            background: #fff;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 0.82rem;
        }
    </style>
</head>
<body>

    <!-- Top Navigation -->
    <header class="store-navbar">
        <div class="container py-2 py-md-3 d-flex align-items-center justify-content-between gap-2">
            <a href="<?= $baseUrl ?>/" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
                <span class="brand-mark"><i class="bi bi-gem"></i></span>
                <div>
                    <div class="fw-bold brand-font" style="font-size:1.05rem; line-height:1.15;">Yunda Fashion</div>
                    <div class="text-muted" style="font-size:0.74rem;">Etalase Digital Twin Toko</div>
                </div>
            </a>

            <div class="d-flex align-items-center gap-2">
                <div class="live-pill d-none d-sm-inline-flex" title="Stok diperbarui otomatis setiap 5 detik dari kasir toko">
                    <span class="live-dot"></span>
                    <span>Stok Live (<span id="pollSec">5s</span>)</span>
                </div>
                <a href="<?= $staffDashUrl ?>" class="btn-staff">
                    <i class="bi <?= !empty($currentUser) ? 'bi-speedometer2' : 'bi-box-arrow-in-right' ?>"></i>
                    <span><?= $staffBtnLabel ?></span>
                </a>
            </div>
        </div>
    </header>

    <main class="container py-4">
        <!-- Hero Etalase Pembeli -->
        <section class="hero-box mb-4">
            <div class="row align-items-center g-3">
                <div class="col-lg-7">
                    <span class="badge rounded-pill mb-2 px-3 py-1 fw-semibold" style="background:var(--brand-soft); color:var(--brand); border:1px solid #fecdd3;">
                        <i class="bi bi-broadcast me-1"></i>Katalog Real-Time Rak Toko Fisik
                    </span>
                    <h1 class="h3 fw-bold mb-2 text-dark">Cek Koleksi &amp; Ketersediaan Stok Yunda Fashion</h1>
                    <p class="text-secondary small mb-0">
                        Lihat foto produk, harga, posisi rak toko, serta sisa stok tiap ukuran &amp; warna secara langsung. Data tersinkron otomatis setiap 5 detik dengan transaksi di toko fisik.
                    </p>
                </div>
                <div class="col-lg-5">
                    <div class="row g-2">
                        <div class="col-4">
                            <div class="hero-stat text-center">
                                <div class="text-muted" style="font-size:0.72rem;">Katalog Aktif</div>
                                <div class="fw-bold fs-5 text-dark" id="statTotalProducts"><?= count($initialPublicProducts) ?></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="hero-stat text-center">
                                <div class="text-muted" style="font-size:0.72rem;">Total Stok</div>
                                <div class="fw-bold fs-5" style="color:var(--brand);" id="statTotalStock"><?= $totalActiveStock ?></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="hero-stat text-center">
                                <div class="text-muted" style="font-size:0.72rem;">Update</div>
                                <div class="fw-bold text-dark" style="font-size:0.95rem; line-height:1.75;" id="pollTime"><?= date('H:i:s') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Search, Status & Category Filter -->
        <section class="bg-white border rounded-4 p-3 mb-4 shadow-sm">
            <div class="row g-2 align-items-center mb-3">
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" id="storeSearch" class="form-control border-start-0" placeholder="Cari pakaian (mis. Gamis, Kemeja, Jaket, Jeans...)" style="min-height:42px;">
                    </div>
                </div>
                <div class="col-md-3 col-8">
                    <select id="storeStatus" class="form-select" style="min-height:42px;">
                        <option value="all">Semua Ketersediaan</option>
                        <option value="aman">Stok Banyak (&ge; 10 pcs)</option>
                        <option value="menipis">Stok Terbatas (4–9 pcs)</option>
                        <option value="kritis">Hampir Habis (&le; 3 pcs)</option>
                    </select>
                </div>
                <div class="col-md-2 col-4">
                    <button type="button" id="btnRefreshNow" class="btn btn-light border w-100 fw-semibold" style="min-height:42px;">
                        <i class="bi bi-arrow-repeat me-1"></i><span class="d-none d-sm-inline">Refresh</span>
                    </button>
                </div>
            </div>

            <div class="cat-scroll" id="categoryPills">
                <button type="button" class="cat-pill active" data-cat="">Semua Kategori</button>
                <?php foreach ($categories as $cat): ?>
                    <button type="button" class="cat-pill" data-cat="<?= (int)$cat['id'] ?>">
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Product Catalog Grid -->
        <section>
            <div class="row g-3 g-md-4" id="storeProductGrid">
                <!-- Rendered via JS -->
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="store-footer mt-5 py-4">
        <div class="container d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 text-center text-md-start">
            <div>
                <strong class="text-dark">Yunda Fashion</strong> — Toko Busana Muslim &amp; Pakaian Wanita Modern &bull; Jl. Cut Nyak Dhien, Langsa - Aceh
            </div>
            <div>
                <a href="<?= $staffDashUrl ?>" class="text-decoration-none fw-semibold" style="color:var(--brand);">
                    <?= !empty($currentUser) ? 'Masuk ke Panel Operasional' : 'Login Admin / Kasir' ?> &rarr;
                </a>
            </div>
        </div>
    </footer>

    <!-- Product Detail Modal -->
    <div class="modal fade" id="productDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
                <div class="modal-header border-bottom">
                    <div>
                        <span class="badge bg-light text-secondary border mb-1" id="modalCatBadge">Kategori</span>
                        <h5 class="modal-title fw-bold mb-0" id="modalProdTitle">Nama Produk</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-4">
                        <div class="col-md-5">
                            <div class="rounded-3 overflow-hidden border bg-light" style="aspect-ratio: 4/5;">
                                <img id="modalProdImg" src="" alt="" style="width:100%; height:100%; object-fit:cover; display:block;">
                            </div>
                        </div>
                        <div class="col-md-7 d-flex flex-column">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <div class="fs-4 fw-bold" style="color:var(--brand);" id="modalProdPrice">Rp 0</div>
                                <span class="badge rounded-pill px-3 py-2 fw-semibold" id="modalStatusBadge">Tersedia</span>
                            </div>
                            <div class="small text-secondary mb-3 p-2 rounded-2 bg-light border">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                <span id="modalRackLocation">Lokasi Rak</span>
                                <span class="ms-2 text-dark fw-semibold" id="modalTotalStock"></span>
                            </div>
                            <p class="small text-secondary mb-3" id="modalProdDesc"></p>

                            <h6 class="small fw-bold text-uppercase text-muted mb-2">Stok Ukuran &amp; Warna Tersedia</h6>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light small">
                                        <tr>
                                            <th>Ukuran</th>
                                            <th>Warna</th>
                                            <th class="text-end">Sisa Stok</th>
                                        </tr>
                                    </thead>
                                    <tbody id="modalVariantsBody" class="small"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <span class="small text-muted me-auto"><i class="bi bi-info-circle me-1"></i>Kunjungi toko atau hubungi kasir untuk pembelian.</span>
                    <button type="button" class="btn btn-secondary rounded-3 px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const BASE_URL = <?= json_encode($baseUrl) ?>;
        let currentProducts = <?= json_encode($initialPublicProducts, JSON_UNESCAPED_UNICODE) ?>;
        let selectedCategory = '';
        let pollCountdown = 5;
        let pollTimer = null;

        const rackLocationMap = {
            'Kemeja': 'Zona A — Gantungan Display 1',
            'Blus': 'Zona A — Gantungan Display 2',
            'Gamis': 'Zona B — Gantungan Utama (Gamis/Abaya)',
            'Jaket & Outer': 'Zona B — Gantungan Outer & Jaket',
            'Rok': 'Zona C — Rak Susun Lipat 1',
            'Celana Jeans': 'Zona C — Rak Display Denim',
            'Celana Kain': 'Zona D — Gantungan Celana Formal',
            'Knitwear & Kaos': 'Zona D — Rak Lipat Knitwear & Kaos',
            'Manset': 'Zona E — Etalase Aksesori Kaca 1',
            'Legging': 'Zona E — Etalase Aksesori Kaca 2'
        };

        const formatRp = (num) => 'Rp ' + Number(num).toLocaleString('id-ID');
        const escHtml = (str) => String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        function getAvailabilityMeta(p) {
            if (Number(p.total_stock) <= 0) {
                return { label: 'Stok Habis', badgeClass: 'badge-stock-habis' };
            }
            if (p.overall_status === 'kritis') {
                return { label: 'Hampir Habis', badgeClass: 'badge-stock-kritis' };
            }
            if (p.overall_status === 'menipis') {
                return { label: 'Stok Terbatas', badgeClass: 'badge-stock-menipis' };
            }
            return { label: 'Tersedia', badgeClass: 'badge-stock-aman' };
        }

        function renderStoreProducts(products) {
            const grid = document.getElementById('storeProductGrid');
            if (!products || products.length === 0) {
                grid.innerHTML = `
                    <div class="col-12">
                        <div class="bg-white border rounded-4 p-5 text-center text-muted">
                            <i class="bi bi-bag-x fs-1 d-block mb-2 text-secondary"></i>
                            <div class="fw-semibold text-dark mb-1">Produk tidak ditemukan</div>
                            <div class="small">Coba ubah kata kunci pencarian atau pilih kategori lain.</div>
                        </div>
                    </div>
                `;
                return;
            }

            let html = '';
            products.forEach((p, idx) => {
                const avail = getAvailabilityMeta(p);
                const rack = rackLocationMap[p.category_name] || 'Rak Display Utama Toko';
                const imgUrl = p.image ? `${BASE_URL}/public/uploads/products/${encodeURIComponent(p.image)}` : '';
                const imgHtml = imgUrl
                    ? `<img src="${imgUrl}" alt="${escHtml(p.product_name)}" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="w-100 h-100 align-items-center justify-content-center text-muted" style="display:none;"><i class="bi bi-bag fs-1"></i></div>`
                    : `<div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted"><i class="bi bi-bag fs-1"></i></div>`;

                const previewVariants = (p.variants || []).slice(0, 4).map(v => {
                    const isOut = Number(v.stock) <= 0;
                    return `<span class="variant-chip ${isOut ? 'empty' : ''}">${escHtml(v.size)} &middot; ${escHtml(v.color)} <strong>(${v.stock})</strong></span>`;
                }).join('');

                const moreCount = (p.variants || []).length > 4 ? (p.variants.length - 4) : 0;
                const moreBadge = moreCount > 0 ? `<span class="variant-chip">+${moreCount} varian</span>` : '';

                html += `
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                        <article class="store-card">
                            <div class="store-photo-wrap" onclick="openProductDetail(${idx})">
                                ${imgHtml}
                                <div class="photo-badge-top">
                                    <span class="badge-cat-overlay">${escHtml(p.category_name)}</span>
                                    <span class="badge rounded-pill px-2 py-1 fw-semibold ${avail.badgeClass}" style="font-size:0.72rem;">
                                        ${avail.label}
                                    </span>
                                </div>
                            </div>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <h2 class="h6 fw-bold text-dark mb-1" style="line-height:1.35;">${escHtml(p.product_name)}</h2>
                                <div class="fw-bold mb-2" style="color:var(--brand); font-size:1.05rem;">${formatRp(p.price)}</div>
                                <p class="small text-secondary line-clamp-2 mb-2" style="font-size:0.8rem;">
                                    ${escHtml(p.description || 'Koleksi pakaian wanita berkualitas dari Yunda Fashion.')}
                                </p>
                                <div class="small text-muted mb-2" style="font-size:0.74rem;">
                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>${escHtml(rack)}
                                </div>
                                <div class="d-flex flex-wrap gap-1 mb-3 mt-auto">
                                    ${previewVariants}${moreBadge}
                                </div>
                                <button type="button" class="btn btn-detail w-100" onclick="openProductDetail(${idx})">
                                    <i class="bi bi-eye me-1"></i> Lihat Detail &amp; Stok (${p.total_stock} pcs)
                                </button>
                            </div>
                        </article>
                    </div>
                `;
            });

            grid.innerHTML = html;
        }

        function openProductDetail(index) {
            const p = currentProducts[index];
            if (!p) return;

            const avail = getAvailabilityMeta(p);
            const rack = rackLocationMap[p.category_name] || 'Rak Display Utama Toko';

            document.getElementById('modalCatBadge').textContent = p.category_name;
            document.getElementById('modalProdTitle').textContent = p.product_name;
            document.getElementById('modalProdPrice').textContent = formatRp(p.price);

            const statusBadge = document.getElementById('modalStatusBadge');
            statusBadge.textContent = avail.label;
            statusBadge.className = `badge rounded-pill px-3 py-2 fw-semibold ${avail.badgeClass}`;

            document.getElementById('modalRackLocation').textContent = rack;
            document.getElementById('modalTotalStock').textContent = `• Total ${p.total_stock} pcs`;
            document.getElementById('modalProdDesc').textContent = p.description || 'Koleksi pakaian wanita pilihan di toko Yunda Fashion.';

            const imgEl = document.getElementById('modalProdImg');
            imgEl.src = p.image ? `${BASE_URL}/public/uploads/products/${encodeURIComponent(p.image)}` : '';
            imgEl.alt = p.product_name;

            const tbody = document.getElementById('modalVariantsBody');
            tbody.innerHTML = (p.variants || []).map(v => {
                const st = Number(v.stock);
                const badgeCls = st <= 0 ? 'bg-secondary-subtle text-secondary'
                    : (v.status_indicator === 'kritis' ? 'bg-danger-subtle text-danger'
                    : (v.status_indicator === 'menipis' ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success'));
                const stockText = st <= 0 ? 'Habis' : `${st} pcs`;
                return `
                    <tr>
                        <td class="fw-semibold text-dark">${escHtml(v.size)}</td>
                        <td>${escHtml(v.color)}</td>
                        <td class="text-end"><span class="badge ${badgeCls} rounded-pill px-2 py-1">${stockText}</span></td>
                    </tr>
                `;
            }).join('') || '<tr><td colspan="3" class="text-center text-muted">Belum ada data varian.</td></tr>';

            new bootstrap.Modal(document.getElementById('productDetailModal')).show();
        }

        async function loadPublicCatalog() {
            const q = document.getElementById('storeSearch').value;
            const status = document.getElementById('storeStatus').value;

            try {
                const res = await fetch(`${BASE_URL}/digital-twin/public-api?category_id=${encodeURIComponent(selectedCategory)}&keyword=${encodeURIComponent(q)}&status=${encodeURIComponent(status)}`);
                const data = await res.json();
                if (data.success) {
                    currentProducts = data.products;
                    renderStoreProducts(currentProducts);
                    document.getElementById('statTotalProducts').textContent = data.summary.total_products;
                    document.getElementById('statTotalStock').textContent = data.summary.total_stock;
                    document.getElementById('pollTime').textContent = data.timestamp;
                }
            } catch (e) {
                console.error('Public Digital Twin sync error:', e);
            }
        }

        function initPublicPolling() {
            if (pollTimer) clearInterval(pollTimer);
            let s = pollCountdown;
            pollTimer = setInterval(() => {
                s--;
                const lbl = document.getElementById('pollSec');
                if (lbl) lbl.textContent = s + 's';
                if (s <= 0) {
                    s = pollCountdown;
                    loadPublicCatalog();
                }
            }, 1000);
        }

        document.querySelectorAll('#categoryPills .cat-pill').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('#categoryPills .cat-pill').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                selectedCategory = this.dataset.cat;
                loadPublicCatalog();
            });
        });

        document.getElementById('storeSearch').addEventListener('input', loadPublicCatalog);
        document.getElementById('storeStatus').addEventListener('change', loadPublicCatalog);
        document.getElementById('btnRefreshNow').addEventListener('click', () => {
            loadPublicCatalog();
            initPublicPolling();
        });

        renderStoreProducts(currentProducts);
        initPublicPolling();
    </script>
</body>
</html>
