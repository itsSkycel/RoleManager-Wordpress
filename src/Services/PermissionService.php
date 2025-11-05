<?php

namespace RoleManager\Services;

/**
 * Service de gestion des permissions (capabilities)
 */
class PermissionService
{
    /**
     * Récupère toutes les capabilities disponibles dans le système
     */
    public function getAllCapabilities(): array
    {
        $capabilities = [];

        // Récupérer toutes les capabilities depuis tous les rôles
        global $wp_roles;

        if (!isset($wp_roles)) {
            $wp_roles = new \WP_Roles();
        }

        foreach ($wp_roles->roles as $role) {
            if (isset($role['capabilities'])) {
                foreach ($role['capabilities'] as $cap => $granted) {
                    $capabilities[$cap] = true;
                }
            }
        }

        // Ajouter les capabilities communes WordPress
        $defaultCapabilities = $this->getDefaultWordPressCapabilities();
        foreach ($defaultCapabilities as $group => $caps) {
            foreach ($caps as $cap) {
                $capabilities[$cap] = true;
            }
        }

        ksort($capabilities);

        return $this->groupCapabilities(array_keys($capabilities));
    }

    /**
     * Groupe les capabilities par catégorie
     */
    public function groupCapabilities(array $capabilities): array
    {
        $groups = [
            'posts' => [
                'label' => 'Articles',
                'capabilities' => []
            ],
            'pages' => [
                'label' => 'Pages',
                'capabilities' => []
            ],
            'media' => [
                'label' => 'Médias',
                'capabilities' => []
            ],
            'comments' => [
                'label' => 'Commentaires',
                'capabilities' => []
            ],
            'themes' => [
                'label' => 'Thèmes',
                'capabilities' => []
            ],
            'plugins' => [
                'label' => 'Plugins',
                'capabilities' => []
            ],
            'users' => [
                'label' => 'Utilisateurs',
                'capabilities' => []
            ],
            'settings' => [
                'label' => 'Réglages',
                'capabilities' => []
            ],
            'categories' => [
                'label' => 'Catégories et Tags',
                'capabilities' => []
            ],
            'custom' => [
                'label' => 'Personnalisées',
                'capabilities' => []
            ]
        ];

        foreach ($capabilities as $cap) {
            $added = false;

            // Posts
            if (preg_match('/(edit|publish|delete|read)_(post|posts|others_posts|private_posts|published_posts)/', $cap)) {
                $groups['posts']['capabilities'][] = $cap;
                $added = true;
            }
            // Pages
            elseif (preg_match('/(edit|publish|delete|read)_(page|pages|others_pages|private_pages|published_pages)/', $cap)) {
                $groups['pages']['capabilities'][] = $cap;
                $added = true;
            }
            // Media
            elseif (preg_match('/upload_files/', $cap)) {
                $groups['media']['capabilities'][] = $cap;
                $added = true;
            }
            // Comments
            elseif (preg_match('/moderate_comments/', $cap)) {
                $groups['comments']['capabilities'][] = $cap;
                $added = true;
            }
            // Themes
            elseif (preg_match('/(edit|switch|install|update|delete)_(themes|theme_options)/', $cap)) {
                $groups['themes']['capabilities'][] = $cap;
                $added = true;
            }
            // Plugins
            elseif (preg_match('/(activate|edit|install|update|delete)_plugins/', $cap)) {
                $groups['plugins']['capabilities'][] = $cap;
                $added = true;
            }
            // Users
            elseif (preg_match('/(list|create|edit|delete|promote|remove)_users/', $cap)) {
                $groups['users']['capabilities'][] = $cap;
                $added = true;
            }
            // Settings
            elseif (preg_match('/manage_(options|categories|links)/', $cap)) {
                $groups['settings']['capabilities'][] = $cap;
                $added = true;
            }
            // Categories
            elseif (preg_match('/(manage|edit|delete|assign)_(categories|tags)/', $cap)) {
                $groups['categories']['capabilities'][] = $cap;
                $added = true;
            }

            // Si pas encore ajouté, mettre dans custom
            if (!$added) {
                $groups['custom']['capabilities'][] = $cap;
            }
        }

        // Retirer les groupes vides
        foreach ($groups as $key => $group) {
            if (empty($group['capabilities'])) {
                unset($groups[$key]);
            }
        }

        return $groups;
    }

