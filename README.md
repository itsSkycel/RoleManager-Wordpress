# Role Manager - Plugin WordPress

Plugin de gestion avancée des rôles et permissions WordPress avec une architecture orientée objet moderne, inspirée de Laravel et Symfony.

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.1+-purple.svg)
![WordPress](https://img.shields.io/badge/WordPress-6.0+-green.svg)
![License](https://img.shields.io/badge/license-MIT-orange.svg)

---

## 📋 Table des matières

- [Présentation](#-présentation)
- [Fonctionnalités](#-fonctionnalités)
- [Architecture](#-architecture)
- [Installation](#-installation)
- [Utilisation](#-utilisation)
- [API & Hooks](#-api--hooks)
- [Structure des fichiers](#-structure-des-fichiers)
- [Développement](#-développement)
- [Exemples de code](#-exemples-de-code)
- [FAQ](#-faq)

---

## 🎯 Présentation

**Role Manager** est un plugin WordPress moderne permettant de gérer finement les rôles et permissions de votre site. Contrairement aux plugins traditionnels, celui-ci utilise une architecture orientée objet avancée avec des patterns modernes issus des frameworks PHP populaires.

### Pourquoi ce plugin ?

- ✅ **Architecture moderne** : Utilisation de patterns (Singleton, Service Container, Service Layer)
- ✅ **Code maintenable** : Séparation claire des responsabilités (MVC-like)
- ✅ **Extensible** : Système de hooks WordPress pour étendre les fonctionnalités
- ✅ **Interface intuitive** : Design moderne et responsive
- ✅ **Performance** : Optimisé avec mise en cache et requêtes efficaces
- ✅ **Sécurité** : Vérifications de permissions, nonces, sanitization

---

## ✨ Fonctionnalités

### Gestion des Rôles

- ✅ **Créer** des rôles personnalisés avec permissions granulaires
- ✅ **Modifier** les rôles existants (nom et permissions)
- ✅ **Supprimer** des rôles (avec protection des rôles natifs WordPress)
- ✅ **Dupliquer** un rôle existant pour gagner du temps
- ✅ **Exporter/Importer** des rôles au format JSON
- ✅ **Réassigner** les utilisateurs d'un rôle à un autre
- ✅ **Statistiques** : Nombre d'utilisateurs par rôle, permissions actives

### Gestion des Permissions

- ✅ Vue complète de toutes les **capabilities** WordPress
- ✅ **Groupement automatique** par catégorie (Posts, Pages, Médias, etc.)
- ✅ Visualisation des rôles possédant chaque permission
- ✅ Création de **permissions personnalisées**
- ✅ **Clone** de permissions entre rôles
- ✅ Labels personnalisés pour les capabilities

### Interface Utilisateur

- 🎨 Design moderne et cohérent avec WordPress
- 📊 Dashboard avec statistiques en temps réel
- ⚡ Interface interactive avec AJAX (pas de rechargement de page)
- 📱 Responsive design (mobile, tablette, desktop)
- 🔍 Recherche et filtrage des permissions
- 🌙 Support du mode sombre (optionnel)

---

## 🏗️ Architecture

### Patterns Utilisés

#### 1. **Singleton Pattern**
La classe principale du plugin utilise le pattern Singleton pour garantir une seule instance.

```php
$plugin = Plugin::getInstance();
```

#### 2. **Service Container (IoC)**
Inspiré de Laravel, le conteneur gère les dépendances et l'injection.

```php
$container = $plugin->getContainer();
$roleService = $container->make(RoleService::class);
```

#### 3. **Service Layer**
Séparation de la logique métier dans des services dédiés.

```
- RoleService : Gestion des rôles
- PermissionService : Gestion des permissions
```

#### 4. **Autoloader PSR-4**
Chargement automatique des classes selon le standard PSR-4.

```php
namespace RoleManager\Services;
// Fichier: src/Services/RoleService.php
```

#### 5. **MVC-like Structure**
Séparation Vue/Contrôleur/Modèle (adapté à WordPress).

```
- Views : Interface utilisateur (views/)
- Controllers : Logique de contrôle (Plugin.php)
- Services : Logique métier (src/Services/)
```

### Schéma d'architecture

```
┌─────────────────────────────────────────┐
│           Bootstrap.php                  │
│   (Autoloader PSR-4 + Init)             │
└──────────────┬──────────────────────────┘
               │
               ▼
┌─────────────────────────────────────────┐
│         Plugin.php (Singleton)           │
│   - Enregistrement des hooks            │
│   - Configuration DB                     │
│   - Gestion des menus admin             │
│   - Handlers AJAX                        │
└──────────────┬──────────────────────────┘
               │
               ├──────────────┐
               │              │
               ▼              ▼
┌──────────────────┐  ┌──────────────────┐
│   Container      │  │   Services       │
│   (IoC)          │  │   - RoleService  │
│                  │  │   - PermService  │
└──────────────────┘  └──────────────────┘
               │
               ▼
┌─────────────────────────────────────────┐
│              Views                       │
│   - admin-roles.php                     │
│   - admin-role-create.php               │
│   - admin-role-edit.php                 │
│   - admin-permissions.php               │
└─────────────────────────────────────────┘
```

---

## 📦 Installation

### Méthode 1 : Installation manuelle

1. Téléchargez le plugin
2. Placez le dossier `role-manager` dans `/wp-content/mu-plugins/`
3. Le plugin s'active automatiquement (must-use plugin)

### Méthode 2 : Via Git

```bash
cd wp-content/mu-plugins/
git clone [URL_DU_REPO] role-manager
```

### Prérequis

- **PHP** : 8.1 ou supérieur
- **WordPress** : 6.0 ou supérieur
- **MySQL** : 5.7 ou supérieur

---

## 🚀 Utilisation

### Interface Administrateur

1. Dans le menu WordPress, cliquez sur **"Rôles & Permissions"**
2. Vous accédez à la liste des rôles existants

#### Créer un rôle

1. Cliquez sur **"Créer un rôle"**
2. Renseignez :
   - **Nom du rôle** : Nom affiché (ex: "Modérateur")
   - **Slug** : Identifiant unique (ex: "moderator")
3. Sélectionnez les permissions souhaitées (groupées par catégorie)
4. Cliquez sur **"Créer le rôle"**

#### Modifier un rôle

1. Dans la liste, cliquez sur **"Modifier"**
2. Ajustez le nom et les permissions
3. Cliquez sur **"Enregistrer les modifications"**

#### Dupliquer un rôle

1. Cliquez sur **"Dupliquer"** à côté d'un rôle
2. Donnez un nom au nouveau rôle
3. Le rôle est créé avec les mêmes permissions

#### Supprimer un rôle

1. Cliquez sur **"Supprimer"**
2. Confirmez l'action
3. ⚠️ **Attention** : Les rôles WordPress natifs sont protégés

### Vue Permissions

1. Cliquez sur l'onglet **"Permissions"**
2. Consultez toutes les capabilities par catégorie
3. Voyez quels rôles possèdent chaque permission

---

## 🔧 API & Hooks

### Utilisation Programmatique

#### Récupérer le plugin

```php
use RoleManager\Core\Plugin;

$plugin = Plugin::getInstance();
```

#### Utiliser les services

```php
use RoleManager\Services\RoleService;
use RoleManager\Services\PermissionService;

// Via le conteneur
$roleService = $plugin->make(RoleService::class);
$permService = $plugin->make(PermissionService::class);

// Ou directement
$roleService = new RoleService();
```

### Service RoleService

#### Créer un rôle

```php
$roleService->createRole(
    'moderator',           // slug
    'Modérateur',          // nom
    [                      // capabilities
        'read' => true,
        'edit_posts' => true,
        'moderate_comments' => true
    ]
);
```

#### Modifier un rôle

```php
$roleService->updateRole(
    'moderator',
    'Super Modérateur',
    [
        'read' => true,
        'edit_posts' => true,
        'delete_posts' => true,
        'moderate_comments' => true
    ]
);
```

#### Supprimer un rôle

```php
$roleService->deleteRole('moderator');
```

#### Dupliquer un rôle

```php
$newSlug = $roleService->duplicateRole('editor', 'Super Éditeur');
// Retourne : 'super_editeur'
```

#### Ajouter/Retirer une capability

```php
// Ajouter
$roleService->addCapability('moderator', 'manage_categories');

// Retirer
$roleService->removeCapability('moderator', 'delete_posts');
```

#### Réassigner des utilisateurs

```php
// Déplacer tous les utilisateurs de 'old_role' vers 'new_role'
$count = $roleService->reassignUsers('old_role', 'new_role');
echo "Utilisateurs réassignés : " . $count;
```

#### Exporter/Importer un rôle

```php
// Exporter
$data = $roleService->exportRole('moderator');
file_put_contents('moderator.json', json_encode($data, JSON_PRETTY_PRINT));

// Importer
$data = json_decode(file_get_contents('moderator.json'), true);
$roleService->importRole($data);
```

#### Récupérer les informations

```php
// Tous les rôles
$roles = $roleService->getAllRoles();

// Un rôle spécifique
$role = $roleService->getRole('moderator');

// Nombre d'utilisateurs
$count = $roleService->getUserCountByRole('moderator');

// Vérifier si protégé
$isProtected = $roleService->isProtectedRole('administrator'); // true
```

### Service PermissionService

#### Récupérer les capabilities

```php
// Toutes les capabilities groupées
$capabilities = $permService->getAllCapabilities();

// Rôles ayant une capability
$roles = $permService->getRolesWithCapability('edit_posts');
// Retourne : ['administrator', 'editor', 'author']
```

#### Créer une capability personnalisée

```php
$permService->createCapability(
    'manage_newsletters',        // slug
    'Gérer les newsletters',     // label
    ['administrator', 'editor']  // rôles
);
```

#### Supprimer une capability

```php
// Retire la capability de TOUS les rôles
$permService->deleteCapability('manage_newsletters');
```

#### Cloner les capabilities

```php
// Copier toutes les capabilities de 'editor' vers 'custom_role'
$permService->cloneCapabilities('editor', 'custom_role');
```

#### Labels des capabilities

```php
// Récupérer tous les labels
$labels = $permService->getCapabilityLabels();

// Récupérer un label
$label = $permService->getCapabilityLabel('manage_newsletters');
// Retourne : "Gérer les newsletters"
```

### Hooks WordPress

Le plugin fournit plusieurs hooks pour étendre ses fonctionnalités.

#### Actions disponibles

```php
// Après la création d'un rôle
add_action('role_manager_role_created', function($slug, $name, $capabilities) {
    error_log("Rôle créé : $name ($slug)");
    // Votre code ici
}, 10, 3);

// Après la mise à jour d'un rôle
add_action('role_manager_role_updated', function($slug, $name, $capabilities) {
    error_log("Rôle mis à jour : $name");
    // Votre code ici
}, 10, 3);

// Après la suppression d'un rôle
add_action('role_manager_role_deleted', function($slug) {
    error_log("Rôle supprimé : $slug");
    // Votre code ici
}, 10, 1);

// Après l'ajout d'une capability
add_action('role_manager_capability_added', function($roleSlug, $capability) {
    error_log("Capability '$capability' ajoutée au rôle '$roleSlug'");
}, 10, 2);

// Après la suppression d'une capability
add_action('role_manager_capability_removed', function($roleSlug, $capability) {
    error_log("Capability '$capability' retirée du rôle '$roleSlug'");
}, 10, 2);

// Après la réassignation d'utilisateurs
add_action('role_manager_users_reassigned', function($fromRole, $toRole, $count) {
    error_log("$count utilisateurs déplacés de '$fromRole' vers '$toRole'");
}, 10, 3);

// Après la création d'une capability
add_action('role_manager_capability_created', function($capability, $label, $roles) {
    error_log("Nouvelle capability créée : $capability");
}, 10, 3);

// Après la suppression d'une capability
add_action('role_manager_capability_deleted', function($capability) {
    error_log("Capability supprimée : $capability");
}, 10, 1);

// Après le boot du plugin
add_action('role_manager_booted', function($plugin) {
    // Le plugin est entièrement chargé
}, 10, 1);
```

#### Exemple d'utilisation

```php
// Envoyer un email à l'admin quand un rôle est créé
add_action('role_manager_role_created', function($slug, $name, $capabilities) {
    $admin_email = get_option('admin_email');
    $subject = "Nouveau rôle créé : $name";
    $message = "Le rôle '$name' ($slug) a été créé avec " . count($capabilities) . " permissions.";

    wp_mail($admin_email, $subject, $message);
}, 10, 3);

// Logger toutes les modifications dans une table personnalisée
add_action('role_manager_role_updated', function($slug, $name, $capabilities) {
    global $wpdb;

    $wpdb->insert(
        $wpdb->prefix . 'role_audit_log',
        [
            'role_slug' => $slug,
            'action' => 'updated',
            'user_id' => get_current_user_id(),
            'date' => current_time('mysql')
        ]
    );
}, 10, 3);
```

---

## 📁 Structure des fichiers

```
role-manager/
│
├── role-manager.php              # Point d'entrée du plugin
├── bootstrap.php                 # Autoloader PSR-4 + Initialisation
├── README.md                     # Documentation
│
├── src/                          # Code source
│   ├── Core/
│   │   ├── Plugin.php            # Classe principale (Singleton)
│   │   └── Container.php         # Service Container (IoC)
│   │
│   └── Services/
│       ├── RoleService.php       # Logique métier des rôles
│       └── PermissionService.php # Logique métier des permissions
│
├── views/                        # Vues d'administration
│   ├── admin-roles.php           # Liste des rôles
│   ├── admin-role-create.php     # Créer un rôle
│   ├── admin-role-edit.php       # Éditer un rôle
│   └── admin-permissions.php     # Liste des permissions
│
└── assets/                       # Ressources front-end
    ├── css/
    │   └── admin.css             # Styles pour l'interface admin
    └── js/
        └── admin.js              # JavaScript pour l'interface admin
```

---

## 👨‍💻 Développement

### Ajouter un nouveau service

1. Créez une classe dans `src/Services/`

```php
<?php
namespace RoleManager\Services;

class MyCustomService
{
    public function myMethod(): void
    {
        // Votre code
    }
}
```

2. Enregistrez-le dans le conteneur (`src/Core/Plugin.php`) :

```php
private function registerServices(): void
{
    // Services existants...

    $this->container->singleton(MyCustomService::class, function () {
        return new MyCustomService();
    });
}
```

3. Utilisez-le :

```php
$service = Plugin::getInstance()->make(MyCustomService::class);
$service->myMethod();
```

### Ajouter une nouvelle vue

1. Créez un fichier dans `views/` : `views/admin-my-page.php`

2. Ajoutez un menu dans `src/Core/Plugin.php` :

```php
add_submenu_page(
    'role-manager',
    'Ma Page',
    'Ma Page',
    'manage_options',
    'my-custom-page',
    [$this, 'renderMyPage']
);
```

3. Ajoutez la méthode de rendu :

```php
public function renderMyPage(): void
{
    if (!current_user_can('manage_options')) {
        wp_die('Permission refusée');
    }

    require_once ROLE_MANAGER_PATH . '/views/admin-my-page.php';
}
```

### Debugging

Activez les logs WordPress dans `wp-config.php` :

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Les logs se trouvent dans : `wp-content/debug.log`

---

## 💡 Exemples de code

### Exemple 1 : Créer un système de rôles e-commerce

```php
// Créer un rôle "Vendeur"
$roleService = Plugin::getInstance()->make(RoleService::class);

$roleService->createRole('vendor', 'Vendeur', [
    'read' => true,
    'edit_posts' => true,
    'upload_files' => true,
    'manage_woocommerce' => true,
]);

// Créer un rôle "Gestionnaire de stock"
$roleService->createRole('stock_manager', 'Gestionnaire de Stock', [
    'read' => true,
    'manage_woocommerce' => true,
    'edit_shop_orders' => true,
]);
```

### Exemple 2 : Système d'audit des rôles

```php
// Logger chaque modification de rôle
add_action('role_manager_role_updated', function($slug, $name, $capabilities) {
    $log_entry = [
        'timestamp' => current_time('mysql'),
        'user_id' => get_current_user_id(),
        'user_login' => wp_get_current_user()->user_login,
        'action' => 'role_updated',
        'role_slug' => $slug,
        'role_name' => $name,
        'capabilities_count' => count($capabilities)
    ];

    // Enregistrer dans une option
    $audit_log = get_option('role_audit_log', []);
    $audit_log[] = $log_entry;

    // Garder seulement les 100 dernières entrées
    $audit_log = array_slice($audit_log, -100);

    update_option('role_audit_log', $audit_log);
}, 10, 3);
```

### Exemple 3 : Synchroniser les rôles entre sites (Multisite)

```php
// Copier un rôle vers tous les sites d'un réseau
function sync_role_to_network($role_slug) {
    $roleService = Plugin::getInstance()->make(RoleService::class);

    // Exporter le rôle du site principal
    switch_to_blog(1);
    $role_data = $roleService->exportRole($role_slug);
    restore_current_blog();

    if (!$role_data) {
        return false;
    }

    // Importer sur tous les sites
    $sites = get_sites();
    foreach ($sites as $site) {
        switch_to_blog($site->blog_id);
        $roleService->importRole($role_data);
        restore_current_blog();
    }

    return true;
}

// Utilisation
sync_role_to_network('custom_editor');
```

### Exemple 4 : Interface de gestion via API REST

```php
// Enregistrer des endpoints REST
add_action('rest_api_init', function() {
    register_rest_route('role-manager/v1', '/roles', [
        'methods' => 'GET',
        'callback' => function() {
            $roleService = Plugin::getInstance()->make(RoleService::class);
            return rest_ensure_response($roleService->getAllRoles());
        },
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    register_rest_route('role-manager/v1', '/roles/(?P<slug>[a-zA-Z0-9_-]+)', [
        'methods' => 'DELETE',
        'callback' => function($request) {
            $roleService = Plugin::getInstance()->make(RoleService::class);
            $slug = $request['slug'];

            try {
                $roleService->deleteRole($slug);
                return rest_ensure_response(['success' => true]);
            } catch (\Exception $e) {
                return new WP_Error('delete_failed', $e->getMessage(), ['status' => 400]);
            }
        },
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);
});
```

---

## ❓ FAQ

### Le plugin fonctionne-t-il avec d'autres plugins de rôles ?

Oui, Role Manager utilise l'API native de WordPress pour gérer les rôles. Il est compatible avec la plupart des plugins.

### Puis-je supprimer les rôles WordPress par défaut ?

Non, les rôles WordPress natifs (Administrator, Editor, Author, Contributor, Subscriber) sont protégés et ne peuvent pas être supprimés.

### Comment sauvegarder mes rôles personnalisés ?

Utilisez la fonction d'export :

```php
$roleService = Plugin::getInstance()->make(RoleService::class);
$data = $roleService->exportRole('custom_role');
file_put_contents('backup.json', json_encode($data));
```

### Les rôles créés survivent-ils à la désactivation du plugin ?

Oui ! Les rôles sont stockés dans la base de données WordPress et persistent même après désactivation.

### Comment déboguer un problème ?

1. Activez WP_DEBUG dans `wp-config.php`
2. Consultez `wp-content/debug.log`
3. Utilisez la console du navigateur (F12) pour les erreurs JavaScript

### Le plugin est-il compatible multisite ?

Oui, mais les rôles sont gérés par site. Pour synchroniser, utilisez l'exemple 3 ci-dessus.

---

## 📄 Licence

MIT License - Vous êtes libre d'utiliser, modifier et distribuer ce plugin.

---

## 🤝 Contribution

Les contributions sont les bienvenues ! Pour contribuer :

1. Forkez le projet
2. Créez une branche (`git checkout -b feature/AmazingFeature`)
3. Committez vos changements (`git commit -m 'Add AmazingFeature'`)
4. Poussez vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrez une Pull Request

---

## 📞 Support

Pour toute question ou problème :

- 📧 Email : support@example.com
- 🐛 Issues : [GitHub Issues](https://github.com/votre-repo/issues)
- 📖 Documentation : [Wiki](https://github.com/votre-repo/wiki)

---

## 🎉 Remerciements

- WordPress pour son excellente API de gestion des rôles
- Laravel et Symfony pour l'inspiration architecturale
- La communauté WordPress pour ses retours

---

**Développé avec ❤️ par Antoine**
