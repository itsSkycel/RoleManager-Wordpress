<?php
/**
 * Vue : Liste des rôles
 * @var array $roles
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap role-manager">
    <h1 class="wp-heading-inline">Gestion des Rôles</h1>
    <a href="<?php echo admin_url('admin.php?page=role-create'); ?>" class="page-title-action">
        Créer un rôle
    </a>
    <hr class="wp-header-end">

    <?php if (isset($_GET['created']) && $_GET['created'] === 'success'): ?>
        <div class="notice notice-success is-dismissible">
            <p>Rôle créé avec succès !</p>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated']) && $_GET['updated'] === 'success'): ?>
        <div class="notice notice-success is-dismissible">
            <p>Rôle mis à jour avec succès !</p>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted']) && $_GET['deleted'] === 'success'): ?>
        <div class="notice notice-success is-dismissible">
            <p>Rôle supprimé avec succès !</p>
        </div>
    <?php endif; ?>

    <div class="role-manager-stats">
        <div class="stats-card">
            <span class="stats-number"><?php echo count($roles); ?></span>
            <span class="stats-label">Rôles totaux</span>
        </div>
        <div class="stats-card">
            <span class="stats-number">
                <?php echo count(array_filter($roles, fn($r) => !$r['is_protected'])); ?>
            </span>
            <span class="stats-label">Rôles personnalisés</span>
        </div>
        <div class="stats-card">
            <span class="stats-number">
                <?php echo array_sum(array_column($roles, 'user_count')); ?>
            </span>
            <span class="stats-label">Utilisateurs totaux</span>
        </div>
    </div>

    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col" class="column-name">Nom du rôle</th>
                <th scope="col" class="column-slug">Slug</th>
                <th scope="col" class="column-capabilities">Permissions</th>
                <th scope="col" class="column-users">Utilisateurs</th>
                <th scope="col" class="column-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($roles as $slug => $role): ?>
                <tr data-role="<?php echo esc_attr($slug); ?>">
                    <td class="column-name">
                        <strong><?php echo esc_html($role['name']); ?></strong>
                        <?php if ($role['is_protected']): ?>
                            <span class="badge badge-protected">Protégé</span>
                        <?php endif; ?>
                    </td>
                    <td class="column-slug">
                        <code><?php echo esc_html($slug); ?></code>
                    </td>
                    <td class="column-capabilities">
                        <span class="badge badge-info">
                            <?php echo count($role['capabilities']); ?> permission(s)
                        </span>
                    </td>
                    <td class="column-users">
                        <?php if ($role['user_count'] > 0): ?>
                            <a href="<?php echo admin_url('users.php?role=' . $slug); ?>">
                                <?php echo $role['user_count']; ?> utilisateur(s)
                            </a>
                        <?php else: ?>
                            <span class="text-muted">0 utilisateur</span>
                        <?php endif; ?>
                    </td>
                    <td class="column-actions">
                        <a href="<?php echo admin_url('admin.php?page=role-edit&role=' . $slug); ?>"
                           class="button button-small">
                            Modifier
                        </a>

                        <button class="button button-small rm-duplicate-role"
                                data-role="<?php echo esc_attr($slug); ?>">
                            Dupliquer
                        </button>

                        <?php if (!$role['is_protected']): ?>
                            <button class="button button-small button-link-delete rm-delete-role"
                                    data-role="<?php echo esc_attr($slug); ?>"
                                    data-user-count="<?php echo $role['user_count']; ?>">
                                Supprimer
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal de duplication -->
<div id="rm-duplicate-modal" class="rm-modal" style="display: none;">
    <div class="rm-modal-content">
        <span class="rm-modal-close">&times;</span>
        <h2>Dupliquer le rôle</h2>
        <form id="rm-duplicate-form">
            <input type="hidden" id="duplicate-role-slug" name="slug">
            <p>
                <label for="duplicate-role-name">
                    <strong>Nom du nouveau rôle :</strong>
                </label>
                <input type="text"
                       id="duplicate-role-name"
                       name="new_name"
                       class="regular-text"
                       required>
            </p>
            <p class="submit">
                <button type="submit" class="button button-primary">
                    Dupliquer
                </button>
                <button type="button" class="button rm-modal-close">
                    Annuler
                </button>
            </p>
        </form>
    </div>
</div>

<style>
.role-manager-stats {
    display: flex;
    gap: 20px;
    margin: 20px 0;
}

.stats-card {
    background: #fff;
    border: 1px solid #c3c4c7;
    border-radius: 4px;
    padding: 20px;
    flex: 1;
    text-align: center;
}

.stats-number {
    display: block;
    font-size: 32px;
    font-weight: 600;
    color: #2271b1;
}

.stats-label {
    display: block;
    font-size: 14px;
    color: #646970;
    margin-top: 5px;
}

.badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: 500;
}

.badge-protected {
    background: #fcf0f1;
    color: #d63638;
}

.badge-info {
    background: #e5f5fa;
    color: #2271b1;
}

.text-muted {
    color: #646970;
}

.rm-modal {
    display: none;
    position: fixed;
    z-index: 999999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.rm-modal-content {
    background-color: #fff;
    margin: 10% auto;
    padding: 20px;
    border: 1px solid #888;
    border-radius: 4px;
    width: 500px;
    max-width: 90%;
    position: relative;
}

.rm-modal-close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.rm-modal-close:hover,
.rm-modal-close:focus {
    color: #000;
}
</style>
