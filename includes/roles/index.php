<?php
/**
 * Role-Based Access Control (RBAC) System
 * Full permission management with role inheritance
 */
class RoleManager
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // ─── Default Roles ───
    public function seedDefaultRoles($adminId)
    {
        $roles = [
            [
                'id' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Full access to everything',
                'permissions' => ['*'],
                'is_system' => 1
            ],
            [
                'id' => 'admin',
                'name' => 'Administrator',
                'description' => 'Manage all business operations',
                'permissions' => [
                    'dashboard', 'bookings', 'pos', 'inventory', 'customers',
                    'billing', 'labels', 'reports', 'landing_builder', 'form_builder',
                    'chat_wizard', 'whatsapp', 'meetings', 'payments', 'shipments',
                    'settings', 'staff', 'google', 'microsoft'
                ],
                'is_system' => 1
            ],
            [
                'id' => 'manager',
                'name' => 'Manager',
                'description' => 'Manage daily operations, view reports',
                'permissions' => [
                    'dashboard', 'bookings', 'pos', 'inventory', 'customers',
                    'billing', 'labels', 'reports', 'meetings'
                ],
                'is_system' => 1
            ],
            [
                'id' => 'receptionist',
                'name' => 'Receptionist',
                'description' => 'Handle bookings and customer check-in',
                'permissions' => [
                    'dashboard', 'bookings', 'customers', 'pos'
                ],
                'is_system' => 1
            ],
            [
                'id' => 'accountant',
                'name' => 'Accountant',
                'description' => 'Manage billing, invoices, payments',
                'permissions' => [
                    'dashboard', 'billing', 'payments', 'shipments', 'reports', 'customers'
                ],
                'is_system' => 1
            ],
            [
                'id' => 'inventory_manager',
                'name' => 'Inventory Manager',
                'description' => 'Manage stock and inventory',
                'permissions' => [
                    'dashboard', 'inventory', 'labels', 'reports'
                ],
                'is_system' => 1
            ],
            [
                'id' => 'support',
                'name' => 'Support Agent',
                'description' => 'Handle chat wizard and customer queries',
                'permissions' => [
                    'dashboard', 'chat_wizard', 'customers'
                ],
                'is_system' => 1
            ],
            [
                'id' => 'marketer',
                'name' => 'Marketer',
                'description' => 'Manage landing pages, forms, campaigns',
                'permissions' => [
                    'dashboard', 'landing_builder', 'form_builder', 'whatsapp', 'reports'
                ],
                'is_system' => 1
            ],
            [
                'id' => 'viewer',
                'name' => 'Viewer',
                'description' => 'Read-only access',
                'permissions' => [
                    'dashboard', 'bookings', 'customers', 'reports'
                ],
                'is_system' => 1
            ]
        ];

        foreach ($roles as $role) {
            $stmt = $this->pdo->prepare("
                INSERT IGNORE INTO roles (id, admin_id, name, description, permissions, is_system, created_at)
                VALUES (?,?,?,?,?,?,NOW())
            ");
            $stmt->execute([
                $role['id'],
                $adminId,
                $role['name'],
                $role['description'],
                json_encode($role['permissions']),
                $role['is_system']
            ]);
        }

        // Assign super_admin to creator
        $this->assignRole($adminId, 'super_admin', $adminId);
    }

    // ─── Role CRUD ───
    public function createRole($adminId, $name, $description, $permissions)
    {
        $id = bin2hex(random_bytes(8));
        $stmt = $this->pdo->prepare("
            INSERT INTO roles (id, admin_id, name, description, permissions, is_system, created_at)
            VALUES (?,?,?,?,?,0,NOW())
        ");
        $stmt->execute([$id, $adminId, $name, $description, json_encode($permissions)]);
        return $id;
    }

    public function updateRole($roleId, $name, $description, $permissions)
    {
        $stmt = $this->pdo->prepare("
            UPDATE roles SET name=?, description=?, permissions=?, updated_at=NOW() WHERE id=?
        ");
        $stmt->execute([$name, $description, json_encode($permissions), $roleId]);
        return true;
    }

    public function deleteRole($roleId)
    {
        $stmt = $this->pdo->prepare("SELECT is_system FROM roles WHERE id=?");
        $stmt->execute([$roleId]);
        $role = $stmt->fetch();
        if ($role && $role['is_system']) return false; // Can't delete system roles

        $this->pdo->prepare("DELETE FROM role_assignments WHERE role_id=?")->execute([$roleId]);
        return $this->pdo->prepare("DELETE FROM roles WHERE id=?")->execute([$roleId]);
    }

    public function getRoles($adminId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM roles WHERE admin_id=? ORDER BY is_system DESC, name ASC");
        $stmt->execute([$adminId]);
        $roles = $stmt->fetchAll();
        foreach ($roles as &$role) {
            $role['permissions'] = json_decode($role['permissions'], true) ?: [];
        }
        return $roles;
    }

    public function getRole($roleId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM roles WHERE id=?");
        $stmt->execute([$roleId]);
        $role = $stmt->fetch();
        if ($role) $role['permissions'] = json_decode($role['permissions'], true) ?: [];
        return $role;
    }

    // ─── Assignments ───
    public function assignRole($userId, $roleId, $adminId)
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO role_assignments (id, user_id, role_id, admin_id, assigned_at)
            VALUES (?,?,?,?,NOW())
            ON DUPLICATE KEY UPDATE role_id=VALUES(role_id), updated_at=NOW()
        ");
        return $stmt->execute([bin2hex(random_bytes(16)), $userId, $roleId, $adminId]);
    }

    public function assignMultipleRoles($userId, $roleIds, $adminId)
    {
        $this->pdo->prepare("DELETE FROM role_assignments WHERE user_id=?")->execute([$userId]);
        foreach ($roleIds as $roleId) {
            $this->assignRole($userId, $roleId, $adminId);
        }
        return true;
    }

    public function removeRole($userId, $roleId)
    {
        return $this->pdo->prepare("DELETE FROM role_assignments WHERE user_id=? AND role_id=?")->execute([$userId, $roleId]);
    }

    public function getUserRoles($userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT r.* FROM roles r
            JOIN role_assignments ra ON r.id = ra.role_id
            WHERE ra.user_id = ?
        ");
        $stmt->execute([$userId]);
        $roles = $stmt->fetchAll();
        foreach ($roles as &$role) {
            $role['permissions'] = json_decode($role['permissions'], true) ?: [];
        }
        return $roles;
    }

    public function getRoleMembers($roleId)
    {
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.name, u.email, u.phone, u.role, ra.assigned_at
            FROM users u
            JOIN role_assignments ra ON u.id = ra.user_id
            WHERE ra.role_id = ?
        ");
        $stmt->execute([$roleId]);
        return $stmt->fetchAll();
    }

    // ─── Permissions Check ───
    public function hasPermission($userId, $permission)
    {
        $roles = $this->getUserRoles($userId);

        foreach ($roles as $role) {
            if (in_array('*', $role['permissions'])) return true;
            if (in_array($permission, $role['permissions'])) return true;
        }

        return false;
    }

    public function hasAnyPermission($userId, $permissions)
    {
        foreach ($permissions as $perm) {
            if ($this->hasPermission($userId, $perm)) return true;
        }
        return false;
    }

    public function hasAllPermissions($userId, $permissions)
    {
        foreach ($permissions as $perm) {
            if (!$this->hasPermission($userId, $perm)) return false;
        }
        return true;
    }

    public function getUserPermissions($userId)
    {
        $roles = $this->getUserRoles($userId);
        $allPermissions = [];

        foreach ($roles as $role) {
            foreach ($role['permissions'] as $perm) {
                if ($perm === '*') return ['*'];
                $allPermissions[$perm] = true;
            }
        }

        return array_keys($allPermissions);
    }

    // ─── All Available Permissions ───
    public static function getAllPermissions()
    {
        return [
            'dashboard' => 'Dashboard',
            'bookings' => 'Bookings & Appointments',
            'pos' => 'Point of Sale',
            'inventory' => 'Inventory Management',
            'customers' => 'Customer Management',
            'billing' => 'Billing & Invoices',
            'labels' => 'Label Printing',
            'reports' => 'Reports & Analytics',
            'landing_builder' => 'Landing Page Builder',
            'form_builder' => 'Form Builder',
            'chat_wizard' => 'Chat Wizard',
            'whatsapp' => 'WhatsApp',
            'meetings' => 'Meeting Scheduling',
            'payments' => 'Payment Gateways',
            'shipments' => 'Shipments & Couriers',
            'google' => 'Google Workspace',
            'google_calendar' => 'Google Calendar',
            'google_gmail' => 'Gmail',
            'google_drive' => 'Google Drive',
            'google_contacts' => 'Google Contacts',
            'google_meet' => 'Google Meet',
            'gmb' => 'Google My Business',
            'microsoft' => 'Microsoft 365',
            'm365_outlook' => 'Outlook Email',
            'm365_calendar' => 'Outlook Calendar',
            'm365_teams' => 'Microsoft Teams',
            'm365_onedrive' => 'OneDrive',
            'm365_sharepoint' => 'SharePoint',
            'm365_contacts' => 'Outlook Contacts',
            'm365_users' => 'User Management (M365)',
            'staff' => 'Staff Management',
            'settings' => 'System Settings',
            'roles' => 'Role & Permission Management',
            'integrations' => 'Integration Settings',
            'notifications' => 'Notification Settings',
            'sms' => 'SMS Management',
            'automations' => 'Automation Rules',
            'api_access' => 'API Access'
        ];
    }
}
