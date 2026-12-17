<?php
class Inventory {
    public static function items($pdo, $opts = []) {
        $sql = "SELECT p.*, c.name as category_name, s.name as supplier_name FROM products p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN suppliers s ON p.supplier_id = s.id WHERE 1=1";
        $params = [];
        if (!empty($opts['search'])) {
            $sql .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode = ?)";
            $like = '%' . $opts['search'] . '%';
            $params[] = $like; $params[] = $like; $params[] = $opts['search'];
        }
        if (!empty($opts['category_id'])) { $sql .= " AND p.category_id = ?"; $params[] = $opts['category_id']; }
        if (!empty($opts['low_stock'])) { $sql .= " AND p.stock_quantity <= p.reorder_level"; }
        $sql .= " ORDER BY p.name LIMIT " . intval($opts['limit'] ?? 500);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    public static function item($pdo, $id) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public static function create($pdo, $data) {
        $id = bin2hex(random_bytes(16));
        $sku = !empty($data['sku']) ? $data['sku'] : ('SKU-' . strtoupper(substr(md5($id), 0, 6)));
        $pdo->prepare("INSERT INTO products (id, name, sku, barcode, description, category_id, supplier_id, cost_price, selling_price, tax_rate, discount_percent, stock_quantity, reorder_level, unit, hsn_code) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([
                $id,
                $data['name'],
                $sku,
                $data['barcode'] ?? '',
                $data['description'] ?? '',
                !empty($data['category_id']) ? $data['category_id'] : null,
                !empty($data['supplier_id']) ? $data['supplier_id'] : null,
                $data['cost_price'] ?? 0,
                $data['selling_price'] ?? 0,
                $data['tax_rate'] ?? 0,
                $data['discount_percent'] ?? 0,
                $data['stock_quantity'] ?? 0,
                $data['reorder_level'] ?? 10,
                $data['unit'] ?? 'pcs',
                $data['hsn_code'] ?? ''
            ]);
        return $id;
    }
    public static function update($pdo, $id, $data) {
        $allowed = ['name','sku','barcode','description','category_id','supplier_id','cost_price','selling_price','tax_rate','discount_percent','stock_quantity','reorder_level','unit','weight','expiry_date','batch_number','hsn_code','is_active'];
        $updates = []; $params = [];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) { $updates[] = "$f = ?"; $params[] = $data[$f] === '' ? null : $data[$f]; }
        }
        if ($updates) {
            $params[] = $id;
            $pdo->prepare("UPDATE products SET " . implode(',', $updates) . " WHERE id = ?")->execute($params);
        }
    }
    public static function delete($pdo, $id) {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    }
    public static function adjustStock($pdo, $productId, $quantity, $type, $refType = null, $refId = null, $notes = '', $userId = null) {
        $id = bin2hex(random_bytes(16));
        $pdo->prepare("INSERT INTO inventory_movements (id, product_id, type, quantity, notes, reference_type, reference_id, created_by) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$id, $productId, $type, $quantity, $notes, $refType, $refId, $userId]);
        $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?")->execute([$quantity, $productId]);
    }
    public static function categories($pdo) {
        return $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    }
    public static function suppliers($pdo) {
        return $pdo->query("SELECT * FROM suppliers WHERE is_active = 1 ORDER BY name")->fetchAll();
    }
    public static function stats($pdo) {
        $stats = [];
        $stats['total_items'] = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        $stats['low_stock'] = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= reorder_level AND stock_quantity > 0")->fetchColumn();
        $stats['out_of_stock'] = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= 0")->fetchColumn();
        $stats['categories'] = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        $stats['total_value'] = $pdo->query("SELECT SUM(stock_quantity * cost_price) FROM products")->fetchColumn() ?: 0;
        return $stats;
    }
}
