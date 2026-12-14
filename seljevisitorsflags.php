<?php
/**
 * Plugin Name: seljeVisitorsFlags
 * Plugin URI:  https://seljenes.no/seljetools/
 * Description: Display your guests country flags via shortcode, anywhere on your site.
 * Author: Selje
 * Author URI: https://seljenes.no/
 * Version: 1.1.3
 * Text Domain: seljevisitorsflags
 * Domain Path: /languages
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SELJEV_VERSION', '1.1.3');
define('SELJEV_PLUGIN_FILE', __FILE__);
define('SELJEV_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SELJEV_PLUGIN_URL', plugin_dir_url(__FILE__));

if (!defined('SELJEV_ADMIN_BRAND_COLOR')) {
    define('SELJEV_ADMIN_BRAND_COLOR', '#2e7d7a');
}

if (!defined('SELJEV_ADMIN_BRAND_LIGHT')) {
    define('SELJEV_ADMIN_BRAND_LIGHT', '#ebf5f4');
}

if (!defined('SELJEV_ADMIN_BG_COLOR')) {
    define('SELJEV_ADMIN_BG_COLOR', defined('SELJEV_ADMIN_BRAND_LIGHT') ? SELJEV_ADMIN_BRAND_LIGHT : '#f0f0f1');
}

if (!defined('SELJEV_ADMIN_SIDEBAR_PROMOS')) {
    define('SELJEV_ADMIN_SIDEBAR_PROMOS', []);
}

require_once SELJEV_PLUGIN_DIR . 'includes/countries.php';
require_once SELJEV_PLUGIN_DIR . 'includes/functions.php';
if (is_admin()) {
    require_once SELJEV_PLUGIN_DIR . 'includes/admin-settings.php';
}
require_once SELJEV_PLUGIN_DIR . 'includes/shortcodes.php';

register_activation_hook(__FILE__, 'seljev_on_activation');

function seljev_on_activation(): void
{
    set_transient('seljev_activation_redirect', true, 30);
    set_transient('seljev_show_welcome', true, WEEK_IN_SECONDS);
}

add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'seljev_plugin_action_links');

function seljev_plugin_action_links(array $links): array
{
    $settings_url = admin_url('options-general.php?page=seljev-settings');
    $settings_link = '<a href="' . esc_url($settings_url) . '">' . esc_html__('Settings', 'seljevisitorsflags') . '</a>';
    array_unshift($links, $settings_link);

    return $links;
}
