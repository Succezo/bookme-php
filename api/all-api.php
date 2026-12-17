<?php
require_once __DIR__ . "/../config/config.php";
require_once __DIR__ . "/../includes/functions.php";
/**
 * BookMe — Catch-all API for remaining endpoints
 */
$pdo = Database::getConnection();
$user = require_auth();
require_once __DIR__ . '/../includes/security_guard.php';
guard_api();

// ── Settings ────────────────────────────────────────────────
if ($resource === 'settings') {
    if ($method === 'GET') {
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = ?");
            $stmt->execute([$id]);
            json_response($stmt->fetch());
        }
        $stmt = $pdo->prepare("SELECT * FROM settings WHERE admin_id IS NULL OR admin_id = ?");
        $stmt->execute([$user['id']]);
        $settings = [];
        while ($row = $stmt->fetch()) $settings[$row['key_name']] = $row['value'];
        json_response($settings);
    }
    if ($method === 'PUT') {
        $data = get_json_input();
        $stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE key_name = ? AND (admin_id IS NULL OR admin_id = ?)");
        foreach ($data as $key => $value) {
            $stmt->execute([$value, $key, $user['id']]);
        }
        json_response(['message' => 'Settings saved']);
    }
}

// ── Pages ───────────────────────────────────────────────────
if ($resource === 'pages') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM pages WHERE admin_id = ? AND deleted_at IS NULL ORDER BY updated_at DESC");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        $data = get_json_input();
        $id = generate_token(16);
        $slug = $data['slug'] ?: slugify($data['title']);
        $stmt = $pdo->prepare("INSERT INTO pages (id, admin_id, title, slug, description, content, settings, theme, seo, custom_css) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id, $user['id'], $data['title'], $slug, $data['description'] ?? '', $data['content'] ?? '{}', $data['settings'] ?? '{}', $data['theme'] ?? '{}', $data['seo'] ?? '{}', $data['custom_css'] ?? '']);
        audit_log($user['id'], 'create', 'page', $id);
        json_response(['id' => $id, 'slug' => $slug], 201);
    }
}

if ($resource === 'pages' && $id) {
    if ($method === 'PUT') {
        $data = get_json_input();
        $fields = []; $params = [];
        foreach (['title','slug','description','content','settings','theme','seo','custom_css','is_published'] as $f) {
            if (isset($data[$f])) { $fields[] = "$f = ?"; $params[] = $data[$f]; }
        }
        $fields[] = 'updated_at = NOW()';
        $params[] = $id;
        $pdo->prepare("UPDATE pages SET " . implode(', ', $fields) . " WHERE id = ? AND admin_id = ?")->execute(array_merge($params, [$user['id']]));
        json_response(['message' => 'Page updated']);
    }
    if ($method === 'DELETE') {
        $pdo->prepare("UPDATE pages SET deleted_at = NOW() WHERE id = ? AND admin_id = ?")->execute([$id, $user['id']]);
        json_response(['message' => 'Page deleted']);
    }
}

if ($resource === 'pages' && $id && $sub === 'publish') {
    $pdo->prepare("UPDATE pages SET is_published = 1, published_at = NOW() WHERE id = ? AND admin_id = ?")->execute([$id, $user['id']]);
    json_response(['message' => 'Page published']);
}

// ── Notifications ───────────────────────────────────────────
if ($resource === 'notifications') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE admin_id = ? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($id && $method === 'PUT') {
        $data = get_json_input();
        if (isset($data['is_read'])) {
            $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND admin_id = ?")->execute([$id, $user['id']]);
        }
        json_response(['message' => 'Notification updated']);
    }
    if ($sub === 'unread-count' && $method === 'GET') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE admin_id = ? AND is_read = 0");
        $stmt->execute([$user['id']]);
        json_response(['count' => (int) $stmt->fetchColumn()]);
    }
}

// ── Media ───────────────────────────────────────────────────
if ($resource === 'media') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM media WHERE admin_id = ? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        if (isset($_FILES['file'])) {
            $result = upload_file($_FILES['file'], ALLOWED_IMAGE_TYPES, MAX_UPLOAD_SIZE);
            if ($result['success']) {
                $pdo->prepare("INSERT INTO media (id, admin_id, filename, original_name, mime_type, size, url) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([generate_token(16), $user['id'], $result['filename'], $_FILES['file']['name'], $result['type'], $result['size'], $result['path']]);
                json_response(['url' => $result['path']], 201);
            }
            json_response(['error' => $result['error']], 400);
        }
        json_response(['error' => 'No file uploaded'], 400);
    }
}

// ── Campaigns ───────────────────────────────────────────────
if ($resource === 'campaigns') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM campaigns WHERE admin_id = ? ORDER BY created_at DESC");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        $data = get_json_input();
        $id = generate_token(16);
        $pdo->prepare("INSERT INTO campaigns (id, admin_id, name, type, trigger_type, trigger_event, status, subject, body, audience) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$id, $user['id'], $data['name'], $data['type'] ?? 'drip', $data['trigger_type'] ?? 'manual', $data['trigger_event'] ?? '', $data['status'] ?? 'draft', $data['subject'] ?? '', $data['body'] ?? '', json_encode($data['audience'] ?? [])]);
        json_response(['id' => $id], 201);
    }
}

// ── Integrations ────────────────────────────────────────────
if ($resource === 'integrations') {
    $stmt = $pdo->prepare("SELECT * FROM integration_configs WHERE admin_id = ?");
    $stmt->execute([$user['id']]);
    json_response($stmt->fetchAll());
}

