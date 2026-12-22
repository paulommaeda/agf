<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Updates
{
    private static $checker;

    public static function boot(): void
    {
        $library = AGF_PATH . 'vendor/plugin-update-checker/plugin-update-checker.php';
        if (is_readable($library)) {
            require_once $library;
            self::$checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker('https://github.com/paulommaeda/agf/', AGF_FILE, 'agf');
            self::$checker->setBranch('main');
            self::$checker->getVcsApi()->enableReleaseAssets('/^agf\.zip$/');
        }
        add_filter('auto_update_plugin', [self::class, 'automatic'], 10, 2);
    }

    public static function automatic($update, $item)
    {
        if (isset($item->plugin) && $item->plugin === plugin_basename(AGF_FILE)) {
            return (bool) Settings::get('automatic_updates', 1);
        }
        return $update;
    }
}
