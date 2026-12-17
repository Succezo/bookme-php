<?php
require_once __DIR__ . '/index.php';

function seed_roles_on_first_run($pdo, $adminId)
{
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM roles WHERE admin_id = ?");
    $stmt->execute([$adminId]);
    $count = $stmt->fetchColumn();

    if ($count == 0) {
        $rm = new RoleManager($pdo);
        $rm->seedDefaultRoles($adminId);
        error_log("BookMe: Seeded default roles for admin $adminId");
    }
}
