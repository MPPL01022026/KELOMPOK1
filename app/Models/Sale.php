<?php
namespace App\Models;

use App\Config\Database;
use App\Core\Model;
use Exception;
use PDO;

class Sale extends Model
{
    /**
     * Menghasilkan nomor invoice unik berurutan harian: INV-YYYYMMDD-XXXX
     */
    public function generateInvoiceNumber(): string
    {
        $dateStr = date('Ymd');
        $prefix = "INV-{$dateStr}-";

        $stmt = $this->db->prepare("
            SELECT invoice_number 
            FROM sales 
            WHERE invoice_number LIKE ? 
            ORDER BY id DESC 
            LIMIT 1
        ");
        $stmt->execute([$prefix . '%']);
        $lastInvoice = $stmt->fetchColumn();

        if ($lastInvoice) {
            $lastSeq = (int)substr($lastInvoice, -4);
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Memproses transaksi penjualan POS dengan Database Transaction
     * Menjamin atomicity, pengecekan stok FOR UPDATE, dan pencatatan stock_movements
     */
    public function processSale(int $userId, float $totalAmount, float $paidAmount, float $changeAmount, array $items): array
    {
        if (empty($items)) {
            throw new Exception("Keranjang belanja masih kosong.");
        }

        // Gabungkan kuantitas per variant_id untuk mencegah bypass stok lewat duplikat item
        $aggregatedItems = [];
        foreach ($items as $item) {
            $variantId = (int)($item['variant_id'] ?? 0);
            $qty = (int)($item['quantity'] ?? 0);

            if ($variantId <= 0 || $qty <= 0) {
                throw new Exception("Item atau jumlah produk tidak valid.");
            }

            if (!isset($aggregatedItems[$variantId])) {
                $aggregatedItems[$variantId] = 0;
            }
            $aggregatedItems[$variantId] += $qty;
        }

        // Mulai MySQL Transaction
        $this->db->beginTransaction();

        try {
            $forUpdate = Database::isSqlite() ? '' : 'FOR UPDATE';
            $lockStmt = $this->db->prepare("
                SELECT v.id, v.stock, v.size, v.color, p.product_name, p.price, p.status
                FROM product_variants v
                JOIN products p ON p.id = v.product_id
                WHERE v.id = ?
                {$forUpdate}
            ");

            $calculatedTotal = 0.0;
            $preparedItems = [];

            // 1. Kunci baris varian, validasi stok & hitung total harga resmi dari database
            foreach ($aggregatedItems as $variantId => $qty) {
                $lockStmt->execute([$variantId]);
                $variant = $lockStmt->fetch();

                if (!$variant) {
                    throw new Exception("Varian produk ID #{$variantId} tidak ditemukan.");
                }

                if (($variant['status'] ?? 'active') !== 'active') {
                    throw new Exception("Produk {$variant['product_name']} sedang non-aktif dan tidak dapat dijual.");
                }

                $currentStock = (int)$variant['stock'];

                // TC-06: Membeli produk melebihi stok -> Transaksi ditolak
                if ($qty > $currentStock) {
                    throw new Exception("Stok tidak mencukupi untuk {$variant['product_name']} (Ukuran: {$variant['size']}, Warna: {$variant['color']}). Tersedia: {$currentStock} pcs, Diminta: {$qty} pcs.");
                }

                $unitPrice = (float)$variant['price'];
                $subtotal = $unitPrice * $qty;
                $calculatedTotal += $subtotal;

                $preparedItems[] = [
                    'variant_id' => $variantId,
                    'qty' => $qty,
                    'current_stock' => $currentStock,
                    'new_stock' => $currentStock - $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            $calculatedTotal = round($calculatedTotal, 2);
            if ($paidAmount < $calculatedTotal) {
                throw new Exception("Jumlah uang pembayaran kurang dari total belanja.");
            }

            $actualChange = round($paidAmount - $calculatedTotal, 2);
            $invoiceNumber = $this->generateInvoiceNumber();

            // 2. Simpan header penjualan (Sales) dengan total & kembalian tervalidasi server
            $saleStmt = $this->db->prepare("
                INSERT INTO sales (invoice_number, user_id, total_amount, paid_amount, change_amount, payment_method, created_at)
                VALUES (?, ?, ?, ?, ?, 'cash', NOW())
            ");
            $saleStmt->execute([
                $invoiceNumber,
                $userId,
                $calculatedTotal,
                $paidAmount,
                $actualChange
            ]);
            $saleId = $this->lastInsertIdFor('sales');

            $updateStockStmt = $this->db->prepare("
                UPDATE product_variants 
                SET stock = ? 
                WHERE id = ?
            ");

            $itemStmt = $this->db->prepare("
                INSERT INTO sale_items (sale_id, variant_id, quantity, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");

            $movementStmt = $this->db->prepare("
                INSERT INTO stock_movements 
                (variant_id, user_id, movement_type, quantity, stock_before, stock_after, reference_type, reference_id, created_at)
                VALUES (?, ?, 'sale', ?, ?, ?, 'sale', ?, NOW())
            ");

            // 3. Perbarui stok, simpan item & catat mutasi stok
            foreach ($preparedItems as $pItem) {
                $updateStockStmt->execute([$pItem['new_stock'], $pItem['variant_id']]);

                $itemStmt->execute([
                    $saleId,
                    $pItem['variant_id'],
                    $pItem['qty'],
                    $pItem['unit_price'],
                    $pItem['subtotal']
                ]);

                $movementStmt->execute([
                    $pItem['variant_id'],
                    $userId,
                    -$pItem['qty'],
                    $pItem['current_stock'],
                    $pItem['new_stock'],
                    $saleId
                ]);
            }

            // Commit transaksi jika semua valid
            $this->db->commit();

            return [
                'success' => true,
                'sale_id' => $saleId,
                'invoice_number' => $invoiceNumber,
                'total_amount' => $calculatedTotal,
                'paid_amount' => $paidAmount,
                'change_amount' => $actualChange,
                'message' => 'Transaksi berhasil diproses.'
            ];
        } catch (Exception $e) {
            // Rollback jika terjadi kesalahan atau stok tidak cukup
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT s.*, u.name AS cashier_name, u.username AS cashier_username
            FROM sales s
            JOIN users u ON u.id = s.user_id
            WHERE s.id = ?
        ");
        $stmt->execute([$id]);
        $sale = $stmt->fetch();

        if ($sale) {
            $itemsStmt = $this->db->prepare("
                SELECT 
                    si.*, 
                    v.size, v.color,
                    p.product_name,
                    c.category_name
                FROM sale_items si
                JOIN product_variants v ON v.id = si.variant_id
                JOIN products p ON p.id = v.product_id
                JOIN categories c ON c.id = p.category_id
                WHERE si.sale_id = ?
            ");
            $itemsStmt->execute([$id]);
            $sale['items'] = $itemsStmt->fetchAll();
        }

        return $sale ?: null;
    }

    public function getSalesHistory(?string $startDate = null, ?string $endDate = null, ?int $userId = null, int $limit = 100): array
    {
        $sql = "
            SELECT 
                s.*, 
                u.name AS cashier_name,
                COUNT(si.id) AS total_items_count,
                COALESCE(SUM(si.quantity), 0) AS total_qty_sold
            FROM sales s
            JOIN users u ON u.id = s.user_id
            LEFT JOIN sale_items si ON si.sale_id = s.id
            WHERE 1=1
        ";
        $params = [];

        if ($startDate) {
            $sql .= " AND DATE(s.created_at) >= ?";
            $params[] = $startDate;
        }

        if ($endDate) {
            $sql .= " AND DATE(s.created_at) <= ?";
            $params[] = $endDate;
        }

        if ($userId) {
            $sql .= " AND s.user_id = ?";
            $params[] = $userId;
        }

        $sql .= " GROUP BY s.id, u.name ORDER BY s.id DESC LIMIT ?";
        $params[] = $limit;

        $stmt = $this->db->prepare($sql);
        // Bind integer parameter untuk LIMIT
        foreach ($params as $idx => $val) {
            $paramType = ($idx === count($params) - 1) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($idx + 1, $val, $paramType);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getTodaySummary(): array
    {
        $todayDate = date('Y-m-d');
        $stmt = $this->db->prepare("
            SELECT 
                COALESCE(SUM(total_amount), 0) AS today_omzet,
                COUNT(id) AS today_transactions
            FROM sales
            WHERE DATE(created_at) = ?
        ");
        $stmt->execute([$todayDate]);
        $today = $stmt->fetch();

        // Ambil juga total produk terjual hari ini
        $qtyStmt = $this->db->prepare("
            SELECT COALESCE(SUM(si.quantity), 0) AS today_qty
            FROM sale_items si
            JOIN sales s ON s.id = si.sale_id
            WHERE DATE(s.created_at) = ?
        ");
        $qtyStmt->execute([$todayDate]);
        $todayQty = $qtyStmt->fetchColumn();

        $today['today_qty'] = (int)$todayQty;
        return $today;
    }

    public function getWeeklySalesChartData(): array
    {
        // 7 hari terakhir (kompatibel MySQL & SQLite)
        $since = date('Y-m-d 00:00:00', strtotime('-6 days'));
        $stmt = $this->db->prepare("
            SELECT 
                DATE(created_at) AS sale_date,
                COALESCE(SUM(total_amount), 0) AS daily_revenue,
                COUNT(id) AS transaction_count
            FROM sales
            WHERE created_at >= ?
            GROUP BY DATE(created_at)
            ORDER BY DATE(created_at) ASC
        ");
        $stmt->execute([$since]);
        $rows = $stmt->fetchAll();

        // Buat array 7 hari berurutan lengkap
        $chartLabels = [];
        $chartRevenues = [];
        $chartTransactions = [];

        $map = [];
        foreach ($rows as $r) {
            $map[$r['sale_date']] = $r;
        }

        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $label = date('d M', strtotime("-$i days"));
            $chartLabels[] = $label;
            $chartRevenues[] = (float)($map[$date]['daily_revenue'] ?? 0);
            $chartTransactions[] = (int)($map[$date]['transaction_count'] ?? 0);
        }

        return [
            'labels' => $chartLabels,
            'revenues' => $chartRevenues,
            'transactions' => $chartTransactions
        ];
    }

    public function getTopSellingProducts(int $limit = 5): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                p.id,
                p.product_name,
                c.category_name,
                p.price,
                COALESCE(SUM(si.quantity), 0) AS total_sold,
                COALESCE(SUM(si.subtotal), 0) AS total_revenue
            FROM sale_items si
            JOIN product_variants v ON v.id = si.variant_id
            JOIN products p ON p.id = v.product_id
            JOIN categories c ON c.id = p.category_id
            GROUP BY p.id, p.product_name, c.category_name, p.price
            ORDER BY total_sold DESC, total_revenue DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
