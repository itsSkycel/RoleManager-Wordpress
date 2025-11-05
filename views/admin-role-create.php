<?php
/**
 * Vue : Créer un rôle
 * @var array $capabilities
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap role-manager">
    <h1>Créer un nouveau rôle</h1>

    <form id="rm-create-role-form" method="post" action="">
        <?php wp_nonce_field('role_manager_create_role', 'rm_nonce'); ?>
        <input type="hidden" name="action" value="rm_create_role">

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="role_name">Nom du rôle *</label>
                </th>
                <td>
                    <input type="text"
                           id="role_name"
                           name="name"
                           class="regular-text"
                           required>
                    <p class="description">
                        Le nom affiché du rôle (ex: "Modérateur")
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="role_slug">Slug du rôle *</label>
                </th>
                <td>
                    <input type="text"
                           id="role_slug"
                           name="slug"
                           class="regular-text"
                           pattern="[a-z0-9_-]+"
                           required>
                    <p class="description">
                        Identifiant unique (lettres minuscules, chiffres, tirets et underscores uniquement)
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
                                       data-group="<?php echo esc_attr($group_key); ?>">
                                <code><?php echo esc_html($cap); ?></code>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="submit">
            <button type="submit" class="button button-primary button-large">
                Créer le rôle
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
    // Auto-générer le slug depuis le nom
    $('#role_name').on('input', function() {
        if (!$('#role_slug').data('manual')) {
            const name = $(this).val();
            const slug = name
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9]+/g, '_')
                .replace(/^_+|_+$/g, '');
            $('#role_slug').val(slug);
        }
    });

    // Marquer le slug comme modifié manuellement
    $('#role_slug').on('input', function() {
        $(this).data('manual', true);
    });

    // Gestion du toggle de groupe
    $('.rm-group-toggle').on('change', function() {
        const group = $(this).data('group');
        const isChecked = $(this).prop('checked');
        $('input[data-group="' + group + '"]').not(this).prop('checked', isChecked);
    });

    // Mettre à jour le toggle de groupe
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

    // Soumettre le formulaire via AJAX
    $('#rm-create-role-form').on('submit', function(e) {
        e.preventDefault();

        const $form = $(this);
        const $submitBtn = $form.find('button[type="submit"]');
        const originalText = $submitBtn.text();

        // Désactiver le bouton
        $submitBtn.prop('disabled', true).text('Création en cours...');

        // Collecter les données
        const formData = {
            action: 'rm_create_role',
            nonce: roleManagerConfig.nonce,
            name: $('#role_name').val(),
            slug: $('#role_slug').val(),
            capabilities: []
        };

        // Collecter les capabilities cochées
        $('input[name="capabilities[]"]:checked').each(function() {
            formData.capabilities.push($(this).val());
        });

        console.log('=== AJAX Request Starting ===');
        console.log('URL:', roleManagerConfig.ajaxUrl);
        console.log('Sending data:', formData);
        console.log('roleManagerConfig:', roleManagerConfig);

        $.ajax({
            url: roleManagerConfig.ajaxUrl,
            type: 'POST',
            data: formData,
            timeout: 30000, // 30 secondes
            beforeSend: function() {
                console.log('Request sent!');
            },
            success: function(response) {
                console.log('=== SUCCESS ===');
                console.log('Response:', response);
                console.log('Response type:', typeof response);

                if (response && response.success) {
                    console.log('Redirecting...');
                    window.location.href = '<?php echo admin_url('admin.php?page=role-manager&created=success'); ?>';
                } else {
                    console.log('Request failed:', response);
                    alert(response && response.data && response.data.message ? response.data.message : roleManagerConfig.i18n.error);
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.log('=== ERROR ===');
                console.error('AJAX Error status:', status);
                console.error('AJAX Error:', error);
                console.error('XHR status:', xhr.status);
                console.error('XHR statusText:', xhr.statusText);
                console.error('Response Text:', xhr.responseText);

                let errorMsg = roleManagerConfig.i18n.error;
                if (status === 'timeout') {
                    errorMsg = 'La requête a pris trop de temps (timeout)';
                } else if (xhr.status === 0) {
                    errorMsg = 'Impossible de contacter le serveur. Vérifiez votre connexion.';
                } else if (xhr.status === 403) {
                    errorMsg = 'Accès refusé (403). Problème de permissions ou de nonce.';
                } else if (xhr.status === 404) {
                    errorMsg = 'URL introuvable (404). Vérifiez admin-ajax.php';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erreur serveur (500). Vérifiez les logs PHP.';
                }

                alert(errorMsg + '\n\nDétails: ' + error);
                $submitBtn.prop('disabled', false).text(originalText);
            },
            complete: function() {
                console.log('=== Request Complete ===');
            }
        });
    });
});
</script>
