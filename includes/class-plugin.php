<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Plugin
{
    public static function boot(): void
    {
        add_action('init', [Sections::class, 'register']);
        add_action('init', [Products::class, 'register_brands'], 30);
        add_action('admin_init', [Theme_Installer::class, 'maybe_sync']);
        add_action('agf_sync_theme', [Theme_Installer::class, 'maybe_sync']);
        add_action('upgrader_process_complete', [Theme_Installer::class, 'updated'], 20, 2);
        Admin::boot();
        Frontend::boot();
        Cart::boot();
        Products::boot();
        Commerce::boot();
        Updates::boot();
    }

    public static function activate(): void
    {
        Sections::register();
        Products::register_brands();
        if (false === get_option('agf_settings', false)) {
            add_option('agf_settings', Settings::defaults(), '', false);
        }
        Sections::seed();
        Commerce::provision();
        $first = !get_option('agf_provisioned', false);
        $result = Theme_Installer::sync($first);
        if (is_wp_error($result)) {
            update_option('agf_theme_error', $result->get_error_message(), false);
        } else {
            update_option('agf_provisioned', true, false);
        }
        flush_rewrite_rules(false);
    }

    public static function deactivate(): void
    {
        wp_clear_scheduled_hook('agf_sync_theme');
        // Conteúdo, configurações e tema permanecem disponíveis.
        flush_rewrite_rules(false);
    }
}
