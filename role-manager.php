<?php
/**
 * Plugin Name: Role Manager
 * Description: Gestion avancée des rôles et permissions WordPress avec architecture orientée objet
 * Version: 1.0.0
 * Author: Antoine
 * Requires PHP: 8.1
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ROLE_MANAGER_PATH', __DIR__);
define('ROLE_MANAGER_URL', plugin_dir_url(__FILE__));
define('ROLE_MANAGER_VERSION', '1.0.0');

// Charger le bootstrap
require_once __DIR__ . '/bootstrap.php';
