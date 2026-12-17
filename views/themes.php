<?php
require_once __DIR__ . '/../.admin-headers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';

$pdo = Database::getConnection();
$user = null;
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id, email, name, role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}
if (!$user) { header("Location: /login.php"); exit; }
$csrfToken = csrf_token();

$themesFile = __DIR__ . "/../data/themes.php";
$themes = file_exists($themesFile) ? require $themesFile : [];
$selected = $_GET["theme"] ?? "general";

$msg = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && !empty($_POST["apply_theme"])) {
    $slug = preg_replace('/[^a-z0-9-]/', '', $_POST["theme_slug"] ?? "");
    if (isset($themes[$slug])) {
        $t = $themes[$slug];
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT value FROM settings WHERE key_name='active_industry' AND admin_id=?");
            $stmt->execute([$user["id"]]);
            if ($stmt->fetch()) {
                $pdo->prepare("UPDATE settings SET value=? WHERE key_name='active_industry' AND admin_id=?")->execute([$slug, $user["id"]]);
            } else {
                $pdo->prepare("INSERT INTO settings (key_name, value, admin_id) VALUES ('active_industry',?,?)")->execute([$slug, $user["id"]]);
            }
            foreach ($t["services"] ?? [] as $svc) {
                $sid = bin2hex(random_bytes(16));
                $pdo->prepare("INSERT INTO services (id, admin_id, name, duration, price, status, created_at) VALUES (?,?,?,?,?,1,NOW())")
                    ->execute([$sid, $user["id"], $svc["name"], $svc["duration"], $svc["price"]]);
            }
            $pdo->commit();
            $msg = "Theme applied: " . $t["name"] . " with " . count($t["services"] ?? []) . " services!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = "Error: " . $e->getMessage();
        }
    }
}

$currentView = "themes";
$pageTitle = "Industry Themes";
include __DIR__ . "/../templates/layout.php";
?>
<div class="space-y-6">
<?php if ($msg): ?>
<div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg text-sm">
<i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>
<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
<?php foreach ($themes as $slug => $t): $active = ($selected === $slug) ? 'border-brand-500' : 'border-gray-100 hover:border-brand-300'; ?>
<div class="bg-white rounded-xl border-2 <?= $active ?> transition hover:shadow-lg">
<div class="h-24 rounded-t-xl flex items-center justify-center text-white" style="background:<?= htmlspecialchars($t["gradient"]) ?>">
<i class="fas <?= htmlspecialchars($t["icon"]) ?> text-3xl"></i>
</div>
<div class="p-3">
<h3 class="font-semibold text-sm text-gray-800 mb-1"><?= htmlspecialchars($t["name"]) ?></h3>
<p class="text-xs text-gray-500 mb-3"><?= count($t["services"] ?? []) ?> sample services</p>
<div class="flex gap-1">
<a href="?view=themes&theme=<?= htmlspecialchars($slug) ?>" class="flex-1 text-center bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs py-1.5 rounded">
<i class="fas fa-eye"></i> Preview
</a>
<form method="post" class="flex-1">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
<input type="hidden" name="apply_theme" value="1">
<input type="hidden" name="theme_slug" value="<?= htmlspecialchars($slug) ?>">
<button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white text-xs py-1.5 rounded">
<i class="fas fa-check"></i> Apply
</button>
</form>
</div>
</div>
<?php if ($active): ?>
<span class="absolute top-2 right-2 bg-green-500 text-white text-xs px-2 py-0.5 rounded-full">Active</span>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php if (isset($themes[$selected])): $t = $themes[$selected]; ?>
<div class="bg-white rounded-xl border border-gray-100 p-6 mt-6">
<div class="flex items-start gap-4 mb-4">
<div class="w-16 h-16 rounded-xl flex items-center justify-center text-white text-2xl" style="background:<?= htmlspecialchars($t["gradient"]) ?>">
<i class="fas <?= htmlspecialchars($t["icon"]) ?>"></i>
</div>
<div>
<h2 class="text-xl font-bold text-gray-800"><?= htmlspecialchars($t["name"]) ?></h2>
<p class="text-sm text-gray-500">Primary: <code class="bg-gray-100 px-1 rounded"><?= htmlspecialchars($t["color"]) ?></code></p>
</div>
</div>
<h3 class="font-semibold text-gray-800 mt-4 mb-3">Page Blocks Preview</h3>
<div class="bg-gray-50 rounded-lg p-4 max-h-80 overflow-y-auto">
<?php foreach ($t["blocks"] ?? [] as $b): ?>
<div class="mb-3 p-3 bg-white rounded shadow-sm">
<span class="text-xs text-gray-400 uppercase"><?= htmlspecialchars($b["type"]) ?></span>
<pre class="text-xs mt-1 whitespace-pre-wrap text-gray-600"><?= htmlspecialchars(json_encode($b["content"] ?? [], JSON_PRETTY_PRINT)) ?></pre>
</div>
<?php endforeach; ?>
</div>
<h3 class="font-semibold text-gray-800 mt-4 mb-3">Sample Services</h3>
<div class="grid grid-cols-2 md:grid-cols-3 gap-3">
<?php foreach ($t["services"] ?? [] as $svc): ?>
<div class="p-3 bg-gray-50 rounded-lg">
<div class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($svc["name"]) ?></div>
<div class="text-xs text-gray-500 mt-1"><?= htmlspecialchars((string)$svc["duration"]) ?> min · $<?= htmlspecialchars((string)$svc["price"]) ?></div>
</div>
<?php endforeach; ?>
</div>
</div>
<?php endif; ?>
</div>
<?php include __DIR__ . "/../templates/layout_end.php"; ?>