    /**
     * Capabilities WordPress par défaut
     */
    private function getDefaultWordPressCapabilities(): array
    {
        return [
            'posts' => [
                'edit_posts',
                'edit_others_posts',
                'edit_published_posts',
                'publish_posts',
                'read_private_posts',
                'delete_posts',
                'delete_private_posts',
                'delete_published_posts',
                'delete_others_posts',
            ],
            'pages' => [
                'edit_pages',
                'edit_others_pages',
                'edit_published_pages',
                'publish_pages',
                'read_private_pages',
                'delete_pages',
                'delete_private_pages',
                'delete_published_pages',
                'delete_others_pages',
            ],
            'media' => [
                'upload_files',
                'edit_files',
            ],
            'comments' => [
                'moderate_comments',
            ],
            'themes' => [
                'switch_themes',
                'edit_themes',
                'edit_theme_options',
                'install_themes',
                'update_themes',
                'delete_themes',
            ],
            'plugins' => [
                'activate_plugins',
                'edit_plugins',
                'install_plugins',
                'update_plugins',
                'delete_plugins',
            ],
            'users' => [
                'list_users',
                'create_users',
                'edit_users',
                'delete_users',
                'promote_users',
                'remove_users',
            ],
            'settings' => [
                'manage_options',
                'manage_categories',
                'manage_links',
                'unfiltered_html',
                'unfiltered_upload',
            ],
            'other' => [
                'read',
                'import',
                'export',
            ]
        ];
    }

    /**
     * Crée une nouvelle capability personnalisée
     */
    public function createCapability(string $capability, string $label = '', array $roles = []): bool
    {
        if (empty($capability)) {
            throw new \Exception("Le nom de la capability ne peut pas être vide.");
        }

        // Valider le format
        if (!preg_match('/^[a-z0-9_]+$/', $capability)) {
            throw new \Exception("Le nom de la capability doit contenir uniquement des lettres minuscules, chiffres et underscores.");
        }

        // Ajouter la capability aux rôles spécifiés
        foreach ($roles as $roleSlug) {
            $role = get_role($roleSlug);
            if ($role) {
                $role->add_cap($capability);
            }
        }

        // Sauvegarder le label dans les options
        if (!empty($label)) {
            $labels = get_option('role_manager_capability_labels', []);
            $labels[$capability] = $label;
            update_option('role_manager_capability_labels', $labels);
        }

        do_action('role_manager_capability_created', $capability, $label, $roles);

        return true;
    }

    /**
     * Supprime une capability de tous les rôles
     */
    public function deleteCapability(string $capability): bool
    {
        global $wp_roles;

        if (!isset($wp_roles)) {
            $wp_roles = new \WP_Roles();
        }

        // Retirer la capability de tous les rôles
        foreach ($wp_roles->roles as $slug => $role) {
            $roleObj = get_role($slug);
            if ($roleObj && isset($roleObj->capabilities[$capability])) {
                $roleObj->remove_cap($capability);
            }
        }

        // Supprimer le label
        $labels = get_option('role_manager_capability_labels', []);
        if (isset($labels[$capability])) {
            unset($labels[$capability]);
            update_option('role_manager_capability_labels', $labels);
        }

        do_action('role_manager_capability_deleted', $capability);

        return true;
    }

    /**
     * Récupère les labels des capabilities personnalisées
     */
    public function getCapabilityLabels(): array
    {
        return get_option('role_manager_capability_labels', []);
    }

    /**
     * Récupère le label d'une capability
     */
    public function getCapabilityLabel(string $capability): string
    {
        $labels = $this->getCapabilityLabels();

        if (isset($labels[$capability])) {
            return $labels[$capability];
        }

        // Générer un label depuis le slug
        return ucwords(str_replace('_', ' ', $capability));
    }

    /**
     * Vérifie quels rôles possèdent une capability
     */
    public function getRolesWithCapability(string $capability): array
    {
        global $wp_roles;

        if (!isset($wp_roles)) {
            $wp_roles = new \WP_Roles();
        }

        $rolesWithCap = [];

        foreach ($wp_roles->roles as $slug => $role) {
            if (isset($role['capabilities'][$capability]) && $role['capabilities'][$capability]) {
                $rolesWithCap[] = $slug;
            }
        }

        return $rolesWithCap;
    }

    /**
     * Clone les capacités d'un rôle vers un autre
     */
    public function cloneCapabilities(string $fromRole, string $toRole): bool
    {
        $sourceRole = get_role($fromRole);
        $targetRole = get_role($toRole);

        if (!$sourceRole || !$targetRole) {
            throw new \Exception("Un des rôles n'existe pas.");
        }

        // Retirer toutes les capabilities du rôle cible
        foreach ($targetRole->capabilities as $cap => $granted) {
            $targetRole->remove_cap($cap);
        }

        // Ajouter toutes les capabilities du rôle source
        foreach ($sourceRole->capabilities as $cap => $granted) {
            if ($granted) {
                $targetRole->add_cap($cap);
            }
        }

        do_action('role_manager_capabilities_cloned', $fromRole, $toRole);

        return true;
    }
}
