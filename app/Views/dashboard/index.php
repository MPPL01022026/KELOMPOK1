<?php use App\Config\App; ?>

<style>
    .kpi-card {
        background: #fff;
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 14px;
        padding: 1.1rem 1.25rem;
        height: 100%;
        position: relative;
        overflow: hidden;
        transition: box-shadow 0.18s, transform 0.18s;
    }
    .kpi-card:hover {
        box-shadow: 0 6px 20px rgba(0,0,0,0.07);
        transform: translateY(-2px);
    }
    .kpi-icon {
        width: 42px; height: 42px;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .kpi-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #64748b;
    }
    .kpi-value {
        font-size: 1.5rem;
        font-weight: 800;
        line-height: 1.1;
        color: #0f172a;
        margin: 0.2rem 0 0.3rem;
    }
</style>

<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h5 class="fw-bold text-dark mb-0">Dashboard Monitoring Toko</h5>
            <p class="text-secondary small mb-0 mt-1">Performa penjualan & status persediaan Yunda Fashion hari ini.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= $baseUrl ?>/pos" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1 fw-semibold px-3" style="background:#be123c; border:none;">
                <i class="bi bi-calculator"></i> Kasir POS
            </a>
            <a href="<?= $baseUrl ?>/digital-twin" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1 fw-semibold px-3">
                <i class="bi bi-cpu text-info"></i> Etalase Digital Twin
            </a>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="kpi-label">Omzet Hari Ini</span>
                    <div class="kpi-icon" style="background:#fef2f2; color:#be123c;"><i class="bi bi-graph-up-arrow"></i></div>
                </div>
                <div class="kpi-value"><?= App::formatRupiah($todaySummary['today_omzet']) ?></div>
                <span class="badge bg-success-subtle text-success border border-success-subtle small fw-normal">
                    <i class="bi bi-arrow-up-right"></i> Aktif
                </span>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="kpi-label">Transaksi Hari Ini</span>
                    <div class="kpi-icon" style="background:#f0fdf4; color:#16a34a;"><i class="bi bi-receipt-cutoff"></i></div>
                </div>
                <div class="kpi-value"><?= number_format($todaySummary['today_transactions']) ?></div>
                <span class="text-muted small"><?= number_format($todaySummary['today_qty']) ?> pcs terjual</span>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi-card" style="border-left: 3px solid #ef4444;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="kpi-label">Stok Kritis</span>
                    <div class="kpi-icon" style="background:#fef2f2; color:#ef4444;"><i class="bi bi-exclamation-triangle"></i></div>
                </div>
                <div class="kpi-value text-danger"><?= number_format($criticalCount) ?></div>
                <a href="<?= $baseUrl ?>/stock/restock" class="text-danger small fw-semibold text-decoration-none">
                    Restok sekarang <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="kpi-label">Digital Twin</span>
                    <div class="kpi-icon" style="background:#ecfdf5; color:#059669;"><i class="bi bi-cpu"></i></div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-1 mb-1">
                    <span class="pulse-live"></span>
                    <span class="fw-bold text-dark fs-6">Live Sinkron</span>
                </div>
                <span class="text-muted small">Representasi rak fisik aktif</span>
            </div>
        </div>
    </div>

    <!-- Charts & Stok Alert -->
    <div class="row g-3 mb-4">
        <!-- Grafik Tren Penjualan -->
        <div class="col-lg-8">
            <div class="clean-card p-3 p-md-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Tren Penjualan 7 Hari Terakhir</h6>
                        <small class="text-muted">Omzet harian toko Yunda Fashion</small>
                    </div>
                    <span class="badge bg-light text-secondary border small">Mingguan</span>
                </div>
                <div style="height: 220px; position: relative;">
                    <canvas id="weeklySalesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Varian Stok Kritis -->
        <div class="col-lg-4">
            <div class="clean-card p-3 p-md-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold text-dark mb-0">Perhatian Persediaan</h6>
                    <a href="<?= $baseUrl ?>/stock/restock" class="btn btn-sm btn-outline-danger py-0 px-2 small rounded">Restok</a>
                </div>
                <small class="text-muted d-block mb-3">Varian dengan stok &le; 3 pcs</small>

                <?php if (empty($criticalVariants)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>
                        <span class="text-muted small">Semua stok dalam kondisi aman.</span>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach (array_slice($criticalVariants, 0, 5) as $cv): ?>
                            <div class="d-flex align-items-center justify-content-between p-2 rounded-2" style="background:#fef2f2; border:1px solid #fecaca;">
                                <div style="max-width:65%; min-width:0;">
                                    <strong class="d-block text-dark small text-truncate"><?= htmlspecialchars($cv['product_name']) ?></strong>
                                    <span class="badge bg-white text-muted border" style="font-size:0.68rem;"><?= htmlspecialchars($cv['size']) ?> | <?= htmlspecialchars($cv['color']) ?></span>
                                </div>
                                <span class="badge bg-danger text-white fw-bold px-2 py-1" style="font-size:0.78rem;"><?= $cv['stock'] ?> pcs</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Top 5 Products & Recent Sales -->
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="clean-card p-3 p-md-4 h-100">
                <h6 class="fw-bold text-dark mb-3">5 Produk Terlaris</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Produk</th>
                                <th>Kategori</th>
                                <th class="text-center">Terjual</th>
                                <th class="text-end">Omzet</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <?php if (empty($topProducts)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data penjualan.</td></tr>
                            <?php else: ?>
                                <?php foreach ($topProducts as $tp): ?>
                                    <tr>
                                        <td><strong class="text-dark"><?= htmlspecialchars($tp['product_name']) ?></strong></td>
                                        <td><span class="badge bg-light text-muted border"><?= htmlspecialchars($tp['category_name']) ?></span></td>
                                        <td class="text-center fw-semibold"><?= number_format($tp['total_sold']) ?> pcs</td>
                                        <td class="text-end text-success fw-semibold"><?= App::formatRupiah($tp['total_revenue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="clean-card p-3 p-md-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold text-dark mb-0">Transaksi Terakhir</h6>
                    <a href="<?= $baseUrl ?>/transactions" class="small text-danger text-decoration-none fw-semibold">
                        Semua <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>No. Invoice</th>
                                <th>Kasir</th>
                                <th>Waktu</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <?php if (empty($recentSales)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada transaksi.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentSales as $rs): ?>
                                    <tr>
                                        <td><span class="fw-semibold text-danger"><?= htmlspecialchars($rs['invoice_number']) ?></span></td>
                                        <td><?= htmlspecialchars($rs['cashier_name']) ?></td>
                                        <td class="text-muted"><?= App::formatTanggalPendek($rs['created_at']) ?></td>
                                        <td class="text-end fw-bold"><?= App::formatRupiah($rs['total_amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('weeklySalesChart');
        if (!ctx) return;

        const labels = <?= json_encode($chartData['labels'] ?? []) ?>;
        const revenues = <?= json_encode($chartData['revenues'] ?? []) ?>;

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Omzet Harian (Rp)',
                    data: revenues,
                    borderColor: '#be123c',
                    backgroundColor: 'rgba(190, 18, 60, 0.05)',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#be123c',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(v) {
                                if (v >= 1000000) return (v / 1000000) + ' Jt';
                                if (v >= 1000) return (v / 1000) + ' Rb';
                                return v;
                            }
                        },
                        grid: { color: '#f1f5f9' }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    });
</script>
