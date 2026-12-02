<?php use App\Config\App; ?>

<style>
    .twin-item-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px;
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        height: 100%;
        position: relative;
        overflow: hidden;
    }

    .twin-item-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
        transform: translateY(-2px);
    }

    .twin-card-top {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        margin-bottom: 12px;
    }

    .twin-thumb-wrap {
        width: 72px;
        height: 90px;
        aspect-ratio: 4 / 5;
        flex-shrink: 0;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .twin-thumb-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.25s ease;
    }

    .twin-item-card:hover .twin-thumb-wrap img {
        transform: scale(1.04);
    }

    .twin-card-stripe-aman {
        border-top: 4px solid #10b981 !important;
    }

    .twin-card-stripe-menipis {
        border-top: 4px solid #f59e0b !important;
    }

    .twin-card-stripe-kritis {
        border-top: 4px solid #e11d48 !important;
    }

    .twin-badge-aman {
        background-color: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }

    .twin-badge-menipis {
        background-color: #fffbeb;
        color: #92400e;
        border: 1px solid #fde68a;
    }

    .twin-badge-kritis {
        background-color: #fff1f2;
        color: #9f1239;
        border: 1px solid #fecdd3;
    }

    .pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #10b981;
        display: inline-block;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        animation: pulseAnimation 1.8s infinite;
    }

    @keyframes pulseAnimation {
        0% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        }
        70% {
            transform: scale(1);
            box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
        }
        100% {
            transform: scale(0.95);
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
        }
    }
</style>

<div class="container-fluid px-0">
    <!-- Header -->
    <div class="row align-items-center mb-3">
        <div class="col-md-6">
            <h5 class="fw-bold text-dark mb-1">Etalase Digital Twin — Pemantauan Rak Fisik Toko</h5>
            <p class="text-secondary small mb-0">Kembaran virtual stok fisik rak & gantungan pakaian toko Yunda Fashion secara real-time.</p>
        </div>
        <div class="col-md-6 text-md-end mt-2 mt-md-0 d-flex align-items-center justify-content-md-end gap-2">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 bg-white border rounded-pill small text-muted shadow-sm">
                <span class="pulse-dot"></span>
                <span class="fw-semibold text-dark">Live Sync:</span>
                <span>Refresh <strong id="pollSec">5s</strong></span>
                <span class="ms-1 text-muted">(Update: <span id="pollTime"><?= date('H:i:s') ?></span>)</span>
            </div>
            <button class="btn btn-sm btn-light border rounded-pill px-3 py-1 fw-medium shadow-sm" id="btnSyncNow">
                <i class="bi bi-arrow-repeat me-1"></i> Sinkronkan
            </button>
        </div>
    </div>

    <!-- Banner Konseptual Digital Twin (Bukti Ilmiah Sinkronisasi Fisik-ke-Digital) -->
    <div class="alert alert-light border rounded-3 p-3 mb-3 d-flex align-items-start gap-3 shadow-sm" style="background:#ffffff;">
        <div class="rounded-3 p-2 bg-danger-subtle text-danger d-flex align-items-center justify-content-center" style="width:40px; height:40px; flex-shrink:0;">
            <i class="bi bi-bounding-box fs-5"></i>
        </div>
        <div class="flex-grow-1 small">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong class="text-dark">Arsitektur Digital Twin: Retail & Inventory Virtual Shelf</strong>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0" style="font-size:0.72rem;">
                    <i class="bi bi-broadcast me-1"></i>Koneksi Dua Arah Aktif
                </span>
            </div>
            <p class="text-muted mb-0">
                Setiap mutasi fisik di toko (penjualan kasir POS & penerimaan barang restock) langsung merefleksikan kondisi keterisian rak fisik di bawah ini secara instan via Auto-Polling 5 detik tanpa perlu reload halaman.
            </p>
        </div>
    </div>

    <!-- 3 Summary Metrics -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="clean-card p-3 border-start border-4 border-success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Rak Kondisi Aman (&ge; 10 pcs)</span>
                        <h4 class="fw-bold text-dark mb-0" id="cntAman">0 <small class="text-muted fs-6 fw-normal">produk</small></h4>
                    </div>
                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i>Stok Cukup</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="clean-card p-3 border-start border-4 border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Rak Persediaan Menipis (4–9 pcs)</span>
                        <h4 class="fw-bold text-dark mb-0" id="cntMenipis">0 <small class="text-muted fs-6 fw-normal">produk</small></h4>
                    </div>
                    <span class="badge bg-warning-subtle text-warning rounded-pill px-2 py-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Siap Restok</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="clean-card p-3 border-start border-4 border-danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Rak Persediaan Kritis (&le; 3 pcs)</span>
                        <h4 class="fw-bold text-dark mb-0" id="cntKritis">0 <small class="text-muted fs-6 fw-normal">produk</small></h4>
                    </div>
                    <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1"><i class="bi bi-exclamation-octagon-fill me-1"></i>Prioritas Order</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="clean-card p-3 mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" id="dtSearch" class="form-control border-start-0" placeholder="Filter nama pakaian / varian...">
                </div>
            </div>
            <div class="col-md-4">
                <select id="dtCategory" class="form-select">
                    <option value="">Semua Kategori Rak</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select id="dtStatus" class="form-select">
                    <option value="all">Semua Status Rak</option>
                    <option value="kritis">Hanya Kritis (&le; 3 pcs)</option>
                    <option value="menipis">Hanya Menipis (4–9 pcs)</option>
                    <option value="aman">Hanya Aman (&ge; 10 pcs)</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Digital Twin Showcase Grid -->
    <div class="row g-3" id="twinItemsContainer">
        <!-- Rendered via JS -->
    </div>
