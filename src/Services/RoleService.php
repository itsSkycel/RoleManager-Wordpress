<?php

namespace RoleManager\Services;

use WP_Role;

/**
 * Service de gestion des rôles
 * Pattern Service Layer (inspiré de Laravel/Symfony)
 */
class RoleService
{
    /**
     * Rôles WordPress protégés (non supprimables)
     */
    private const PROTECTED_ROLES = [
        'administrator',
        'editor',
        'author',
        'contributor',
        'subscriber'
    ];

    /**
     * Récupère tous les rôles
     */
    public function getAllRoles(): array
    {
        global $wp_roles;

        if (!isset($wp_roles)) {
            $wp_roles = new \WP_Roles();
        }

        $roles = [];
        foreach ($wp_roles->roles as $slug => $role) {
            $roles[$slug] = [
                'slug' => $slug,
                'name' => $role['name'],
                'capabilities' => $role['capabilities'] ?? [],
                'is_protected' => $this->isProtectedRole($slug),
                'user_count' => $this->getUserCountByRole($slug)
            ];
        }

        return $roles;
    }

    /**
     * Récupère un rôle spécifique
     */
    public function getRole(string $slug): ?WP_Role
    {
        return get_role($slug);
    }

    /**
     * Crée un nouveau rôle
     */
    public function createRole(string $slug, string $name, array $capabilities = []): bool
    {
        // Vérifier si le rôle existe déjà
        if (get_role($slug)) {
            throw new \Exception("Le rôle '{$slug}' existe déjà.");
        }

        // Valider le slug
        if (empty($slug) || !preg_match('/^[a-z0-9_-]+$/', $slug)) {
            throw new \Exception("Le slug du rôle est invalide. Utilisez uniquement des lettres minuscules, chiffres, tirets et underscores.");
        }

        // Valider le nom
        if (empty($name)) {
            throw new \Exception("Le nom du rôle ne peut pas être vide.");
        }

        // Formater les capabilities
        $formattedCapabilities = $this->formatCapabilities($capabilities);

        // Créer le rôle
        $role = add_role($slug, $name, $formattedCapabilities);

        if (!$role) {
            throw new \Exception("Erreur lors de la création du rôle.");
        }

        // Déclencher un hook
        do_action('role_manager_role_created', $slug, $name, $formattedCapabilities);

        return true;
    }

    /**
     * Met à jour un rôle existant
     */
    public function updateRole(string $slug, string $name, array $capabilities = []): bool
    {
        $role = $this->getRole($slug);

        if (!$role) {
            throw new \Exception("Le rôle '{$slug}' n'existe pas.");
        }

        // Vérifier si le rôle est protégé (on peut modifier ses capacités mais avec prudence)
        if ($this->isProtectedRole($slug)) {
            // Permettre la modification mais avertir
            do_action('role_manager_protected_role_modified', $slug);
        }

        // Mettre à jour le nom du rôle
        global $wp_roles;
        $wp_roles->roles[$slug]['name'] = $name;
        update_option($wp_roles->role_key, $wp_roles->roles);

        // Retirer toutes les capacités actuelles
        foreach ($role->capabilities as $cap => $granted) {
            $role->remove_cap($cap);
        }

        // Ajouter les nouvelles capacités
        $formattedCapabilities = $this->formatCapabilities($capabilities);
        foreach ($formattedCapabilities as $cap => $granted) {
            if ($granted) {
                $role->add_cap($cap);
            }
        }

        // Déclencher un hook
        do_action('role_manager_role_updated', $slug, $name, $formattedCapabilities);

        return true;
    }

    /**
     * Supprime un rôle
     */
    public function deleteRole(string $slug): bool
    {
        // Vérifier si le rôle est protégé
        if ($this->isProtectedRole($slug)) {
            throw new \Exception("Le rôle '{$slug}' est protégé et ne peut pas être supprimé.");
        }

        // Vérifier si des utilisateurs ont ce rôle
        $userCount = $this->getUserCountByRole($slug);
        if ($userCount > 0) {
            throw new \Exception("Impossible de supprimer le rôle '{$slug}'. {$userCount} utilisateur(s) possède(nt) ce rôle. Veuillez d'abord les réassigner.");
        }

        // Supprimer le rôle
        remove_role($slug);

        // Déclencher un hook
        do_action('role_manager_role_deleted', $slug);

        return true;
    }

