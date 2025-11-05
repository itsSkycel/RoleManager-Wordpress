<?php
/**
 * Vue : Liste des permissions
 * @var array $capabilities
 */

if (!defined('ABSPATH')) {
    exit;
}

use RoleManager\Core\Plugin;
use RoleManager\Services\PermissionService;

$permissionService = Plugin::getInstance()->make(PermissionService::class);
?>

<div class="wrap role-manager">
    <h1 class="wp-heading-inline">Gestion des Permissions</h1>
    <hr class="wp-header-end">

    <p class="description">
        Cette page affiche toutes les permissions (capabilities) disponibles dans WordPress et leur attribution par rôle.
    </p>

    <div class="rm-permissions-container">
        <?php foreach ($capabilities as $group_key => $group): ?>
            <div class="rm-permission-group">
                <h2 class="rm-group-title">
                    <?php echo esc_html($group['label']); ?>
                    <span class="rm-count">(<?php echo count($group['capabilities']); ?>)</span>
                </h2>

                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 40%;">Permission</th>
                            <th scope="col">Rôles ayant cette permission</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($group['capabilities'] as $cap): ?>
                            <?php $roles_with_cap = $permissionService->getRolesWithCapability($cap); ?>
                            <tr>
                                <td>
                                    <code><?php echo esc_html($cap); ?></code>
                                </td>
                                <td>
                                    <?php if (!empty($roles_with_cap)): ?>
                                        <?php foreach ($roles_with_cap as $role_slug): ?>
                                            <?php
                                            global $wp_roles;
                                            $role_name = $wp_roles->roles[$role_slug]['name'] ?? $role_slug;
                                            ?>
                                            <span class="rm-role-badge">
                                                <a href="<?php echo admin_url('admin.php?page=role-edit&role=' . $role_slug); ?>">
                                                    <?php echo esc_html($role_name); ?>
                                                </a>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Aucun rôle</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.rm-permissions-container {
    margin-top: 20px;
}

.rm-permission-group {
    margin-bottom: 40px;
}

.rm-group-title {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 15px;
    color: #1d2327;
    display: flex;
    align-items: center;
    gap: 10px;
}

.rm-count {
    font-size: 14px;
    font-weight: normal;
    color: #646970;
}

.rm-role-badge {
    display: inline-block;
    background: #f0f0f1;
    padding: 4px 10px;
    border-radius: 3px;
    margin: 2px;
    font-size: 13px;
}

.rm-role-badge a {
    text-decoration: none;
    color: #2271b1;
}

.rm-role-badge a:hover {
    color: #135e96;
}

.text-muted {
    color: #646970;
    font-style: italic;
}
</style>
