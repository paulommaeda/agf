<?php
/**
 * Plugin Name: AGF
 * Plugin URI: https://github.com/paulommaeda/agf
 * Description: Configurações, seções e vitrines da AGF Garage, integração com WooCommerce e instalação automática do tema AGF.
 * Version: 1.1.0
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Author: Paulo Maeda
 * Author URI: https://github.com/paulommaeda
 * License: GPL-2.0-or-later
 * Text Domain: agf
 * Update URI: https://github.com/paulommaeda/agf
 */

defined('ABSPATH') || exit;

define('AGF_VERSION', '1.1.0');
define('AGF_FILE', __FILE__);
define('AGF_PATH', plugin_dir_path(__FILE__));
define('AGF_URL', plugin_dir_url(__FILE__));

spl_autoload_register(static function ($class) {
    if (strpos($class, 'AGF\\') !== 0) {
        return;
    }
    $name = substr($class, 4);
    if (strpos($name, '\\') !== false) {
        return;
    }
    $file = AGF_PATH . 'includes/class-' . strtolower(str_replace('_', '-', $name)) . '.php';
    if (is_readable($file)) {
        require_once $file;
    }
});

register_activation_hook(__FILE__, ['AGF\\Plugin', 'activate']);
register_deactivation_hook(__FILE__, ['AGF\\Plugin', 'deactivate']);
add_action('plugins_loaded', ['AGF\\Plugin', 'boot']);
