<?php

namespace RoleManager\Core;

use RoleManager\Services\RoleService;
use RoleManager\Services\PermissionService;

/**
 * Classe principale du plugin - Pattern Singleton
 */
class Plugin
{
    private static ?self $instance = null;
    private Container $container;

    private function __construct()
    {
        $this->container = new Container();
        $this->registerServices();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Enregistre les services dans le conteneur (pattern Service Container)
     */
    private function registerServices(): void
    {
        // Enregistrer les services principaux
        $this->container->singleton(RoleService::class, function () {
            return new RoleService();
        });

        $this->container->singleton(PermissionService::class, function () {
            return new PermissionService();
        });
    }

    /**
     * Démarre le plugin
     */
    public function boot(): void
    {
        $this->setupDatabase();
        $this->registerAdminMenu();
        $this->registerAjaxHandlers();
        $this->registerAssets();

        // Hook pour étendre le plugin
        do_action('role_manager_booted', $this);
    }

    /**
     * Configure la base de données
     */
    private function setupDatabase(): void
    {
        add_action('admin_init', function (): void {
            $version = get_option('role_manager_version', '0');

            if (version_compare($version, ROLE_MANAGER_VERSION, '<')) {
                $this->createTables();
                update_option('role_manager_version', ROLE_MANAGER_VERSION);
            }
        });
    }

    /**
     * Crée les tables personnalisées si nécessaire
     */
    private function createTables(): void
    {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Table pour les métadonnées des rôles
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}role_meta (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            role_name varchar(100) NOT NULL,
            meta_key varchar(255) NOT NULL,
            meta_value longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY role_name (role_name),
            KEY meta_key (meta_key)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Enregistre le menu d'administration
     */
    private function registerAdminMenu(): void
    {
        add_action('admin_menu', function (): void {
            // Menu principal
            add_menu_page(
                'Gestion des Rôles',
                'Rôles & Permissions',
                'manage_options',
                'role-manager',
                [$this, 'renderRolesPage'],
                'dashicons-admin-users',
                25
            );

            // Sous-menu Rôles
            add_submenu_page(
                'role-manager',
                'Gérer les Rôles',
                'Rôles',
                'manage_options',
                'role-manager',
                [$this, 'renderRolesPage']
            );

            // Sous-menu Permissions
            add_submenu_page(
                'role-manager',
                'Gérer les Permissions',
                'Permissions',
                'manage_options',
                'role-permissions',
                [$this, 'renderPermissionsPage']
            );

            // Sous-menu Créer un rôle (masqué du menu)
            add_submenu_page(
                null,
                'Créer un Rôle',
                'Créer un Rôle',
                'manage_options',
                'role-create',
                [$this, 'renderCreateRolePage']
            );

            // Sous-menu Éditer un rôle (masqué du menu)
            add_submenu_page(
                null,
                'Éditer un Rôle',
                'Éditer un Rôle',
                'manage_options',
                'role-edit',
                [$this, 'renderEditRolePage']
            );
        });
    }

    /**
     * Enregistre les handlers AJAX
     */
    private function registerAjaxHandlers(): void
    {
        // Créer un rôle
        add_action('wp_ajax_rm_create_role', [$this, 'ajaxCreateRole']);

        // Modifier un rôle
        add_action('wp_ajax_rm_update_role', [$this, 'ajaxUpdateRole']);

        // Supprimer un rôle
        add_action('wp_ajax_rm_delete_role', [$this, 'ajaxDeleteRole']);

        // Dupliquer un rôle
        add_action('wp_ajax_rm_duplicate_role', [$this, 'ajaxDuplicateRole']);

        // Obtenir les permissions d'un rôle
        add_action('wp_ajax_rm_get_role_capabilities', [$this, 'ajaxGetRoleCapabilities']);
    }

    /**
     * Enregistre les assets (CSS/JS)
     */
    private function registerAssets(): void
    {
        add_action('admin_enqueue_scripts', function (string $hook): void {
            // Pour le moment, charger sur toutes les pages admin pour tester
            // TODO: Optimiser pour charger uniquement sur les pages role-manager

            wp_enqueue_style(
                'role-manager-admin',
                ROLE_MANAGER_URL . 'assets/css/admin.css',
                [],
                ROLE_MANAGER_VERSION . '.' . time() // Cache busting
            );

            wp_enqueue_script(
                'role-manager-admin',
                ROLE_MANAGER_URL . 'assets/js/admin.js',
                ['jquery'],
                ROLE_MANAGER_VERSION . '.' . time(), // Cache busting
                true
            );

            wp_localize_script('role-manager-admin', 'roleManagerConfig', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('role_manager_nonce'),
                'i18n' => [
                    'confirmDelete' => 'Êtes-vous sûr de vouloir supprimer ce rôle ?',
                    'error' => 'Une erreur est survenue',
                    'success' => 'Opération réussie',
                ]
            ]);
        });
    }

    /**
     * Récupère le conteneur de services
     */
    public function getContainer(): Container
    {
        return $this->container;
    }

    /**
     * Raccourci pour récupérer un service
     */
    public function make(string $abstract): mixed
    {
        return $this->container->make($abstract);
    }

    // ========================================================================
    // RENDERERS DE PAGES
    // ========================================================================

    public function renderRolesPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Vous n\'avez pas les permissions nécessaires.');
        }

        $roleService = $this->make(RoleService::class);
        $roles = $roleService->getAllRoles();

        require_once ROLE_MANAGER_PATH . '/views/admin-roles.php';
    }

    public function renderPermissionsPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Vous n\'avez pas les permissions nécessaires.');
        }

        $permissionService = $this->make(PermissionService::class);
        $capabilities = $permissionService->getAllCapabilities();

        require_once ROLE_MANAGER_PATH . '/views/admin-permissions.php';
    }

    public function renderCreateRolePage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Vous n\'avez pas les permissions nécessaires.');
        }

        $permissionService = $this->make(PermissionService::class);
        $capabilities = $permissionService->getAllCapabilities();

        require_once ROLE_MANAGER_PATH . '/views/admin-role-create.php';
    }

    public function renderEditRolePage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Vous n\'avez pas les permissions nécessaires.');
        }

        $role_slug = $_GET['role'] ?? '';
        if (empty($role_slug)) {
            wp_die('Rôle non spécifié.');
        }

        $roleService = $this->make(RoleService::class);
        $role = $roleService->getRole($role_slug);

        if (!$role) {
            wp_die('Rôle introuvable.');
        }

        $permissionService = $this->make(PermissionService::class);
        $capabilities = $permissionService->getAllCapabilities();

        require_once ROLE_MANAGER_PATH . '/views/admin-role-edit.php';
    }

    // ========================================================================
    // HANDLERS AJAX
    // ========================================================================

    public function ajaxCreateRole(): void
    {
        // Log pour débugger
        error_log('ajaxCreateRole called');
        error_log('POST data: ' . print_r($_POST, true));

        // Vérifier le nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'role_manager_nonce')) {
            wp_send_json_error(['message' => 'Nonce invalide']);
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Permission refusée']);
            return;
        }

        $roleService = $this->make(RoleService::class);

        $name = sanitize_text_field($_POST['name'] ?? '');
        $slug = sanitize_key($_POST['slug'] ?? '');
        $capabilities = $_POST['capabilities'] ?? [];

        error_log("Creating role: slug=$slug, name=$name, caps=" . count($capabilities));

        try {
            $result = $roleService->createRole($slug, $name, $capabilities);

            if ($result) {
                wp_send_json_success([
                    'message' => 'Rôle créé avec succès',
                    'role' => $slug
                ]);
            } else {
                wp_send_json_error(['message' => 'Erreur lors de la création du rôle']);
            }
        } catch (\Exception $e) {
            error_log('Error creating role: ' . $e->getMessage());
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    public function ajaxUpdateRole(): void
    {
        error_log('ajaxUpdateRole called');

        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'role_manager_nonce')) {
            wp_send_json_error(['message' => 'Nonce invalide']);
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Permission refusée']);
            return;
        }

        $roleService = $this->make(RoleService::class);

        $slug = sanitize_key($_POST['slug'] ?? '');
        $name = sanitize_text_field($_POST['name'] ?? '');
        $capabilities = $_POST['capabilities'] ?? [];

        error_log("Updating role: slug=$slug, name=$name, caps=" . count($capabilities));

        try {
            $result = $roleService->updateRole($slug, $name, $capabilities);

            if ($result) {
                wp_send_json_success(['message' => 'Rôle mis à jour avec succès']);
            } else {
                wp_send_json_error(['message' => 'Erreur lors de la mise à jour du rôle']);
            }
        } catch (\Exception $e) {
            error_log('Error updating role: ' . $e->getMessage());
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    public function ajaxDeleteRole(): void
    {
        check_ajax_referer('role_manager_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Permission refusée']);
            return;
        }

        $roleService = $this->make(RoleService::class);
        $slug = sanitize_key($_POST['slug'] ?? '');

        try {
            $result = $roleService->deleteRole($slug);

            if ($result) {
                wp_send_json_success(['message' => 'Rôle supprimé avec succès']);
            } else {
                wp_send_json_error(['message' => 'Erreur lors de la suppression du rôle']);
            }
        } catch (\Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    public function ajaxDuplicateRole(): void
    {
        check_ajax_referer('role_manager_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Permission refusée']);
            return;
        }

        $roleService = $this->make(RoleService::class);
        $slug = sanitize_key($_POST['slug'] ?? '');
        $newName = sanitize_text_field($_POST['new_name'] ?? '');

        try {
            $result = $roleService->duplicateRole($slug, $newName);

            if ($result) {
                wp_send_json_success([
                    'message' => 'Rôle dupliqué avec succès',
                    'role' => $result
                ]);
            } else {
                wp_send_json_error(['message' => 'Erreur lors de la duplication du rôle']);
            }
        } catch (\Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    public function ajaxGetRoleCapabilities(): void
    {
        check_ajax_referer('role_manager_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Permission refusée']);
            return;
        }

        $roleService = $this->make(RoleService::class);
        $slug = sanitize_key($_POST['slug'] ?? '');

        $role = $roleService->getRole($slug);

        if (!$role) {
            wp_send_json_error(['message' => 'Rôle introuvable']);
            return;
        }

        wp_send_json_success([
            'capabilities' => $role->capabilities
        ]);
    }
}