// ── Team ────────────────────────────────────────────────────
if ($resource === 'team') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT id, email, name, role, avatar, plan, created_at FROM admins WHERE id != ? AND deleted_at IS NULL");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        $data = get_json_input();
        $id = generate_token(16);
        $hash = password_hash($data['password'] ?? generate_token(16), PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO admins (id, email, password, name, role) VALUES (?, ?, ?, ?, ?)")
            ->execute([$id, strtolower($data['email']), $hash, $data['name'], $data['role'] ?? 'viewer']);
        json_response(['id' => $id], 201);
    }
}

// ── Webhooks ────────────────────────────────────────────────
if ($resource === 'webhooks') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM webhooks WHERE admin_id = ?");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        $data = get_json_input();
        $id = generate_token(16);
        $pdo->prepare("INSERT INTO webhooks (id, admin_id, url, events, secret) VALUES (?, ?, ?, ?, ?)")
            ->execute([$id, $user['id'], $data['url'], json_encode($data['events'] ?? []), $data['secret'] ?? '']);
        json_response(['id' => $id], 201);
    }
}

// ── Workflows ───────────────────────────────────────────────
if ($resource === 'workflows') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM workflows WHERE admin_id = ?");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        $data = get_json_input();
        $id = generate_token(16);
        $pdo->prepare("INSERT INTO workflows (id, admin_id, name, trigger_type, trigger_config, steps) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$id, $user['id'], $data['name'], $data['trigger_type'] ?? 'manual', json_encode($data['trigger_config'] ?? []), json_encode($data['steps'] ?? [])]);
        json_response(['id' => $id], 201);
    }
}

// ── Invoices ────────────────────────────────────────────────
if ($resource === 'invoices') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM invoices WHERE admin_id = ? ORDER BY created_at DESC");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        $data = get_json_input();
        $id = generate_token(16);
        $num = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
        $subtotal = $data['subtotal'] ?? 0;
        $taxRate = $data['tax_rate'] ?? 0;
        $tax = $subtotal * ($taxRate / 100);
        $pdo->prepare("INSERT INTO invoices (id, admin_id, contact_id, invoice_number, subtotal, tax_rate, tax_amount, total, currency, status, due_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$id, $user['id'], $data['contact_id'] ?? null, $num, $subtotal, $taxRate, $tax, $subtotal + $tax, $data['currency'] ?? 'USD', $data['status'] ?? 'draft', $data['due_date'] ?? null, $data['notes'] ?? '']);
        json_response(['id' => $id, 'invoice_number' => $num], 201);
    }
}

// ── Products ────────────────────────────────────────────────
if ($resource === 'products') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE admin_id = ? ORDER BY created_at DESC");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        $data = get_json_input();
        $id = generate_token(16);
        $pdo->prepare("INSERT INTO products (id, admin_id, name, description, price, compare_price, sku, category, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$id, $user['id'], $data['name'], $data['description'] ?? '', $data['price'] ?? 0, $data['compare_price'] ?? 0, $data['sku'] ?? '', $data['category'] ?? '', $data['stock'] ?? 0]);
        json_response(['id' => $id], 201);
    }
}

// ── Orders ──────────────────────────────────────────────────
if ($resource === 'orders') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE admin_id = ? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        $data = get_json_input();
        $id = generate_token(16);
        $num = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
        $pdo->prepare("INSERT INTO orders (id, admin_id, order_number, customer_name, customer_email, items, total) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$id, $user['id'], $num, $data['customer_name'], $data['customer_email'], json_encode($data['items'] ?? []), $data['total'] ?? 0]);
        json_response(['id' => $id, 'order_number' => $num], 201);
    }
}

// ── Forms ───────────────────────────────────────────────────
if ($resource === 'forms') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM forms WHERE admin_id = ?");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
    if ($method === 'POST') {
        $data = get_json_input();
        $id = generate_token(16);
        $pdo->prepare("INSERT INTO forms (id, admin_id, page_id, name, description, fields, settings) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$id, $user['id'], $data['page_id'] ?? null, $data['name'], $data['description'] ?? '', json_encode($data['fields'] ?? []), json_encode($data['settings'] ?? [])]);
        json_response(['id' => $id], 201);
    }
}

// ── Surveys ─────────────────────────────────────────────────
if ($resource === 'surveys') {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("SELECT * FROM surveys WHERE admin_id = ?");
        $stmt->execute([$user['id']]);
        json_response($stmt->fetchAll());
    }
}

// ── Admin users management ──────────────────────────────────
if ($resource === 'admin' && $method === 'PUT') {
    $data = get_json_input();
    $fields = []; $params = [];
    foreach (['name','email','role','avatar'] as $f) {
        if (isset($data[$f])) { $fields[] = "$f = ?"; $params[] = $data[$f]; }
    }
    if (!empty($data['password'])) { $fields[] = "password = ?"; $params[] = password_hash($data['password'], PASSWORD_DEFAULT); }
    $params[] = $user['id'];
    $pdo->prepare("UPDATE admins SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
    json_response(['message' => 'Updated']);
}

// ── Chat messages ───────────────────────────────────────────
if ($resource === 'chat' && $sub === 'messages' && $method === 'POST') {
    $data = get_json_input();
    $id = generate_token(16);
    $pdo->prepare("INSERT INTO chat_messages (id, admin_id, page_id, visitor_name, visitor_email, message, sender) VALUES (?, ?, ?, ?, ?, ?, 'visitor')")
        ->execute([$id, $user['id'], $data['page_id'] ?? null, $data['visitor_name'] ?? '', $data['visitor_email'] ?? '', $data['message']]);
    json_response(['id' => $id], 201);
}

json_response(['error' => 'API endpoint not found'], 404);
