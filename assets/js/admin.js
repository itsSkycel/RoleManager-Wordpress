/**
 * Role Manager - Admin JavaScript
 */

(function($) {
    'use strict';

    const RoleManager = {
        init() {
            this.initDeleteRole();
            this.initDuplicateRole();
            this.initModals();
        },

        /**
         * Gestion de la suppression de rôle
         */
        initDeleteRole() {
            $(document).on('click', '.rm-delete-role', function(e) {
                e.preventDefault();

                const $btn = $(this);
                const roleSlug = $btn.data('role');
                const userCount = parseInt($btn.data('user-count'), 10);

                let confirmMessage = roleManagerConfig.i18n.confirmDelete;

                if (userCount > 0) {
                    confirmMessage = `Ce rôle est attribué à ${userCount} utilisateur(s). Vous devez d'abord réassigner ces utilisateurs avant de supprimer le rôle.`;
                    alert(confirmMessage);
                    return;
                }

                if (!confirm(confirmMessage)) {
                    return;
                }

                // Désactiver le bouton
                $btn.prop('disabled', true).text('Suppression...');

                $.ajax({
                    url: roleManagerConfig.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'rm_delete_role',
                        slug: roleSlug,
                        nonce: roleManagerConfig.nonce
                    },
                    success(response) {
                        if (response.success) {
                            // Retirer la ligne du tableau
                            $btn.closest('tr').fadeOut(400, function() {
                                $(this).remove();
                            });

                            // Afficher un message de succès
                            RoleManager.showNotice('success', response.data.message || roleManagerConfig.i18n.success);
                        } else {
                            alert(response.data.message || roleManagerConfig.i18n.error);
                            $btn.prop('disabled', false).text('Supprimer');
                        }
                    },
                    error() {
                        alert(roleManagerConfig.i18n.error);
                        $btn.prop('disabled', false).text('Supprimer');
                    }
                });
            });
        },

        /**
         * Gestion de la duplication de rôle
         */
        initDuplicateRole() {
            $(document).on('click', '.rm-duplicate-role', function(e) {
                e.preventDefault();

                const roleSlug = $(this).data('role');
                const $modal = $('#rm-duplicate-modal');

                // Remplir le formulaire
                $('#duplicate-role-slug').val(roleSlug);
                $('#duplicate-role-name').val('').focus();

                // Afficher le modal
                $modal.fadeIn(200);
            });

            // Soumettre le formulaire de duplication
            $('#rm-duplicate-form').on('submit', function(e) {
                e.preventDefault();

                const $form = $(this);
                const roleSlug = $('#duplicate-role-slug').val();
                const newName = $('#duplicate-role-name').val();

                if (!newName) {
                    alert('Veuillez saisir un nom pour le nouveau rôle.');
                    return;
                }

                // Désactiver le bouton
                $form.find('button[type="submit"]')
                    .prop('disabled', true)
                    .text('Duplication...');

                $.ajax({
                    url: roleManagerConfig.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'rm_duplicate_role',
                        slug: roleSlug,
                        new_name: newName,
                        nonce: roleManagerConfig.nonce
                    },
                    success(response) {
                        if (response.success) {
                            // Fermer le modal
                            $('#rm-duplicate-modal').fadeOut(200);

                            // Recharger la page
                            window.location.reload();
                        } else {
                            alert(response.data.message || roleManagerConfig.i18n.error);
                            $form.find('button[type="submit"]')
                                .prop('disabled', false)
                                .text('Dupliquer');
                        }
                    },
                    error() {
                        alert(roleManagerConfig.i18n.error);
                        $form.find('button[type="submit"]')
                            .prop('disabled', false)
                            .text('Dupliquer');
                    }
                });
            });
        },

        /**
         * Gestion des modals
         */
        initModals() {
            // Fermer le modal au clic sur X ou Annuler
            $(document).on('click', '.rm-modal-close', function() {
                $(this).closest('.rm-modal').fadeOut(200);
            });

            // Fermer le modal au clic en dehors
            $(document).on('click', '.rm-modal', function(e) {
                if ($(e.target).hasClass('rm-modal')) {
                    $(this).fadeOut(200);
                }
            });

            // Fermer le modal avec Escape
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape') {
                    $('.rm-modal').fadeOut(200);
                }
            });
        },

        /**
         * Affiche une notice WordPress
         */
        showNotice(type, message) {
            const $notice = $('<div>', {
                class: `notice notice-${type} is-dismissible`,
                html: `<p>${message}</p>`
            });

            $('.wrap').prepend($notice);

            // Auto-dismiss après 5 secondes
            setTimeout(() => {
                $notice.fadeOut(400, function() {
                    $(this).remove();
                });
            }, 5000);
        }
    };

    // Initialiser au chargement du DOM
    $(document).ready(() => {
        RoleManager.init();
    });

})(jQuery);