    /**
     * Duplique un rôle
     */
    public function duplicateRole(string $sourceSlug, string $newName): ?string
    {
        $sourceRole = $this->getRole($sourceSlug);

        if (!$sourceRole) {
            throw new \Exception("Le rôle source '{$sourceSlug}' n'existe pas.");
        }

        // Générer un nouveau slug
        $newSlug = $this->generateSlug($newName);

        // Vérifier que le nouveau slug n'existe pas
        $counter = 1;
        $originalSlug = $newSlug;
        while (get_role($newSlug)) {
            $newSlug = $originalSlug . '_' . $counter;
            $counter++;
        }

        // Créer le nouveau rôle avec les mêmes capacités
        $this->createRole($newSlug, $newName, $sourceRole->capabilities);

        return $newSlug;
    }

    /**
     * Ajoute une capacité à un rôle
     */
    public function addCapability(string $slug, string $capability): bool
    {
        $role = $this->getRole($slug);

        if (!$role) {
            throw new \Exception("Le rôle '{$slug}' n'existe pas.");
        }

        $role->add_cap($capability);

        do_action('role_manager_capability_added', $slug, $capability);

        return true;
    }

    /**
     * Retire une capacité d'un rôle
     */
    public function removeCapability(string $slug, string $capability): bool
    {
        $role = $this->getRole($slug);

        if (!$role) {
            throw new \Exception("Le rôle '{$slug}' n'existe pas.");
        }

        $role->remove_cap($capability);

        do_action('role_manager_capability_removed', $slug, $capability);

        return true;
    }

    /**
     * Vérifie si un rôle est protégé
     */
    public function isProtectedRole(string $slug): bool
    {
        return in_array($slug, self::PROTECTED_ROLES, true);
    }

    /**
     * Compte les utilisateurs ayant un rôle spécifique
     */
    public function getUserCountByRole(string $slug): int
    {
        $users = get_users([
            'role' => $slug,
            'count_total' => true,
            'number' => 1
        ]);

        return (int) $users;
    }

    /**
     * Réassigne les utilisateurs d'un rôle à un autre
     */
    public function reassignUsers(string $fromRole, string $toRole): int
    {
        $users = get_users(['role' => $fromRole]);
        $count = 0;

        foreach ($users as $user) {
            $user->remove_role($fromRole);
            $user->add_role($toRole);
            $count++;
        }

        do_action('role_manager_users_reassigned', $fromRole, $toRole, $count);

        return $count;
    }

    /**
     * Exporte un rôle au format JSON
     */
    public function exportRole(string $slug): ?array
    {
        $role = $this->getRole($slug);

        if (!$role) {
            return null;
        }

        global $wp_roles;

        return [
            'slug' => $slug,
            'name' => $wp_roles->roles[$slug]['name'] ?? $slug,
            'capabilities' => $role->capabilities,
            'exported_at' => current_time('mysql'),
            'exported_by' => get_current_user_id()
        ];
    }

    /**
     * Importe un rôle depuis un tableau
     */
    public function importRole(array $data): bool
    {
        if (!isset($data['slug'], $data['name'], $data['capabilities'])) {
            throw new \Exception("Données d'import invalides.");
        }

        return $this->createRole($data['slug'], $data['name'], $data['capabilities']);
    }

    /**
     * Génère un slug à partir d'un nom
     */
    private function generateSlug(string $name): string
    {
        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim($slug, '_');

        return $slug;
    }

    /**
     * Formate les capacités pour WordPress
     */
    private function formatCapabilities(array $capabilities): array
    {
        $formatted = [];

        foreach ($capabilities as $cap) {
            if (is_string($cap)) {
                $formatted[$cap] = true;
            } elseif (is_array($cap) && isset($cap['name'])) {
                $formatted[$cap['name']] = $cap['granted'] ?? true;
            }
        }

        return $formatted;
    }
}
