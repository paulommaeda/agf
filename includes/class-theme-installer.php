<?php
namespace AGF;

defined('ABSPATH') || exit;

final class Theme_Installer
{
    public static function maybe_sync(): void
    {
        if (get_option('agf_theme_version') === AGF_VERSION && wp_get_theme('agf')->exists()) { return; }
        if (!wp_doing_cron() && (!current_user_can('install_themes') || !current_user_can('manage_options'))) { return; }
        $result = self::sync(!get_option('agf_provisioned', false));
        if (is_wp_error($result)) {
            update_option('agf_theme_error', $result->get_error_message(), false);
        } else {
            update_option('agf_provisioned', true, false);
        }
    }

    public static function updated($upgrader, array $extra): void
    {
        if (($extra['type'] ?? '') !== 'plugin' || ($extra['action'] ?? '') !== 'update') { return; }
        $plugins = (array) ($extra['plugins'] ?? [$extra['plugin'] ?? '']);
        if (in_array(plugin_basename(AGF_FILE), $plugins, true) && !wp_next_scheduled('agf_sync_theme')) {
            wp_schedule_single_event(time() + 15, 'agf_sync_theme');
        }
    }

    public static function sync(bool $activate = false)
    {
        $lock = (int) get_option('agf_theme_sync_lock', 0);
        if ($lock && time() - $lock < 300) { return new \WP_Error('agf_theme_locked', 'O tema AGF já está sendo preparado. Tente novamente em instantes.'); }
        if ($lock) { delete_option('agf_theme_sync_lock'); }
        if (!add_option('agf_theme_sync_lock', time(), '', false)) { return new \WP_Error('agf_theme_locked', 'Há outra instalação do tema em andamento.'); }
        $temporary = false;
        try {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
            $theme = wp_get_theme('agf');
            if ($theme->exists()) {
                $style = trailingslashit($theme->get_stylesheet_directory()) . 'style.css';
                $headers = get_file_data($style, ['Managed' => 'AGF Managed']);
                if (($headers['Managed'] ?? '') !== 'yes') {
                    return new \WP_Error('agf_theme_unmanaged', 'Já existe um tema com a pasta agf que não foi instalado por este plugin. Renomeie essa pasta antes de instalar o tema AGF.');
                }
                if (version_compare((string) $theme->get('Version'), AGF_VERSION, '>=')) {
                    update_option('agf_theme_version', (string) $theme->get('Version'), false);
                    delete_option('agf_theme_error');
                    if ($activate && get_stylesheet() !== 'agf') { switch_theme('agf'); }
                    return true;
                }
            }
            if (get_filesystem_method() !== 'direct') {
                return new \WP_Error('agf_theme_filesystem', 'O WordPress precisa de permissão de escrita na pasta de temas para instalar o AGF automaticamente. Ajuste as permissões da hospedagem e use “Instalar ou sincronizar tema” no painel AGF.');
            }
            $package = AGF_PATH . 'packages/agf-theme.zip';
            if (!is_readable($package)) {
                // Também permite instalar o ZIP de código-fonte baixado do GitHub.
                require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
                $temporary = wp_tempnam('agf-theme.zip');
                if (!$temporary) { return new \WP_Error('agf_theme_temp', 'Não foi possível criar o pacote temporário do tema.'); }
                $zip = new \PclZip($temporary);
                $created = $zip->create(AGF_PATH . 'theme/agf', PCLZIP_OPT_REMOVE_PATH, AGF_PATH . 'theme');
                if (!$created) { return new \WP_Error('agf_theme_package', 'Não foi possível preparar o tema AGF a partir dos arquivos do plugin.'); }
                $package = $temporary;
            }
            $skin = new \Automatic_Upgrader_Skin();
            $upgrader = new \Theme_Upgrader($skin);
            $result = $upgrader->install($package, ['overwrite_package' => $theme->exists()]);
            if (is_wp_error($result)) { return $result; }
            if (!$result) {
                $errors = $skin->get_errors();
                return is_wp_error($errors) && $errors->has_errors() ? $errors : new \WP_Error('agf_theme_install', 'Não foi possível instalar o tema AGF. Verifique espaço em disco e permissões de escrita.');
            }
            wp_clean_themes_cache(true);
            $installed = wp_get_theme('agf');
            if (!$installed->exists() || $installed->errors()) { return new \WP_Error('agf_theme_invalid', 'O pacote do tema AGF não pôde ser validado após a instalação.'); }
            update_option('agf_theme_version', (string) $installed->get('Version'), false);
            delete_option('agf_theme_error');
            if ($activate && get_stylesheet() !== 'agf') { switch_theme('agf'); }
            return true;
        } finally {
            if ($temporary && is_file($temporary)) { wp_delete_file($temporary); }
            delete_option('agf_theme_sync_lock');
        }
    }
}
