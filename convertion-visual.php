<?php
/**
 * Plugin Name: Convertion Visual
 * Description: Edição visual de páginas, posts e modelos com regras de exibição, portabilidade e SEO.
 * Version: 1.0.1
 * Requires PHP: 8.1
 * Requires at least: 6.5
 * Author: Convertion Lab
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: convertion-visual
 */
defined('ABSPATH') || exit;

/** Impede a ativação paralela com distribuição anterior, sem apagar dados. */
function convertion_visual_legacy_active(): bool {
    $legacy = 'convertion-editor-visual/convertion-editor-visual.php';
    return in_array($legacy, (array) get_option('active_plugins', []), true)
        || (is_multisite() && array_key_exists($legacy, (array) get_site_option('active_sitewide_plugins', [])));
}
function convertion_visual_activation_guard(): void {
    if (convertion_visual_legacy_active() || (defined('CVX_VERSION') && !defined('CONVERTION_VISUAL_WPORG'))) {
        wp_die(esc_html__('Desative a edição anterior do Convertion Visual antes de ativar esta edição. Os dados devem ser preservados.', 'convertion-visual'));
    }
}
register_activation_hook(__FILE__, 'convertion_visual_activation_guard');
if (convertion_visual_legacy_active() || defined('CVX_VERSION')) {
    add_action('admin_notices', static function (): void {
        if (current_user_can('activate_plugins')) {
            echo '<div class="notice notice-warning"><p>' . esc_html__('Convertion Visual: duas edições detectadas. Desative a edição anterior antes de usar a edição do diretório.', 'convertion-visual') . '</p></div>';
        }
    });
    return;
}
define('CONVERTION_VISUAL_WPORG', true);
require_once __DIR__ . '/bootstrap.php';
