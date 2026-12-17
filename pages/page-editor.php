<?php
$editId = $_GET['id'] ?? '';
$pageData = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ? AND admin_id = ? AND deleted_at IS NULL");
    $stmt->execute([$editId, $user['id']]);
    $pageData = $stmt->fetch();
}
if (!$pageData) {
    $pageData = ['id' => '', 'title' => '', 'slug' => '', 'content' => '[]', 'seo' => '{}', 'status' => 'draft', 'is_published' => 0, 'admin_id' => $user['id']];
}
$contentBlocks = json_decode($pageData['content'] ?? '[]', true) ?: [];
$seo = json_decode($pageData['seo'] ?? '{}', true) ?: [];
$saved = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['save_page'])) {
    verify_csrf();
    $id = $pageData['id'] ?: generate_token(16);
    $title = trim(sanitize($_POST['title'] ?? '') ?? 'Untitled Page');
    $slugRaw = trim(sanitize($_POST['slug'] ?? '') ?? '');
    $slug = $slugRaw ?: slugify($title);
    $slug = ensure_unique_slug($pdo, $slug, $user['id'], $pageData['id'] ?: null);
    $isPublished = sanitize($_POST['publish'] ?? '') ?? '0' ? 1 : 0;
    $status = $isPublished ? 'published' : 'draft';
    $rawBlocks = $_POST['blocks'] ?? null;
    $content = is_array($rawBlocks) ? json_encode(array_map(function($b) {
        $r = [];
        foreach ($b as $k => $v) { $r[$k] = is_array($v) ? array_map('sanitize', $v) : sanitize((string)$v); }
        return $r;
    }, $rawBlocks)) : $pageData['content'];
    $seo = json_encode(['title' => sanitize($_POST['seo_title'] ?? '') ?? $title, 'description' => sanitize($_POST['seo_description'] ?? '') ?? '', 'keywords' => sanitize($_POST['seo_keywords'] ?? '') ?? '']);
    if ($pageData['id']) {
        $pdo->prepare("UPDATE pages SET title=?, slug=?, content=?, seo=?, status=?, is_published=? WHERE id=? AND admin_id=?")->execute([$title, $slug, $content, $seo, $status, $isPublished, $pageData['id'], $user['id']]);
    } else {
        $pdo->prepare("INSERT INTO pages (id, admin_id, title, slug, content, seo, status, is_published) VALUES (?,?,?,?,?,?,?,?)")->execute([$id, $user['id'], $title, $slug, $content, $seo, $status, $isPublished]);
    }
    $saved = 'Page saved!';
    $pageData['id'] = $id; $pageData['title'] = $title; $pageData['slug'] = $slug; $pageData['status'] = $status; $pageData['is_published'] = $isPublished;
    $contentBlocks = json_decode($content, true) ?: [];
}
$blockTypes = ['hero','features','services','cta','contact','form','text','image','video','testimonials','faq','gallery','countdown','spacer','html','booking'];
$pageUrl = BASE_URL . '/p/' . ($pageData['slug'] ?: 'your-page');
?>
<div class="space-y-6">
  <?php if ($saved): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><i class="fas fa-check-circle mr-1"></i><?= e($saved) ?></div><?php endif; ?>
  <?php if ($pageData['id']): ?>
    <div class="flex gap-2 items-center bg-white p-4 rounded-xl shadow-sm">
      <div class="flex-1"><span class="text-sm text-gray-500">Page URL:</span> <a href="/p/<?= urlencode($pageData['slug']) ?>" target="_blank" class="text-blue-600 font-medium"><?= $pageUrl ?></a></div>
      <div class="flex gap-2">
        <a href="/p/<?= urlencode($pageData['slug']) ?>" target="_blank" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm hover:bg-gray-200 transition"><i class="fas fa-external-link mr-1"></i>View</a>
        <button onclick="previewPage()" class="px-3 py-2 bg-blue-100 text-blue-700 rounded-lg text-sm hover:bg-blue-200 transition"><i class="fas fa-eye mr-1"></i>Preview</button>
        <?php if ($pageData['is_published']): ?>
          <span class="px-3 py-2 bg-green-100 text-green-700 rounded-lg text-sm"><i class="fas fa-check mr-1"></i>Published</span>
        <?php else: ?>
          <span class="px-3 py-2 bg-yellow-100 text-yellow-700 rounded-lg text-sm"><i class="fas fa-clock mr-1"></i>Draft</span>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
  <div class="flex gap-1 bg-gray-100 p-1 rounded-lg w-fit">
    <button onclick="setEditorMode('blocks')" id="tab-blocks" class="px-4 py-2 rounded-md text-sm font-medium bg-white text-gray-800 shadow-sm">Blocks</button>
    <button onclick="setEditorMode('seo')" id="tab-seo" class="px-4 py-2 rounded-md text-sm font-medium text-gray-600">SEO</button>
    <button onclick="setEditorMode('preview')" id="tab-preview" class="px-4 py-2 rounded-md text-sm font-medium text-gray-600">Preview</button>
  </div>
  <form method="post" id="pageForm">
    <?= csrf_field() ?>
    <input type="hidden" name="save_page" value="1">
    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
      <div class="grid md:grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Page Title *</label><input type="text" name="title" value="<?= htmlspecialchars($pageData['title']) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="My Landing Page" required oninput="autoSlug(this)"></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">URL Slug</label><input type="text" name="slug" id="slugInput" value="<?= htmlspecialchars($pageData['slug']) ?>" class="w-full px-3 py-2 border rounded-lg text-sm font-mono text-xs" placeholder="my-page-url">.php</div>
      </div>
      <div class="flex gap-4">
        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="publish" value="1" <?= $pageData['is_published']?'checked':'' ?> class="w-4 h-4"><span class="text-sm text-gray-600">Publish immediately</span></label>
      </div>
      <div id="editorBlocks">
        <div class="flex gap-2 items-center mb-3">
          <h4 class="font-medium text-gray-700">Page Blocks</h4>
          <select id="addBlockType" class="px-2 py-1 border rounded text-xs"><option value="">+ Add Block</option><?php foreach ($blockTypes as $bt): ?><option value="<?= $bt ?>"><?= ucfirst($bt) ?></option><?php endforeach; ?></select>
        </div>
        <div id="blocksContainer" class="space-y-3">
          <?php foreach ($contentBlocks as $i => $block): render_block_editor($block, $i); endforeach; ?>
          <?php if (!$contentBlocks): ?><div class="text-sm text-gray-400 p-4 border-2 border-dashed rounded-lg text-center">Click "+ Add Block" to add your first block</div><?php endif; ?>
        </div>
      </div>
      <div id="editorSeo" class="hidden">
        <div class="space-y-3">
          <div><label class="block text-sm font-medium text-gray-600 mb-1">SEO Title</label><input type="text" name="seo_title" value="<?= htmlspecialchars($seo['title'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="Page title for search engines"></div>
          <div><label class="block text-sm font-medium text-gray-600 mb-1">Meta Description</label><textarea name="seo_description" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"><?= htmlspecialchars($seo['description'] ?? '') ?></textarea></div>
          <div><label class="block text-sm font-medium text-gray-600 mb-1">Meta Keywords</label><input type="text" name="seo_keywords" value="<?= htmlspecialchars($seo['keywords'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="keyword1, keyword2"></div>
        </div>
      </div>
      <div class="flex gap-3 pt-4 border-t">
        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition"><i class="fas fa-save mr-1"></i> Save Page</button>
        <?php if ($pageData['is_published']): ?><a href="/p/<?= urlencode($pageData['slug']) ?>" target="_blank" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700 transition">View Live</a><?php endif; ?>
      </div>
    </div>
  </form>
