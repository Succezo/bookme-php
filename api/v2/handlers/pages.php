<?php
return [
    'create_landing' => function($inp, $pdo, $adminId) {
        $id = bin2hex(random_bytes(16));
        $slug = !empty($inp['slug']) ? strtolower(preg_replace('/[^a-z0-9-]/', '', $inp['slug'])) : 'page-' . substr($id, 0, 8);
        $blocks = $inp['blocks'] ?? '[]';
        $theme = json_decode($inp['theme'] ?? '{}', true) ?: [];
        $customCss = $inp['custom_css'] ?? '';
        $pdo->prepare("INSERT INTO landing_pages (id, admin_id, title, slug, description, blocks, theme, custom_css, status) VALUES (?,?,?,?,?,?,?,?,'draft')")
            ->execute([$id, $adminId, $inp['title'] ?? 'Untitled', $slug, $inp['description'] ?? '', $blocks, json_encode($theme), $customCss]);
        return ['id' => $id, 'slug' => $slug];
    },
    'update_landing' => function($inp, $pdo, $adminId) {
        $id = $inp['id'] ?? '';
        $updates = [];
        $params = [];
        $allowed = ['title', 'slug', 'description', 'blocks', 'theme', 'custom_css', 'seo_title', 'seo_description', 'og_image'];
        foreach ($allowed as $f) {
            if (isset($inp[$f])) {
                if ($f === 'theme' && is_array($inp[$f])) $inp[$f] = json_encode($inp[$f]);
                $updates[] = "$f = ?";
                $params[] = $inp[$f];
            }
        }
        if ($updates) {
            $params[] = $id;
            $params[] = $adminId;
            $pdo->prepare("UPDATE landing_pages SET " . implode(',', $updates) . " WHERE id = ? AND admin_id = ?")->execute($params);
        }
        return ['status' => 'updated'];
    },
    'publish' => function($inp, $pdo, $adminId) {
        $id = $inp['id'] ?? '';
        $pdo->prepare("UPDATE landing_pages SET status = 'published', is_published = 1, published_at = NOW() WHERE id = ? AND admin_id = ?")
            ->execute([$id, $adminId]);
        return ['status' => 'published'];
    },
    'list' => function($inp, $pdo, $adminId) {
        $stmt = $pdo->prepare("SELECT id, title, slug, status, views, created_at FROM landing_pages WHERE admin_id = ? ORDER BY created_at DESC");
        $stmt->execute([$adminId]);
        return ['pages' => $stmt->fetchAll()];
    },
    'delete' => function($inp, $pdo, $adminId) {
        $pdo->prepare("DELETE FROM landing_pages WHERE id = ? AND admin_id = ?")->execute([$inp['id'], $adminId]);
        return ['status' => 'deleted'];
    },
    'duplicate' => function($inp, $pdo, $adminId) {
        $src = $pdo->prepare("SELECT * FROM landing_pages WHERE id = ? AND admin_id = ?");
        $src->execute([$inp['id'], $adminId]);
        $orig = $src->fetch();
        if (!$orig) return ['status' => 'error', 'message' => 'Not found'];
        $newId = bin2hex(random_bytes(16));
        $slug = ($orig['slug'] ?? 'page') . '-copy';
        $pdo->prepare("INSERT INTO landing_pages (id, admin_id, title, slug, description, blocks, theme, custom_css, status) SELECT ?, admin_id, CONCAT(title, ' (Copy)'), ?, description, blocks, theme, custom_css, 'draft' FROM landing_pages WHERE id = ?")
            ->execute([$newId, $slug, $inp['id']]);
        return ['id' => $newId];
    },
];
