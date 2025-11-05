<?php
/**
 * Vue : Éditer un rôle
 * @var WP_Role $role
 * @var array $capabilities
 */

if (!defined('ABSPATH')) {
    exit;
}

$role_slug = $_GET['role'] ?? '';
global $wp_roles;
$role_name = $wp_roles->roles[$role_slug]['name'] ?? '';
$role_capabilities = $role->capabilities ?? [];
?>

<div class="wrap role-manager">
    <h1>Éditer le rôle : <?php echo esc_html($role_name); ?></h1>

    <form id="rm-edit-role-form" method="post" action="">
        <?php wp_nonce_field('role_manager_edit_role', 'rm_nonce'); ?>
        <input type="hidden" name="action" value="rm_update_role">
        <input type="hidden" name="slug" value="<?php echo esc_attr($role_slug); ?>">

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="role_name">Nom du rôle *</label>
                </th>
                <td>
                    <input type="text"
                           id="role_name"
                           name="name"
                           value="<?php echo esc_attr($role_name); ?>"
                           class="regular-text"
                           required>
                    <p class="description">
                        Le nom affiché du rôle (ex: "Modérateur")
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label>Slug du rôle</label>
                </th>
                <td>
                    <code><?php echo esc_html($role_slug); ?></code>
                    <p class="description">
                        Le slug ne peut pas être modifié
                    </p>
                </td>
            </tr>
        </table>

        <h2>Permissions</h2>
        <p>Cochez les permissions que vous souhaitez attribuer à ce rôle.</p>

        <div class="rm-capabilities-container">
            <?php foreach ($capabilities as $group_key => $group): ?>
                <div class="rm-capability-group">
                    <h3 class="rm-group-title">
                        <label>
                            <input type="checkbox"
                                   class="rm-group-toggle"
                                   data-group="<?php echo esc_attr($group_key); ?>">
                            <?php echo esc_html($group['label']); ?>
                            <span class="rm-count">(<?php echo count($group['capabilities']); ?>)</span>
                        </label>
                    </h3>
                    <div class="rm-capabilities-list">
                        <?php foreach ($group['capabilities'] as $cap): ?>
                            <label class="rm-capability-item">
                                <input type="checkbox"
                                       name="capabilities[]"
                                       value="<?php echo esc_attr($cap); ?>"
                                       data-group="<?php echo esc_attr($group_key); ?>"
                                       <?php checked(isset($role_capabilities[$cap]) && $role_capabilities[$cap]); ?>>
                                <code><?php echo esc_html($cap); ?></code>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="submit">
            <button type="submit" class="button button-primary button-large">
                Enregistrer les modifications
            </button>
            <a href="<?php echo admin_url('admin.php?page=role-manager'); ?>"
               class="button button-large">
                Annuler
            </a>
        </p>
    </form>
</div>

<style>
.rm-capabilities-container {
    background: #fff;
    border: 1px solid #c3c4c7;
    border-radius: 4px;
    padding: 20px;
    margin: 20px 0;
}

.rm-capability-group {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e0e0e0;
}

.rm-capability-group:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.rm-group-title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
    color: #1d2327;
}

.rm-group-title label {
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
}

.rm-group-toggle {
    width: 18px;
    height: 18px;
}

.rm-count {
    font-size: 12px;
    font-weight: normal;
    color: #646970;
}

.rm-capabilities-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 10px;
    padding-left: 26px;
}

.rm-capability-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px;
    border-radius: 4px;
    cursor: pointer;
    transition: background-color 0.2s;
}

.rm-capability-item:hover {
    background-color: #f6f7f7;
}

.rm-capability-item input[type="checkbox"] {
    margin: 0;
}

.rm-capability-item code {
    font-size: 13px;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Gestion du toggle de groupe
    $('.rm-group-toggle').on('change', function() {
        const group = $(this).data('group');
        const isChecked = $(this).prop('checked');

        $('input[data-group="' + group + '"]').not(this).prop('checked', isChecked);
    });

    // Mettre à jour le toggle de groupe quand on change une capability
    $('.rm-capability-item input[type="checkbox"]').on('change', function() {
        const group = $(this).data('group');
        const groupCheckboxes = $('input[data-group="' + group + '"]').not('.rm-group-toggle');
        const checkedCount = groupCheckboxes.filter(':checked').length;
        const toggle = $('.rm-group-toggle[data-group="' + group + '"]');

        if (checkedCount === 0) {
            toggle.prop('checked', false).prop('indeterminate', false);
        } else if (checkedCount === groupCheckboxes.length) {
            toggle.prop('checked', true).prop('indeterminate', false);
        } else {
            toggle.prop('indeterminate', true);
        }
    });

    // Initialiser l'état des toggles
    $('.rm-group-toggle').each(function() {
        const group = $(this).data('group');
        const groupCheckboxes = $('input[data-group="' + group + '"]').not('.rm-group-toggle');
        const checkedCount = groupCheckboxes.filter(':checked').length;

        if (checkedCount === groupCheckboxes.length && checkedCount > 0) {
            $(this).prop('checked', true);
        } else if (checkedCount > 0) {
            $(this).prop('indeterminate', true);
        }
    });

    // Soumettre le formulaire via AJAX
    $('#rm-edit-role-form').on('submit', function(e) {
        e.preventDefault();

        const $form = $(this);
        const $submitBtn = $form.find('button[type="submit"]');
        const originalText = $submitBtn.text();

        // Désactiver le bouton
        $submitBtn.prop('disabled', true).text('Enregistrement en cours...');

        // Collecter les données
        const formData = {
            action: 'rm_update_role',
            nonce: roleManagerConfig.nonce,
            slug: $('input[name="slug"]').val(),
            name: $('#role_name').val(),
            capabilities: []
        };

        // Collecter les capabilities cochées
        $('input[name="capabilities[]"]:checked').each(function() {
            formData.capabilities.push($(this).val());
        });

        console.log('Sending data:', formData);

        $.ajax({
            url: roleManagerConfig.ajaxUrl,
            type: 'POST',
            data: formData,
            success: function(response) {
                console.log('Response:', response);
                if (response.success) {
                    window.location.href = '<?php echo admin_url('admin.php?page=role-manager&updated=success'); ?>';
                } else {
                    alert(response.data.message || roleManagerConfig.i18n.error);
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                console.error('Response:', xhr.responseText);
                alert(roleManagerConfig.i18n.error + ': ' + error);
                $submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });
});
</script>