</div>
<script>
function setEditorMode(mode) {
  document.getElementById('editorBlocks').className = mode === 'blocks' ? '' : 'hidden';
  document.getElementById('editorSeo').className = mode === 'seo' ? '' : 'hidden';
  document.querySelectorAll('[id^="tab-"]').forEach(function(b){b.className = 'px-4 py-2 rounded-md text-sm font-medium ' + (b.id === 'tab-' + mode ? 'bg-white text-gray-800 shadow-sm' : 'text-gray-600'); });
}
function autoSlug(el) { document.getElementById('slugInput').value = el.value.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,''); }
function previewPage() { var url = '/p/' + (document.querySelector('[name=slug]').value || 'preview'); window.open(url, '_blank'); }
document.getElementById('addBlockType').addEventListener('change', function(e) {
  if (!e.target.value) return;
  var blocksContainer = document.getElementById('blocksContainer');
  var placeholder = blocksContainer.querySelector('.border-dashed');
  if (placeholder) placeholder.remove();
  var blockIndex = blocksContainer.children.length;
  var div = document.createElement('div');
  div.className = 'block-editor-item border-2 border-blue-200 rounded-lg p-4 space-y-2 bg-blue-50';
  div.id = 'block-' + blockIndex;
  div.innerHTML = getBlockHTML(blockIndex, e.target.value, {});
  blocksContainer.appendChild(div);
  e.target.value = '';
});
function getBlockHTML(i, type, data) {
  var t = escapeHtml(type);
  var content = escapeHtml(data.content || '');
  var bgColor = data.backgroundColor || '';
  var textColor = data.textColor || '';
  var imageUrl = data.image_url || '';
  var btnText = data.button_text || 'Click Here';
  var btnUrl = data.button_url || '#';
  var title = data.title || '';
  var html_content = data.html_content || '';
  var items = data.items ? JSON.stringify(data.items) : '[]';
  var count = data.count || '3';
  var button2 = data.button2 ? escapeHtml(data.button2_text || '') : '';
  if (t === 'hero') return '<div class="flex items-center justify-between mb-1"><span class="badge bg-blue-100 text-blue-700">' + t + '</span><div class="flex gap-2"><button type="button" onclick="moveBlock(' + i + ',-1)" class="text-xs px-2 py-1 bg-white rounded">↑</button><button type="button" onclick="moveBlock(' + i + ',1)" class="text-xs px-2 py-1 bg-white rounded">↓</button><button type="button" onclick="removeBlock(' + i + ')" class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded">Remove</button></div></div><input type="hidden" name="blocks[' + i + '][type]" value="hero"><div class="grid md:grid-cols-2 gap-3"><div><label class="text-xs text-gray-500">Headline</label><input type="text" name="blocks[' + i + '][content]" value="' + content + '" class="w-full px-2 py-1 border rounded text-sm"></div><div><label class="text-xs text-gray-500">Button Text</label><input type="text" name="blocks[' + i + '][button_text]" value="' + btnText + '" class="w-full px-2 py-1 border rounded text-sm"></div><div><label class="text-xs text-gray-500">Button URL</label><input type="text" name="blocks[' + i + '][button_url]" value="' + btnUrl + '" class="w-full px-2 py-1 border rounded text-sm"></div><div><label class="text-xs text-gray-500">Background Color</label><input type="color" name="blocks[' + i + '][backgroundColor]" value="' + bgColor + '" class="w-10 h-8 rounded cursor-pointer"></div></div>';
  if (t === 'services') return '<div class="flex items-center justify-between mb-1"><span class="badge bg-blue-100 text-blue-700">' + t + '</span><div class="flex gap-2"><button type="button" onclick="moveBlock(' + i + ',-1)" class="text-xs px-2 py-1 bg-white rounded">↑</button><button type="button" onclick="moveBlock(' + i + ',1)" class="text-xs px-2 py-1 bg-white rounded">↓</button><button type="button" onclick="removeBlock(' + i + ')" class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded">Remove</button></div></div><input type="hidden" name="blocks[' + i + '][type]" value="services"><div><label class="text-xs text-gray-500">Section Title</label><input type="text" name="blocks[' + i + '][title]" value="' + title + '" class="w-full px-2 py-1 border rounded text-sm"></div><div><label class="text-xs text-gray-500">Number of Services</label><input type="number" name="blocks[' + i + '][count]" value="3" class="w-20 px-2 py-1 border rounded text-sm"></div>';
  if (t === 'cta') return '<div class="flex items-center justify-between mb-1"><span class="badge bg-blue-100 text-blue-700">' + t + '</span><div class="flex gap-2"><button type="button" onclick="moveBlock(' + i + ',-1)" class="text-xs px-2 py-1 bg-white rounded">↑</button><button type="button" onclick="moveBlock(' + i + ',1)" class="text-xs px-2 py-1 bg-white rounded">↓</button><button type="button" onclick="removeBlock(' + i + ')" class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded">Remove</button></div></div><input type="hidden" name="blocks[' + i + '][type]" value="cta"><div class="grid md:grid-cols-2 gap-3"><div><label class="text-xs text-gray-500">Headline</label><input type="text" name="blocks[' + i + '][content]" value="' + content + '" class="w-full px-2 py-1 border rounded text-sm"></div><div><label class="text-xs text-gray-500">Button Text</label><input type="text" name="blocks[' + i + '][button_text]" value="' + btnText + '" class="w-full px-2 py-1 border rounded text-sm"></div><div><label class="text-xs text-gray-500">Button URL</label><input type="text" name="blocks[' + i + '][button_url]" value="' + btnUrl + '" class="w-full px-2 py-1 border rounded text-sm"></div><div><label class="text-xs text-gray-500">Background</label><input type="color" name="blocks[' + i + '][backgroundColor]" value="' + bgColor + '" class="w-10 h-8 rounded cursor-pointer"></div></div>';
  if (t === 'contact') return '<div class="flex items-center justify-between mb-1"><span class="badge bg-blue-100 text-blue-700">' + t + '</span><div class="flex gap-2"><button type="button" onclick="moveBlock(' + i + ',-1)" class="text-xs px-2 py-1 bg-white rounded">↑</button><button type="button" onclick="moveBlock(' + i + ',1)" class="text-xs px-2 py-1 bg-white rounded">↓</button><button type="button" onclick="removeBlock(' + i + ')" class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded">Remove</button></div></div><input type="hidden" name="blocks[' + i + '][type]" value="contact"><div><label class="text-xs text-gray-500">Email</label><input type="email" name="blocks[' + i + '][email]" value="' + (data.email||'') + '" class="w-full px-2 py-1 border rounded text-sm"></div><div><label class="text-xs text-gray-500">Phone</label><input type="text" name="blocks[' + i + '][phone]" value="' + (data.phone||'') + '" class="w-full px-2 py-1 border rounded text-sm"></div>';
  if (t === 'text') return '<div class="flex items-center justify-between mb-1"><span class="badge bg-blue-100 text-blue-700">' + t + '</span><div class="flex gap-2"><button type="button" onclick="moveBlock(' + i + ',-1)" class="text-xs px-2 py-1 bg-white rounded">↑</button><button type="button" onclick="moveBlock(' + i + ',1)" class="text-xs px-2 py-1 bg-white rounded">↓</button><button type="button" onclick="removeBlock(' + i + ')" class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded">Remove</button></div></div><input type="hidden" name="blocks[' + i + '][type]" value="text"><div><label class="text-xs text-gray-500">Text Content</label><textarea name="blocks[' + i + '][content]" rows="3" class="w-full px-2 py-1 border rounded text-sm">' + content + '</textarea></div>';
  if (t === 'image') return '<div class="flex items-center justify-between mb-1"><span class="badge bg-blue-100 text-blue-700">' + t + '</span><div class="flex gap-2"><button type="button" onclick="moveBlock(' + i + ',-1)" class="text-xs px-2 py-1 bg-white rounded">↑</button><button type="button" onclick="moveBlock(' + i + ',1)" class="text-xs px-2 py-1 bg-white rounded">↓</button><button type="button" onclick="removeBlock(' + i + ')" class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded">Remove</button></div></div><input type="hidden" name="blocks[' + i + '][type]" value="image"><div><label class="text-xs text-gray-500">Image URL</label><input type="text" name="blocks[' + i + '][image_url]" value="' + imageUrl + '" class="w-full px-2 py-1 border rounded text-sm"></div>';
  if (t === 'html') return '<div class="flex items-center justify-between mb-1"><span class="badge bg-blue-100 text-blue-700">' + t + '</span><div class="flex gap-2"><button type="button" onclick="moveBlock(' + i + ',-1)" class="text-xs px-2 py-1 bg-white rounded">↑</button><button type="button" onclick="moveBlock(' + i + ',1)" class="text-xs px-2 py-1 bg-white rounded">↓</button><button type="button" onclick="removeBlock(' + i + ')" class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded">Remove</button></div></div><input type="hidden" name="blocks[' + i + '][type]" value="html"><div><label class="text-xs text-gray-500">Custom HTML</label><textarea name="blocks[' + i + '][html_content]" rows="4" class="w-full px-2 py-1 border rounded text-sm font-mono">' + html_content + '</textarea></div>';
  return '<div class="flex items-center justify-between mb-1"><span class="badge bg-blue-100 text-blue-700">' + t + '</span><div class="flex gap-2"><button type="button" onclick="moveBlock(' + i + ',-1)" class="text-xs px-2 py-1 bg-white rounded">↑</button><button type="button" onclick="moveBlock(' + i + ',1)" class="text-xs px-2 py-1 bg-white rounded">↓</button><button type="button" onclick="removeBlock(' + i + ')" class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded">Remove</button></div></div><input type="hidden" name="blocks[' + i + '][type]" value="' + t + '"><div><label class="text-xs text-gray-500">Content</label><input type="text" name="blocks[' + i + '][content]" value="' + content + '" class="w-full px-2 py-1 border rounded text-sm"></div>';
}
function escapeHtml(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
function removeBlock(i) { var el = document.getElementById('block-' + i); if (el) el.remove(); }
function moveBlock(i, dir) { var el = document.getElementById('block-' + i); if (!el) return; el.parentNode.insertBefore(el, el.parentNode.children[i + dir] || null); }
</script>