</div>

<script>
    let dtCountdown = 5;
    let dtTimer = null;
    const isAdminUser = <?= (($currentUser['role'] ?? '') === 'admin') ? 'true' : 'false' ?>;

    const formatRp = (num) => 'Rp ' + Number(num).toLocaleString('id-ID');
    const escHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    // Pemetaan Zona / Rak Fisik di Toko Yunda Fashion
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

    async function loadDigitalTwinData() {
        const cat = document.getElementById('dtCategory').value;
        const q = document.getElementById('dtSearch').value;
        const status = document.getElementById('dtStatus').value;

        try {
            const res = await fetch(`<?= $baseUrl ?>/digital-twin/api?category_id=${encodeURIComponent(cat)}&keyword=${encodeURIComponent(q)}&status=${encodeURIComponent(status)}`);
            const data = await res.json();

            if (data.success) {
                renderTwinCards(data.products);
                document.getElementById('cntAman').innerHTML = `${data.summary.aman_count} <small class="text-muted fs-6 fw-normal">produk</small>`;
                document.getElementById('cntMenipis').innerHTML = `${data.summary.menipis_count} <small class="text-muted fs-6 fw-normal">produk</small>`;
                document.getElementById('cntKritis').innerHTML = `${data.summary.critical_count} <small class="text-muted fs-6 fw-normal">produk</small>`;
                document.getElementById('pollTime').textContent = data.timestamp + ' WIB';
            }
        } catch (e) {
            console.error('Twin polling error:', e);
        }
    }

    function renderTwinCards(products) {
        const container = document.getElementById('twinItemsContainer');
        if (!products || products.length === 0) {
            container.innerHTML = `
                <div class="col-12 text-center py-5">
                    <div class="p-4 bg-white rounded-3 border text-muted small">
                        Tidak ada pakaian yang sesuai dengan filter pencarian.
                    </div>
                </div>
            `;
            return;
        }

        let html = '';
        products.forEach(p => {
            let badgeClass = 'twin-badge-aman';
            let cardStripeClass = 'twin-card-stripe-aman';
            let progressColor = 'bg-success';
            let capacityBadgeClass = 'bg-success-subtle text-success';

            if (p.overall_status === 'kritis') {
                badgeClass = 'twin-badge-kritis';
                cardStripeClass = 'twin-card-stripe-kritis';
                progressColor = 'bg-danger';
                capacityBadgeClass = 'bg-danger-subtle text-danger';
            } else if (p.overall_status === 'menipis') {
                badgeClass = 'twin-badge-menipis';
                cardStripeClass = 'twin-card-stripe-menipis';
                progressColor = 'bg-warning';
                capacityBadgeClass = 'bg-warning-subtle text-warning';
            }

            // Lokasi Rak Fisik Toko
            const rackLocation = rackLocationMap[p.category_name] || 'Zona Toko — Rak Display Utama';

            // Kapasitas Rak Fisik proporsional (25 pcs per varian / minimum 30 pcs, dibulatkan ke puluhan)
            const nominalCapacity = Math.max(30, p.variants.length * 25, Math.ceil(p.total_stock / 10) * 10);
            const fillPercent = Math.min(100, Math.round((p.total_stock / nominalCapacity) * 100));

            let variantsHtml = '';
            p.variants.forEach(v => {
                let vBadge = 'twin-badge-aman';
                if (v.status_indicator === 'kritis') vBadge = 'twin-badge-kritis';
                else if (v.status_indicator === 'menipis') vBadge = 'twin-badge-menipis';

                variantsHtml += `
                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-light small">
                        <div>
                            <span class="fw-semibold text-dark">${escHtml(v.size)}</span>
                            <span class="text-muted">(${escHtml(v.color)})</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge ${vBadge} rounded-pill px-2 py-0" style="font-size:0.75rem;">
                                ${v.stock} pcs
                            </span>
                            <span class="text-muted" style="font-size:0.7rem;">Min: ${v.min_stock}</span>
                        </div>
                    </div>
                `;
            });

            const thumbHtml = p.image
                ? `<img src="<?= $baseUrl ?>/public/uploads/products/${encodeURIComponent(p.image)}" alt="${escHtml(p.product_name)}" width="72" height="90" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"><span class="text-muted fs-4" style="display:none;"><i class="bi bi-bag" aria-hidden="true"></i></span>`
                : `<i class="bi bi-bag text-muted fs-4" aria-hidden="true"></i>`;

            const actionsHtml = isAdminUser ? `
                <div class="d-flex gap-2 mt-auto">
                    <a href="<?= $baseUrl ?>/stock/restock" class="btn btn-sm btn-light border flex-fill fw-semibold small text-dark" style="min-height:38px; display:inline-flex; align-items:center; justify-content:center;">
                        <i class="bi bi-box-arrow-in-down me-1"></i> Restok
                    </a>
                    <a href="<?= $baseUrl ?>/stock/adjustment" class="btn btn-sm btn-light border flex-fill fw-semibold small text-muted" style="min-height:38px; display:inline-flex; align-items:center; justify-content:center;">
                        <i class="bi bi-sliders me-1"></i> Penyesuaian
                    </a>
                </div>
            ` : '';

            html += `
                <div class="col-md-6 col-xl-4">
                    <div class="twin-item-card ${cardStripeClass}">
                        <!-- Baris Kategori & Status Kondisi Rak -->
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge bg-light text-secondary border small">${escHtml(p.category_name)}</span>
                            <span class="badge ${badgeClass} rounded-pill px-2 py-1 small fw-semibold">
                                ${escHtml(p.overall_label)}
                            </span>
                        </div>

                        <!-- Foto 4:5 + Nama Pakaian & Harga -->
                        <div class="twin-card-top">
                            <div class="twin-thumb-wrap">
                                ${thumbHtml}
                            </div>
                            <div class="flex-grow-1" style="min-width:0;">
                                <h6 class="fw-semibold text-dark mb-1" style="font-size:0.93rem; line-height:1.32;">${escHtml(p.product_name)}</h6>
                                <div class="fw-bold mb-1" style="color:#be123c; font-size:0.98rem;">${formatRp(p.price)}</div>
                                <div class="small text-muted">Total Fisik: <strong class="text-dark">${p.total_stock} pcs</strong></div>
                            </div>
                        </div>

                        <!-- Metafora Fisik: Lokasi Rak & Bar Keterisian Rak -->
                        <div class="p-2 mb-3 rounded bg-light border border-light-subtle">
                            <div class="d-flex justify-content-between align-items-center mb-1 gap-1">
                                <span class="small fw-semibold text-secondary text-truncate" style="font-size:0.72rem;" title="${escHtml(rackLocation)}">
                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>${escHtml(rackLocation)}
                                </span>
                                <span class="badge ${capacityBadgeClass} rounded-pill px-2 py-0 flex-shrink-0" style="font-size:0.68rem;">
                                    ${fillPercent}% Terisi
                                </span>
                            </div>
                            <div class="progress" style="height: 6px; background-color: #e2e8f0;">
                                <div class="progress-bar ${progressColor}" role="progressbar" style="width: ${fillPercent}%;"></div>
                            </div>
                            <div class="d-flex justify-content-between mt-1 text-muted" style="font-size:0.68rem;">
                                <span>Stok Rak: <strong>${p.total_stock} pcs</strong></span>
                                <span>Kapasitas: ${nominalCapacity} pcs</span>
                            </div>
                        </div>

                        <!-- Status Varian Ukuran & Warna -->
                        <div class="bg-light p-2 rounded-2 mb-3 flex-grow-1">
                            <span class="small fw-semibold text-muted d-block mb-1" style="font-size:0.72rem;">
                                <i class="bi bi-tag-fill me-1"></i>STATUS VARIAN DI RAK FISIK:
                            </span>
                            ${variantsHtml}
                        </div>

                        ${actionsHtml}
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
    }

    function initPolling() {
        if (dtTimer) clearInterval(dtTimer);
        let s = dtCountdown;

        dtTimer = setInterval(() => {
            s--;
            const lbl = document.getElementById('pollSec');
            if (lbl) lbl.textContent = s + 's';

            if (s <= 0) {
                s = dtCountdown;
                loadDigitalTwinData();
            }
        }, 1000);
    }

    document.getElementById('btnSyncNow').addEventListener('click', () => {
        loadDigitalTwinData();
        initPolling();
    });

    document.getElementById('dtSearch').addEventListener('input', loadDigitalTwinData);
    document.getElementById('dtCategory').addEventListener('change', loadDigitalTwinData);
    document.getElementById('dtStatus').addEventListener('change', loadDigitalTwinData);

    loadDigitalTwinData();
    initPolling();
</script>
