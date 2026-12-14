<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', 'seljev_admin_menu');
add_action('admin_init', 'seljev_maybe_redirect_on_activation');
add_action('admin_post_seljev_save_settings', 'seljev_handle_save_settings');
add_action('admin_enqueue_scripts', 'seljev_admin_enqueue_assets');

// ── Menu ──────────────────────────────────────────────────────────────────────

function seljev_admin_menu(): void
{
    add_options_page(
        __('seljeVisitorsFlags', 'seljevisitorsflags'),
        __('seljeVisitorsFlags', 'seljevisitorsflags'),
        'manage_options',
        'seljev-settings',
        'seljev_render_settings_page'
    );
}

// ── First-run redirect ────────────────────────────────────────────────────────

function seljev_maybe_redirect_on_activation(): void
{
    if (!get_transient('seljev_activation_redirect')) {
        return;
    }
    delete_transient('seljev_activation_redirect');
    // Skip redirect during bulk plugin activation
    if (!empty($_GET['activate-multi'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }
    wp_safe_redirect(admin_url('options-general.php?page=seljev-settings'));
    exit;
}

// ── Enqueue assets ────────────────────────────────────────────────────────────

function seljev_admin_enqueue_assets(string $hook_suffix): void
{
    if ($hook_suffix !== 'settings_page_seljev-settings') {
        return;
    }

    wp_enqueue_style('seljev-admin', SELJEV_PLUGIN_URL . 'assets/css/seljev-admin.css', [], SELJEV_VERSION);
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('seljev-admin', SELJEV_PLUGIN_URL . 'assets/js/seljev-admin.js', ['jquery', 'jquery-ui-sortable', 'wp-color-picker'], SELJEV_VERSION, true);

    // Tab is read-only UI state — no nonce needed
    $tab = '';
    if (!empty($_GET['tab'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $tab = sanitize_key(wp_unslash($_GET['tab'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    }
    if ($tab === 'preview') {
        if (function_exists('seljev_register_frontend_assets')) {
            seljev_register_frontend_assets();
        }
        wp_enqueue_style('seljev-frontend');
        wp_enqueue_script('seljev-frontend');
    }

    $bg    = '#f0f0f1';
    $brand = '#2e7d7a';
    if (defined('SELJEV_ADMIN_BG_COLOR')) {
        $maybe = sanitize_hex_color(SELJEV_ADMIN_BG_COLOR);
        if (is_string($maybe) && $maybe !== '') {
            $bg = $maybe;
        }
    }
    if (defined('SELJEV_ADMIN_BRAND_COLOR')) {
        $maybe = sanitize_hex_color(SELJEV_ADMIN_BRAND_COLOR);
        if (is_string($maybe) && $maybe !== '') {
            $brand = $maybe;
        }
    }
    // Only dynamic CSS variables are inlined; static rules live in seljev-admin.css
    wp_add_inline_style('seljev-admin', '.svf-settings-page{--svf-admin-bg:' . $bg . ';--selje-brand:' . $brand . ';}');

    wp_localize_script('seljev-admin', 'seljevAdmin', [
        'countries' => seljev_get_countries(),
        'i18n' => [
            'remove'            => __('Remove', 'seljevisitorsflags'),
            'copy'              => __('Copy', 'seljevisitorsflags'),
            'copied'            => __('Copied', 'seljevisitorsflags'),
            'clear_all_confirm' => __('Clear all selected countries?', 'seljevisitorsflags'),
            'cleared'           => __('Selection cleared.', 'seljevisitorsflags'),
            'undo'              => __('Undo', 'seljevisitorsflags'),
        ],
    ]);
}

// ── Settings page ─────────────────────────────────────────────────────────────

function seljev_render_settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    // Tab is read-only UI state — sanitize without nonce
    $tab = 'countries';
    if (!empty($_GET['tab'])) {
        $candidate = sanitize_key(wp_unslash($_GET['tab']));
        if (in_array($candidate, ['countries', 'display', 'shortcode', 'preview'], true)) {
            $tab = $candidate;
        }
    }

    $countries = seljev_get_countries();
    $selected  = seljev_get_selected_countries();
    $settings  = seljev_get_display_settings();

    $shortcode_default  = '[seljev_flags]';
    $shortcode_selected = '';
    if (!empty($selected)) {
        $shortcode_selected = '[seljev_flags countries="' . implode(',', $selected) . '"]';
    }

    $selected_names = [];
    foreach ($selected as $code) {
        if (isset($countries[$code])) {
            $selected_names[$code] = $countries[$code];
        }
    }

    $action_url = admin_url('admin-post.php');

    echo '<div class="wrap">';
    echo '<div class="svf-settings-page">';

    // ── Header ────────────────────────────────────────────────────────────────
    echo '<div class="svf-settings-header">';
    echo '<div class="svf-settings-header__title">';
    echo '<h1>' . esc_html__('seljeVisitorsFlags', 'seljevisitorsflags') . '</h1>';
    echo '<div class="svf-settings-header__subtitle">' . esc_html__('Configure country flags, defaults, and shortcode usage.', 'seljevisitorsflags') . '</div>';
    echo '</div>';
    echo '<div class="svf-settings-header__meta">';
    echo '<span class="svf-version">' . esc_html(SELJEV_VERSION) . '</span>';
    echo '<a class="button button-secondary svf-donate-button" href="' . esc_url('https://buymeacoffee.com/seljesoft') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Donate', 'seljevisitorsflags') . '</a>';
    echo '</div>';
    echo '</div>';

    // ── Welcome notice (shown once on first activation) ───────────────────────
    if (get_transient('seljev_show_welcome')) {
        delete_transient('seljev_show_welcome');
        echo '<div class="notice notice-info is-dismissible seljev-welcome-notice">';
        echo '<p><strong>' . esc_html__('Welcome to seljeVisitorsFlags!', 'seljevisitorsflags') . '</strong> ';
        echo esc_html__('Here\'s how to get started:', 'seljevisitorsflags') . '</p>';
        echo '<ol>';
        echo '<li>' . esc_html__('Pick countries on the Countries tab and click Save Flags.', 'seljevisitorsflags') . '</li>';
        echo '<li>' . esc_html__('Optionally adjust size, layout, and animations on the Display Defaults tab.', 'seljevisitorsflags') . '</li>';
        echo '<li>' . wp_kses(
            /* translators: %s: shortcode wrapped in <code> */
            sprintf(__('Paste %s into any page, post, or widget — done!', 'seljevisitorsflags'), '<code>[seljev_flags]</code>'),
            ['code' => []]
        ) . '</li>';
        echo '</ol>';
        echo '</div>';
    }

    // ── Settings-saved notice ─────────────────────────────────────────────────
    $notice_valid = !empty($_GET['settings-updated'])
        && !empty($_GET['_wpnonce'])
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'seljev_settings_saved');

    if ($notice_valid) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Settings saved.', 'seljevisitorsflags') . '</p></div>';

        // Next-step contextual hint
        $hint = !empty($_GET['seljev_hint']) ? sanitize_key(wp_unslash($_GET['seljev_hint'])) : '';
        if ($hint === 'countries_saved') {
            echo '<div class="notice notice-info is-dismissible"><p>';
            echo wp_kses(
                sprintf(
                    /* translators: %s: shortcode wrapped in <code> tags */
                    __('Countries saved. You can paste %s into any page or widget right now. To adjust size, layout, or animations, visit the <strong>Display Defaults</strong> tab.', 'seljevisitorsflags'),
                    '<code>[seljev_flags]</code>'
                ),
                ['code' => [], 'strong' => []]
            );
            echo '</p></div>';
        } elseif ($hint === 'countries_empty') {
            echo '<div class="notice notice-warning is-dismissible"><p>';
            echo esc_html__('No countries selected — the shortcode will output nothing until you select at least one country and save.', 'seljevisitorsflags');
            echo '</p></div>';
        } elseif ($hint === 'display_saved') {
            echo '<div class="notice notice-info is-dismissible"><p>';
            echo esc_html__('Display settings saved. Use the Preview tab to see how your flags will look before placing them on a page.', 'seljevisitorsflags');
            echo '</p></div>';
        } elseif ($hint === 'reset_done') {
            echo '<div class="notice notice-info is-dismissible"><p>';
            echo esc_html__('Display settings have been reset to defaults.', 'seljevisitorsflags');
            echo '</p></div>';
        }
    }

    echo '<div class="svf-settings-layout">';
    echo '<div class="svf-settings-main">';

    // ── Tab navigation ────────────────────────────────────────────────────────
    echo '<h2 class="nav-tab-wrapper">';
    echo '<a class="nav-tab' . ($tab === 'countries' ? ' nav-tab-active' : '') . '" href="' . esc_url(admin_url('options-general.php?page=seljev-settings&tab=countries')) . '">' . esc_html__('Countries', 'seljevisitorsflags') . '</a>';
    echo '<a class="nav-tab' . ($tab === 'display'   ? ' nav-tab-active' : '') . '" href="' . esc_url(admin_url('options-general.php?page=seljev-settings&tab=display'))   . '">' . esc_html__('Display Defaults', 'seljevisitorsflags') . '</a>';
    echo '<a class="nav-tab' . ($tab === 'shortcode' ? ' nav-tab-active' : '') . '" href="' . esc_url(admin_url('options-general.php?page=seljev-settings&tab=shortcode')) . '">' . esc_html__('Shortcode Builder', 'seljevisitorsflags') . '</a>';
    echo '<a class="nav-tab' . ($tab === 'preview'   ? ' nav-tab-active' : '') . '" href="' . esc_url(admin_url('options-general.php?page=seljev-settings&tab=preview'))   . '">' . esc_html__('Preview', 'seljevisitorsflags') . '</a>';
    echo '</h2>';

    echo '<form method="post" action="' . esc_url($action_url) . '" class="svf-settings-form">';
    echo '<input type="hidden" name="action" value="seljev_save_settings" />';
    wp_nonce_field('seljev_save_settings', 'seljev_nonce');
    echo '<input type="hidden" name="seljev_tab" value="' . esc_attr($tab) . '" />';

    echo '<div class="svf-settings-card">';

    // ── Countries tab ─────────────────────────────────────────────────────────
    if ($tab === 'countries') {
        echo '<h2>' . esc_html__('Countries', 'seljevisitorsflags') . '</h2>';
        echo '<p class="description" style="margin-bottom:16px;">' . esc_html__('Select which countries you want to display. Search, reorder by dragging, and use bulk actions. After saving, use the Shortcode Builder to customize display, or use [seljev_flags] for all selected countries.', 'seljevisitorsflags') . '</p>';

        echo '<div class="svf-admin-grid">';

        echo '<div class="svf-admin-panel">';
        echo '<h3>' . esc_html__('All countries', 'seljevisitorsflags') . '</h3>';
        echo '<input type="text" class="svf-country-search" placeholder="' . esc_attr__('Search...', 'seljevisitorsflags') . '" />';
        echo '<div class="svf-country-actions">';
        echo '<button type="button" class="button svf-bulk-select-all" title="' . esc_attr__('Select all 250+ countries', 'seljevisitorsflags') . '">' . esc_html__('Select all', 'seljevisitorsflags') . '</button>';
        echo '<button type="button" class="button svf-bulk-select-eu" title="' . esc_attr__('Select all 27 EU member states', 'seljevisitorsflags') . '">' . esc_html__('Select EU', 'seljevisitorsflags') . '</button>';
        echo '<button type="button" class="button svf-bulk-select-eea" title="' . esc_attr__('Select all 30 EEA countries (EU + Norway, Iceland, Liechtenstein)', 'seljevisitorsflags') . '">' . esc_html__('Select EEA', 'seljevisitorsflags') . '</button>';
        echo '</div>';
        echo '<div class="svf-country-list" role="list">';
        foreach ($countries as $code => $name) {
            echo '<button type="button" class="svf-country-add" data-code="' . esc_attr($code) . '" data-name="' . esc_attr($name) . '">' . esc_html($name) . ' (' . esc_html($code) . ')</button>';
        }
        echo '</div>';
        echo '</div>';

        echo '<div class="svf-admin-panel">';
        echo '<h3>' . esc_html__('Selected countries', 'seljevisitorsflags') . ' <span class="svf-selected-count" id="svf-selected-count" aria-live="polite"></span></h3>';
        echo '<p class="description">' . esc_html__('Drag to reorder.', 'seljevisitorsflags') . '</p>';
        echo '<div class="svf-selected-actions">';
        echo '<button type="button" class="button svf-bulk-clear-all">' . esc_html__('Clear all', 'seljevisitorsflags') . '</button>';
        echo '<div class="svf-clear-undo" style="display:none"></div>';
        echo '</div>';

        echo '<ul class="svf-selected" id="svf-selected">';
        $seljev_item_allowed_html = [
            'li'     => ['class' => true, 'data-code' => true, 'data-name' => true],
            'span'   => ['class' => true, 'aria-hidden' => true],
            'input'  => ['type' => true, 'name' => true, 'value' => true],
            'button' => ['type' => true, 'class' => true],
        ];
        foreach ($selected_names as $code => $name) {
            echo wp_kses(seljev_render_selected_country_item($code, $name), $seljev_item_allowed_html);
        }
        echo '</ul>';
        echo '</div>';

        echo '</div>'; // .svf-admin-grid

        // ── Shortcode quick-use callout ────────────────────────────────────────
        echo '<div class="seljev-shortcode-callout">';
        echo '<p class="seljev-shortcode-callout__label">' . esc_html__('When done saving, paste this shortcode into any page, post, or widget:', 'seljevisitorsflags') . '</p>';
        echo '<div class="svf-shortcode-field">';
        echo '<input id="seljev_countries_quick_shortcode" type="text" class="regular-text" readonly value="' . esc_attr($shortcode_default) . '" />';
        echo '<button type="button" class="button svf-copy-shortcode" data-target="#seljev_countries_quick_shortcode">' . esc_html__('Copy', 'seljevisitorsflags') . '</button>';
        echo '</div>';
        echo '<p class="description">' . esc_html__('Use the Shortcode Builder tab to generate variants with custom countries, sizes, and display modes.', 'seljevisitorsflags') . '</p>';
        echo '</div>';
    }

    // ── Shortcode Builder tab ─────────────────────────────────────────────────
    if ($tab === 'shortcode') {
        echo '<h2>' . esc_html__('Shortcode Builder', 'seljevisitorsflags') . '</h2>';
        echo '<p class="description" style="margin-bottom:16px;">' . esc_html__('Use shortcodes to display your flags anywhere. [seljev_flags] uses saved settings. Use the builder below to generate custom shortcodes with different countries, sizes, animations, and display modes.', 'seljevisitorsflags') . '</p>';

        // Empty-state warning when no countries are saved
        if (empty($selected)) {
            echo '<div class="notice notice-warning inline" style="margin:0 0 16px 0;"><p>';
            echo wp_kses(
                sprintf(
                    /* translators: %s: URL of the Countries tab */
                    __('<strong>No countries saved yet</strong> — the shortcode will output nothing until you go to the <a href="%s">Countries tab</a>, select at least one country, and save.', 'seljevisitorsflags'),
                    esc_url(admin_url('options-general.php?page=seljev-settings&tab=countries'))
                ),
                ['strong' => [], 'a' => ['href' => true]]
            );
            echo '</p></div>';
        }

        echo '<table class="form-table" role="presentation">';

        echo '<tr>';
        echo '<th scope="row">' . esc_html__('Use saved selection', 'seljevisitorsflags') . '</th>';
        echo '<td><div class="svf-shortcode-field"><input id="seljev_shortcode_default" type="text" class="regular-text" readonly value="' . esc_attr($shortcode_default) . '" /><button type="button" class="button svf-copy-shortcode" data-target="#seljev_shortcode_default">' . esc_html__('Copy', 'seljevisitorsflags') . '</button></div></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row">' . esc_html__('Use current selection explicitly', 'seljevisitorsflags') . '</th>';
        if ($shortcode_selected !== '') {
            echo '<td><div class="svf-shortcode-field"><input id="seljev_shortcode_selected" type="text" class="large-text" readonly value="' . esc_attr($shortcode_selected) . '" /><button type="button" class="button svf-copy-shortcode" data-target="#seljev_shortcode_selected">' . esc_html__('Copy', 'seljevisitorsflags') . '</button></div></td>';
        } else {
            echo '<td>' . esc_html__('Select and save countries to generate this shortcode.', 'seljevisitorsflags') . '</td>';
        }
        echo '</tr>';

        echo '</table>';

        echo '<hr />';
        echo '<h3>' . esc_html__('Custom Shortcode Builder', 'seljevisitorsflags') . '</h3>';
        echo '<p class="description">' . esc_html__('Build a custom shortcode below. Leave settings as Default to use your Display Defaults. Change Display mode to see related options appear.', 'seljevisitorsflags') . '</p>';

        echo '<div class="svf-shortcode-builder" data-current-mode="' . esc_attr((string) $settings['display_mode']) . '">';
        echo '<table class="form-table" role="presentation">';

        echo '<tr>';
        echo '<th scope="row">' . esc_html__('Countries', 'seljevisitorsflags') . seljev_info_tip(__('Choose whether to use the saved country selection from the Countries tab, or specify a custom comma-separated list of ISO 2-letter codes.', 'seljevisitorsflags')) . '</th>';
        echo '<td>';
        echo '<fieldset>';
        echo '<label><input type="radio" name="seljev_builder_countries_mode" value="saved" checked /> ' . esc_html__('Use saved selection', 'seljevisitorsflags') . '</label><br />';
        echo '<label><input type="radio" name="seljev_builder_countries_mode" value="custom" /> ' . esc_html__('Specify countries (CSV codes)', 'seljevisitorsflags') . '</label>';
        echo '<p><input id="seljev_builder_countries" type="text" class="large-text" value="" placeholder="' . esc_attr__('Example: NO,SE,DK', 'seljevisitorsflags') . '" /></p>';
        echo '<p class="description">' . esc_html__('Only used when you choose "Specify countries".', 'seljevisitorsflags') . '</p>';
        echo '</fieldset>';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="seljev_builder_mode">' . esc_html__('Display mode', 'seljevisitorsflags') . seljev_info_tip(__('Override the default display mode for this specific shortcode. Leave as Default to use the saved setting.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select id="seljev_builder_mode">';
        echo '<option value="">' . esc_html__('Default (use saved setting)', 'seljevisitorsflags') . '</option>';
        echo '<option value="static">' . esc_html__('Show all flags', 'seljevisitorsflags') . '</option>';
        echo '<option value="ticker">' . esc_html__('Continuous scroller', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '<p class="description">' . esc_html__('Choose how the flags are displayed for this shortcode.', 'seljevisitorsflags') . '</p>';
        echo '</td>';
        echo '</tr>';

        echo '<tr class="svf-builder-ticker-option">';
        echo '<th scope="row"><label for="seljev_builder_ticker_direction">' . esc_html__('Scroller direction', 'seljevisitorsflags') . seljev_info_tip(__('Override the scroll direction for this shortcode. Only visible when Display mode is set to Continuous scroller.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select id="seljev_builder_ticker_direction">';
        echo '<option value="">' . esc_html__('Default (use saved setting)', 'seljevisitorsflags') . '</option>';
        echo '<option value="left">' . esc_html__('Right to left', 'seljevisitorsflags') . '</option>';
        echo '<option value="right">' . esc_html__('Left to right', 'seljevisitorsflags') . '</option>';
        echo '<option value="down">' . esc_html__('Top to bottom', 'seljevisitorsflags') . '</option>';
        echo '<option value="up">' . esc_html__('Bottom to top', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr class="svf-builder-ticker-option">';
        echo '<th scope="row"><label for="seljev_builder_ticker_duration">' . esc_html__('Scroller speed (seconds per loop)', 'seljevisitorsflags') . seljev_info_tip(__('Override the scroller speed for this shortcode. Lower = faster. Range: 5–120 s. Leave blank to use the saved default.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input id="seljev_builder_ticker_duration" type="number" min="5" max="120" value="" placeholder="' . esc_attr__('Default', 'seljevisitorsflags') . '" /><p class="description">' . esc_html__('Range: 5–120 seconds. Lower = faster.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-builder-ticker-option">';
        echo '<th scope="row"><label for="seljev_builder_ticker_edge_fade">' . esc_html__('Edge fade', 'seljevisitorsflags') . seljev_info_tip(__('Override the edge fade setting for this shortcode. Fades flags near the scroller edges for a polished look.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select id="seljev_builder_ticker_edge_fade">';
        echo '<option value="">' . esc_html__('Default (use saved setting)', 'seljevisitorsflags') . '</option>';
        echo '<option value="1">' . esc_html__('On', 'seljevisitorsflags') . '</option>';
        echo '<option value="0">' . esc_html__('Off', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '<p class="description">' . esc_html__('Fade flags near the edges of the scroller', 'seljevisitorsflags') . '</p>';
        echo '</td>';
        echo '</tr>';

        echo '<tr class="svf-builder-ticker-option">';
        echo '<th scope="row"><label for="seljev_builder_ticker_bounce">' . esc_html__('Bouncing flags', 'seljevisitorsflags') . seljev_info_tip(__('Override the bounce animation setting for this shortcode. Adds a gentle up-and-down bounce to each flag while scrolling.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select id="seljev_builder_ticker_bounce">';
        echo '<option value="">' . esc_html__('Default (use saved setting)', 'seljevisitorsflags') . '</option>';
        echo '<option value="1">' . esc_html__('On', 'seljevisitorsflags') . '</option>';
        echo '<option value="0">' . esc_html__('Off', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '<p class="description">' . esc_html__('Apply a smooth bouncing animation to flags while scrolling', 'seljevisitorsflags') . '</p>';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="seljev_builder_size">' . esc_html__('Flag size (px)', 'seljevisitorsflags') . seljev_info_tip(__('Override the flag size for this shortcode. Range: 8–256 px. Leave blank to use the saved default.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input id="seljev_builder_size" type="number" min="8" max="256" value="" placeholder="' . esc_attr__('Default', 'seljevisitorsflags') . '" /><p class="description">' . esc_html__('Range: 8–256', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="seljev_builder_gap">' . esc_html__('Gap (px)', 'seljevisitorsflags') . seljev_info_tip(__('Override the space between flags for this shortcode. Range: 0–64 px. Leave blank to use the saved default.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input id="seljev_builder_gap" type="number" min="0" max="64" value="" placeholder="' . esc_attr__('Default', 'seljevisitorsflags') . '" /><p class="description">' . esc_html__('Range: 0–64', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-builder-static-option">';
        echo '<th scope="row"><label for="seljev_builder_layout">' . esc_html__('Layout', 'seljevisitorsflags') . seljev_info_tip(__('Override the layout for this shortcode. Row wraps flags; Grid uses fixed columns. Only shown for static display mode.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select id="seljev_builder_layout">';
        echo '<option value="">' . esc_html__('Default (use saved setting)', 'seljevisitorsflags') . '</option>';
        echo '<option value="row">' . esc_html__('Row', 'seljevisitorsflags') . '</option>';
        echo '<option value="grid">' . esc_html__('Grid', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr class="svf-builder-static-option">';
        echo '<th scope="row"><label for="seljev_builder_columns">' . esc_html__('Grid columns', 'seljevisitorsflags') . seljev_info_tip(__('Override the number of grid columns for this shortcode. Range: 1–20. Only applies to Grid layout.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input id="seljev_builder_columns" type="number" min="1" max="20" value="" placeholder="' . esc_attr__('Default', 'seljevisitorsflags') . '" /><p class="description">' . esc_html__('Range: 1–20', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-builder-static-option">';
        echo '<th scope="row"><label for="seljev_builder_align">' . esc_html__('Alignment', 'seljevisitorsflags') . seljev_info_tip(__('Override the horizontal alignment of flags for this shortcode: left, centered, or right.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select id="seljev_builder_align">';
        echo '<option value="">' . esc_html__('Default (use saved setting)', 'seljevisitorsflags') . '</option>';
        echo '<option value="left">' . esc_html__('Left', 'seljevisitorsflags') . '</option>';
        echo '<option value="center">' . esc_html__('Center', 'seljevisitorsflags') . '</option>';
        echo '<option value="right">' . esc_html__('Right', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="seljev_builder_names">' . esc_html__('Names', 'seljevisitorsflags') . seljev_info_tip(__('Override how country names are displayed for this shortcode: hidden, as hover tooltips, or as captions below each flag.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select id="seljev_builder_names">';
        echo '<option value="">' . esc_html__('Default (use saved setting)', 'seljevisitorsflags') . '</option>';
        echo '<option value="none">' . esc_html__('None', 'seljevisitorsflags') . '</option>';
        echo '<option value="tooltip">' . esc_html__('Tooltip on hover', 'seljevisitorsflags') . '</option>';
        echo '<option value="caption">' . esc_html__('Caption below flag', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr class="svf-builder-entrance-option">';
        echo '<th scope="row"><label for="seljev_builder_animation">' . esc_html__('Entrance animation', 'seljevisitorsflags') . seljev_info_tip(__('Override the entrance animation style for this shortcode. Only applies in static display mode.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select id="seljev_builder_animation">';
        echo '<option value="">' . esc_html__('Default (use saved setting)', 'seljevisitorsflags') . '</option>';
        foreach (seljev_get_animation_options() as $key => $label) {
            echo '<option value="' . esc_attr($key) . '">' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr class="svf-builder-entrance-option">';
        echo '<th scope="row"><label for="seljev_builder_duration">' . esc_html__('Entrance duration (ms)', 'seljevisitorsflags') . seljev_info_tip(__('Override the entrance animation duration for this shortcode. Range: 0–5000 ms. Leave blank to use the saved default.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input id="seljev_builder_duration" type="number" min="0" max="5000" value="" placeholder="' . esc_attr__('Default', 'seljevisitorsflags') . '" /><p class="description">' . esc_html__('How long each flag\'s animation takes. Range: 0–5000 ms.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-builder-entrance-option">';
        echo '<th scope="row"><label for="seljev_builder_stagger">' . esc_html__('Entrance stagger (ms)', 'seljevisitorsflags') . seljev_info_tip(__('Override the stagger delay for this shortcode. Extra delay between each flag\'s animation creating a wave effect. Range: 0–2000 ms.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input id="seljev_builder_stagger" type="number" min="0" max="2000" value="" placeholder="' . esc_attr__('Default', 'seljevisitorsflags') . '" /><p class="description">' . esc_html__('Delay added between each successive flag (0 = all animate at once). Range: 0–2000 ms.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-builder-entrance-option">';
        echo '<th scope="row"><label for="seljev_builder_trigger">' . esc_html__('Entrance trigger', 'seljevisitorsflags') . seljev_info_tip(__('Override when the entrance animation fires for this shortcode. On scroll = animate when visible. On page load = animate immediately.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select id="seljev_builder_trigger">';
        echo '<option value="">' . esc_html__('Default (use saved setting)', 'seljevisitorsflags') . '</option>';
        echo '<option value="on_scroll">' . esc_html__('On scroll into view (recommended)', 'seljevisitorsflags') . '</option>';
        echo '<option value="on_load">' . esc_html__('On page load (animates immediately)', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row">' . esc_html__('Generated shortcode', 'seljevisitorsflags') . '</th>';
        echo '<td><div class="svf-shortcode-field"><input id="seljev_shortcode_builder_out" type="text" class="large-text" readonly value="" /><button type="button" class="button svf-copy-shortcode" data-target="#seljev_shortcode_builder_out">' . esc_html__('Copy', 'seljevisitorsflags') . '</button></div></td>';
        echo '</tr>';

        echo '</table>';
        echo '</div>'; // .svf-shortcode-builder
    }

    // ── Display Defaults tab ──────────────────────────────────────────────────
    if ($tab === 'display') {
        echo '<h2>' . esc_html__('Display Defaults', 'seljevisitorsflags') . '</h2>';
        echo '<p class="description" style="margin-bottom:16px;">' . esc_html__('These are the default values used by [seljev_flags]. You can override any of these per-shortcode using the Shortcode Builder.', 'seljevisitorsflags') . '</p>';

        echo '<table class="form-table" role="presentation">';

        echo '<tr>';
        echo '<th scope="row"><label for="seljev_size_px">' . esc_html__('Flag size (px)', 'seljevisitorsflags') . seljev_info_tip(__('Width of each flag image in pixels. Applies to all display modes. Range: 8–256 px. Default: 48.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input name="seljev_settings[size_px]" id="seljev_size_px" type="number" min="8" max="256" value="' . esc_attr((string) $settings['size_px']) . '" /><p class="description">' . esc_html__('Width of each flag image. Range: 8–256 px.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="seljev_flag_source">' . esc_html__('Flag source', 'seljevisitorsflags') . seljev_info_tip(__('Where flag images are loaded from. FlagCDN SVG/PNG loads from flagcdn.com. Circle Flags are round-style SVGs. User flags folder uses your own uploaded images.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select name="seljev_settings[flag_source]" id="seljev_flag_source">';
        echo '<option value="flagcdn_svg"'      . selected($settings['flag_source'], 'flagcdn_svg', false)      . '>' . esc_html__('FlagCDN (SVG) — rectangular, loaded from flagcdn.com', 'seljevisitorsflags') . '</option>';
        echo '<option value="flagcdn_png_4x3"'  . selected($settings['flag_source'], 'flagcdn_png_4x3', false)  . '>' . esc_html__('FlagCDN (PNG 4:3) — rectangular PNG, best for older browsers', 'seljevisitorsflags') . '</option>';
        echo '<option value="circle_flags_svg"' . selected($settings['flag_source'], 'circle_flags_svg', false) . '>' . esc_html__('Circle Flags (SVG) — circular/round style, loaded from GitHub CDN', 'seljevisitorsflags') . '</option>';
        echo '<option value="userflags"'        . selected($settings['flag_source'], 'userflags', false)        . '>' . esc_html__('User flags folder — your own uploaded images', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        $plugin_slug = dirname(plugin_basename(SELJEV_PLUGIN_FILE));
        $hide_userflags_path = ($settings['flag_source'] !== 'userflags');
        echo '<p class="description svf-userflags-path"' . ($hide_userflags_path ? ' style="display:none"' : '') . '><strong>' . esc_html__('Upload flag images here:', 'seljevisitorsflags') . '</strong><br/><code>' . esc_html('wp-content/plugins/' . $plugin_slug . '/assets/flags/userflags') . '</code><br/>' . esc_html__('Use ISO 2-letter country codes as filenames (e.g., NO.svg, SE.png, FR.gif)', 'seljevisitorsflags') . '</p>';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row">' . esc_html__('Display mode', 'seljevisitorsflags') . seljev_info_tip(__('Static shows all selected flags at once in a grid or row. Continuous scroller loops the flags past in an animated ticker.', 'seljevisitorsflags')) . '</th>';
        echo '<td>';
        echo '<fieldset class="svf-display-mode">';
        echo '<label><input type="radio" name="seljev_settings[display_mode]" value="static"' . checked($settings['display_mode'], 'static', false) . ' /> ' . esc_html__('Show all flags (static grid/row)', 'seljevisitorsflags') . '</label>';
        echo '<label><input type="radio" name="seljev_settings[display_mode]" value="ticker"' . checked($settings['display_mode'], 'ticker', false) . ' /> ' . esc_html__('Continuous scroller (animated ticker)', 'seljevisitorsflags') . '</label>';
        echo '</fieldset>';
        echo '</td>';
        echo '</tr>';

        $hide_scroller = ($settings['display_mode'] !== 'ticker');
        $hide_static   = ($settings['display_mode'] === 'ticker');

        echo '<tr class="svf-settings-section svf-scroller-section"' . ($hide_scroller ? ' style="display:none"' : '') . '>';
        echo '<th scope="row" colspan="2">' . esc_html__('Continuous scroller settings', 'seljevisitorsflags') . '</th>';
        echo '</tr>';

        echo '<tr class="svf-scroller-setting"' . ($hide_scroller ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_ticker_direction">' . esc_html__('Scroller direction', 'seljevisitorsflags') . seljev_info_tip(__('The direction the flags move in the continuous scroller: left/right (horizontal) or up/down (vertical).', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select name="seljev_settings[ticker_direction]" id="seljev_ticker_direction">';
        echo '<option value="left"'  . selected($settings['ticker_direction'], 'left', false)  . '>' . esc_html__('Right to left', 'seljevisitorsflags') . '</option>';
        echo '<option value="right"' . selected($settings['ticker_direction'], 'right', false) . '>' . esc_html__('Left to right', 'seljevisitorsflags') . '</option>';
        echo '<option value="down"'  . selected($settings['ticker_direction'], 'down', false)  . '>' . esc_html__('Top to bottom', 'seljevisitorsflags') . '</option>';
        echo '<option value="up"'    . selected($settings['ticker_direction'], 'up', false)    . '>' . esc_html__('Bottom to top', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr class="svf-scroller-setting"' . ($hide_scroller ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_ticker_duration_s">' . esc_html__('Scroller speed (seconds per loop)', 'seljevisitorsflags') . seljev_info_tip(__('How many seconds it takes for one full scroll loop. Lower = faster, higher = slower. Range: 5–120 s. Default: 20.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input name="seljev_settings[ticker_duration_s]" id="seljev_ticker_duration_s" type="number" min="5" max="120" value="' . esc_attr((string) $settings['ticker_duration_s']) . '" /><p class="description">' . esc_html__('Time for one full scroll loop. Lower = faster. Range: 5–120 s. Default: 20.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-scroller-setting"' . ($hide_scroller ? ' style="display:none"' : '') . '>';
        echo '<th scope="row">' . esc_html__('Edge fade', 'seljevisitorsflags') . seljev_info_tip(__('Fades the flags near the left and right edges of the scroller for a smooth, polished appearance.', 'seljevisitorsflags')) . '</th>';
        echo '<td><label><input type="checkbox" name="seljev_settings[ticker_edge_fade]" value="1"' . checked(!empty($settings['ticker_edge_fade']), true, false) . ' /> ' . esc_html__('Fade flags near the edges of the scroller for a polished look', 'seljevisitorsflags') . '</label></td>';
        echo '</tr>';

        echo '<tr class="svf-scroller-setting"' . ($hide_scroller ? ' style="display:none"' : '') . '>';
        echo '<th scope="row">' . esc_html__('Bouncing flags', 'seljevisitorsflags') . seljev_info_tip(__('Adds a gentle up-and-down bounce animation to each flag as it scrolls past in the ticker.', 'seljevisitorsflags')) . '</th>';
        echo '<td><label><input type="checkbox" name="seljev_settings[ticker_bounce]" value="1"' . checked(!empty($settings['ticker_bounce']), true, false) . ' /> ' . esc_html__('Add a playful up-and-down bounce to each flag as it scrolls', 'seljevisitorsflags') . '</label></td>';
        echo '</tr>';

        echo '<tr class="svf-static-setting"' . ($hide_static ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_layout">' . esc_html__('Layout', 'seljevisitorsflags') . seljev_info_tip(__('Row wraps flags into a horizontal line, breaking onto new lines if needed. Grid arranges flags in a fixed number of columns.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select name="seljev_settings[layout]" id="seljev_layout">';
        echo '<option value="row"'  . selected($settings['layout'], 'row', false)  . '>' . esc_html__('Row (wrap on overflow)', 'seljevisitorsflags') . '</option>';
        echo '<option value="grid"' . selected($settings['layout'], 'grid', false) . '>' . esc_html__('Grid (fixed columns)', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr class="svf-static-setting"' . ($hide_static ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_columns">' . esc_html__('Grid columns', 'seljevisitorsflags') . seljev_info_tip(__('Number of columns when using Grid layout. Only applies to the Grid option. Range: 1–20. Default: 6.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input name="seljev_settings[columns]" id="seljev_columns" type="number" min="1" max="20" value="' . esc_attr((string) $settings['columns']) . '" /><p class="description">' . esc_html__('Number of columns in grid layout. Range: 1–20. Default: 6.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="seljev_gap_px">' . esc_html__('Gap (px)', 'seljevisitorsflags') . seljev_info_tip(__('Space between individual flags in pixels. Applies to all layouts. Range: 0–64 px. Default: 8.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input name="seljev_settings[gap_px]" id="seljev_gap_px" type="number" min="0" max="64" value="' . esc_attr((string) $settings['gap_px']) . '" /><p class="description">' . esc_html__('Space between flags. Range: 0–64 px. Default: 8.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-static-setting"' . ($hide_static ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_align">' . esc_html__('Alignment', 'seljevisitorsflags') . seljev_info_tip(__('How the flag group is aligned horizontally within its container: left, centered, or right.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select name="seljev_settings[align]" id="seljev_align">';
        echo '<option value="left"'   . selected($settings['align'], 'left', false)   . '>' . esc_html__('Left', 'seljevisitorsflags') . '</option>';
        echo '<option value="center"' . selected($settings['align'], 'center', false) . '>' . esc_html__('Center', 'seljevisitorsflags') . '</option>';
        echo '<option value="right"'  . selected($settings['align'], 'right', false)  . '>' . esc_html__('Right', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="seljev_names">' . esc_html__('Country names', 'seljevisitorsflags') . seljev_info_tip(__('None shows only flag images. Tooltip shows the country name on hover (also keyboard accessible). Caption shows the name as text below each flag.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select name="seljev_settings[names]" id="seljev_names">';
        echo '<option value="none"'    . selected($settings['names'], 'none', false)    . '>' . esc_html__('None (flags only)', 'seljevisitorsflags') . '</option>';
        echo '<option value="tooltip"' . selected($settings['names'], 'tooltip', false) . '>' . esc_html__('Tooltip on hover (also keyboard-accessible)', 'seljevisitorsflags') . '</option>';
        echo '<option value="caption"' . selected($settings['names'], 'caption', false) . '>' . esc_html__('Caption below each flag', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="seljev_text_color_mode">' . esc_html__('Text color', 'seljevisitorsflags') . seljev_info_tip(__('Color used for captions and tooltip text. Follow theme inherits the color from surrounding page text. Custom lets you pick a specific color.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select name="seljev_settings[text_color_mode]" id="seljev_text_color_mode">';
        echo '<option value="theme"'  . selected($settings['text_color_mode'], 'theme', false)  . '>' . esc_html__('Follow theme (inherits from surrounding text)', 'seljevisitorsflags') . '</option>';
        echo '<option value="custom"' . selected($settings['text_color_mode'], 'custom', false) . '>' . esc_html__('Custom color', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        $hide_text_color_custom = ($settings['text_color_mode'] !== 'custom');
        echo '<tr class="svf-text-color-custom-row"' . ($hide_text_color_custom ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_text_color">' . esc_html__('Custom text color', 'seljevisitorsflags') . seljev_info_tip(__('The specific color applied to captions and tooltip text when Custom color is selected above. Enter a hex color value.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input name="seljev_settings[text_color]" id="seljev_text_color" type="text" class="regular-text" value="' . esc_attr((string) $settings['text_color']) . '" placeholder="#000000" /><p class="description">' . esc_html__('Applies to captions and tooltip text.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-settings-section svf-entrance-section"' . ($hide_static ? ' style="display:none"' : '') . '>';
        echo '<th scope="row" colspan="2">' . esc_html__('Entrance animation', 'seljevisitorsflags') . '</th>';
        echo '</tr>';

        echo '<tr class="svf-entrance-setting"' . ($hide_static ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_animation">' . esc_html__('Animation style', 'seljevisitorsflags') . seljev_info_tip(__('The entrance animation played as each flag comes into view. Select None to disable entrance animations entirely.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select name="seljev_settings[animation]" id="seljev_animation">';
        foreach (seljev_get_animation_options() as $key => $label) {
            echo '<option value="' . esc_attr($key) . '"' . selected($settings['animation'], $key, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . esc_html__('How each flag appears when it comes into view. "None" disables entrance animations.', 'seljevisitorsflags') . '</p>';
        echo '</td>';
        echo '</tr>';

        echo '<tr class="svf-entrance-setting"' . ($hide_static ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_duration_ms">' . esc_html__('Animation duration (ms)', 'seljevisitorsflags') . seljev_info_tip(__('How long each individual flag\'s entrance animation takes in milliseconds. Range: 0–5000 ms. Default: 400.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input name="seljev_settings[duration_ms]" id="seljev_duration_ms" type="number" min="0" max="5000" value="' . esc_attr((string) $settings['duration_ms']) . '" /><p class="description">' . esc_html__('How long each flag\'s animation takes. Range: 0–5000 ms. Default: 400.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-entrance-setting"' . ($hide_static ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_stagger_ms">' . esc_html__('Stagger delay (ms)', 'seljevisitorsflags') . seljev_info_tip(__('Extra delay between each successive flag\'s entrance animation, creating a wave effect. Set to 0 for all flags to animate at once. Range: 0–2000 ms. Default: 50.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td><input name="seljev_settings[stagger_ms]" id="seljev_stagger_ms" type="number" min="0" max="2000" value="' . esc_attr((string) $settings['stagger_ms']) . '" /><p class="description">' . esc_html__('Extra delay between each flag animating in — creates a wave effect (0 = all at once). Range: 0–2000 ms. Default: 50.', 'seljevisitorsflags') . '</p></td>';
        echo '</tr>';

        echo '<tr class="svf-entrance-setting"' . ($hide_static ? ' style="display:none"' : '') . '>';
        echo '<th scope="row"><label for="seljev_trigger">' . esc_html__('Animation trigger', 'seljevisitorsflags') . seljev_info_tip(__('On scroll into view waits until the flags are visible in the viewport before animating — saves performance. On page load triggers the animation immediately when the page loads.', 'seljevisitorsflags')) . '</label></th>';
        echo '<td>';
        echo '<select name="seljev_settings[trigger]" id="seljev_trigger">';
        echo '<option value="on_scroll"' . selected($settings['trigger'], 'on_scroll', false) . '>' . esc_html__('On scroll into view (recommended — saves performance until visible)', 'seljevisitorsflags') . '</option>';
        echo '<option value="on_load"'   . selected($settings['trigger'], 'on_load', false)   . '>' . esc_html__('On page load (animates immediately, regardless of scroll position)', 'seljevisitorsflags') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';

        echo '</table>';

        // ── Reset to defaults ──────────────────────────────────────────────────
        echo '<div class="seljev-reset-section">';
        echo '<h3>' . esc_html__('Reset display settings', 'seljevisitorsflags') . '</h3>';
        echo '<p class="description">' . esc_html__('Return all display settings above to their original default values. Your country selection is not affected.', 'seljevisitorsflags') . '</p>';
        echo '<button type="submit" name="seljev_action" value="reset_defaults" class="button button-secondary" onclick="return confirm(\'' . esc_js(__('Reset all display settings to defaults?', 'seljevisitorsflags')) . '\')">' . esc_html__('Reset to defaults', 'seljevisitorsflags') . '</button>';
        echo '</div>';
    }

    // ── Preview tab ───────────────────────────────────────────────────────────
    if ($tab === 'preview') {
        echo '<h2>' . esc_html__('Preview', 'seljevisitorsflags') . '</h2>';

        if (!empty($selected)) {
            echo '<p class="description" style="margin-bottom:16px;">' . esc_html__('Live preview using your current Display Defaults. Save any changes on the Display Defaults tab first to see them here.', 'seljevisitorsflags') . '</p>';
            $preview_settings = $settings;
            $preview_settings['trigger'] = 'on_load';
            echo wp_kses_post(seljev_render_flags_html($selected, $preview_settings));
        } else {
            echo '<div class="seljev-empty-state">';
            echo '<p><strong>' . esc_html__('No countries selected yet.', 'seljevisitorsflags') . '</strong></p>';
            echo '<p>' . wp_kses(
                sprintf(
                    /* translators: %s: URL of the Countries tab */
                    __('Go to the <a href="%s">Countries tab</a> to select countries, then return here to preview them.', 'seljevisitorsflags'),
                    esc_url(admin_url('options-general.php?page=seljev-settings&tab=countries'))
                ),
                ['a' => ['href' => true]]
            ) . '</p>';
            echo '</div>';
        }
    }

    if ($tab !== 'preview') {
        if ($tab === 'countries') {
            submit_button(__('Save Flags', 'seljevisitorsflags'));
        } elseif ($tab === 'display') {
            submit_button(__('Save Settings', 'seljevisitorsflags'));
        }
    }

    echo '</div>'; // .svf-settings-card

    echo '</form>';

    echo '</div>'; // .svf-settings-main

    // ── Sidebar ───────────────────────────────────────────────────────────────
    echo '<div class="svf-settings-sidebar">';

    echo '<div class="svf-sidebar-box">';
    echo '<p class="svf-developer-title">' . esc_html__('— FROM THE DEVELOPER —', 'seljevisitorsflags') . '</p>';
    echo '<ul class="svf-doc-links">';
    echo '<li><a href="' . esc_url('https://seljenes.no/') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Developer webpage', 'seljevisitorsflags') . '</a></li>';
    echo '<li><a href="#" id="svf-readme-link">' . esc_html__('Documentation', 'seljevisitorsflags') . '</a></li>';

    echo '<li><span class="svf-sidebar-section-heading">' . esc_html__('Other plugins', 'seljevisitorsflags') . '</span></li>';
    echo '<li><a href="' . esc_url('https://wordpress.org/plugins/seljedrive-document-library-for-onedrive') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('seljeDrive - Document Library for OneDrive', 'seljevisitorsflags') . '</a></li>';
    echo '<li><a href="' . esc_url('https://wordpress.org/plugins/seljedrive-document-library-for-google-drive/') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('seljeDrive - Document Library for Google Drive', 'seljevisitorsflags') . '</a></li>';

    echo '<li><span class="svf-sidebar-section-heading">' . esc_html__('Other software', 'seljevisitorsflags') . '</span></li>';
    echo '<li><a href="' . esc_url('https://play.google.com/store/apps/details?id=no.league4friends.app') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Leagues 4 Friends - Run any league or tournament with your friends or foes', 'seljevisitorsflags') . '</a></li>';
    echo '<li><a href="' . esc_url('https://stimeflow.org') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('sTimeFlow - timeline builder', 'seljevisitorsflags') . '</a></li>';
    echo '<li><a href="' . esc_url('https://skrivline.com') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('skrivline - your notetaking app', 'seljevisitorsflags') . '</a></li>';

    echo '<li><span class="svf-sidebar-section-heading">' . esc_html__('Contact', 'seljevisitorsflags') . '</span></li>';
    echo '<li><a href="' . esc_url('https://discord.gg/CAdgskTt6Q') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Discord', 'seljevisitorsflags') . '</a></li>';
    echo '<li><a href="' . esc_url('https://seljenes.no') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('seljeSoft', 'seljevisitorsflags') . '</a></li>';

    echo '<li><span class="svf-sidebar-section-heading">' . esc_html__('Visit our vacation homes', 'seljevisitorsflags') . '</span></li>';
    echo '<li><a href="' . esc_url('https://en.sansel.no') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Sansel Rental - vacation homes in Norway and Spain', 'seljevisitorsflags') . '</a></li>';

    echo '</ul>';
    echo '</div>';

    $promos = [];
    if (defined('SELJEV_ADMIN_SIDEBAR_PROMOS') && is_array(SELJEV_ADMIN_SIDEBAR_PROMOS)) {
        $promos = SELJEV_ADMIN_SIDEBAR_PROMOS;
    }
    $promos = apply_filters('seljev_admin_sidebar_promos', $promos);
    if (is_array($promos) && !empty($promos)) {
        echo '<div class="svf-sidebar-box">';
        foreach ($promos as $promo) {
            if (!is_array($promo)) {
                continue;
            }
            $img = isset($promo['image_url']) ? (string) $promo['image_url'] : '';
            $url = isset($promo['link_url'])  ? (string) $promo['link_url']  : '';
            $alt = isset($promo['alt'])       ? (string) $promo['alt']       : '';
            if ($img === '' || $url === '') {
                continue;
            }
            echo '<a class="svf-promo" href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer"><img src="' . esc_url($img) . '" alt="' . esc_attr($alt) . '" loading="lazy" /></a>';
        }
        echo '</div>';
    }

    echo '</div>'; // .svf-settings-sidebar

    echo '</div>'; // .svf-settings-layout

    // ── Readme modal ──────────────────────────────────────────────────────────
    $readme_path    = SELJEV_PLUGIN_DIR . 'readme.txt';
    $readme_content = (file_exists($readme_path) && is_readable($readme_path))
        ? file_get_contents($readme_path)
        : '';

    echo '<div id="svf-readme-modal" class="svf-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="svf-readme-modal-title">';
    echo '<div class="svf-modal">';
    echo '<div class="svf-modal__head">';
    echo '<h2 id="svf-readme-modal-title">' . esc_html__('Documentation', 'seljevisitorsflags') . '</h2>';
    echo '<button type="button" class="svf-modal__close" aria-label="' . esc_attr__('Close', 'seljevisitorsflags') . '">&times;</button>';
    echo '</div>';
    echo '<div class="svf-modal__body">';
    if ($readme_content !== '') {
        echo '<pre>' . esc_html($readme_content) . '</pre>';
    } else {
        echo '<p>' . esc_html__('Documentation file not found.', 'seljevisitorsflags') . '</p>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';

    echo '</div>'; // .svf-settings-page
    echo '</div>'; // .wrap
}

// ── Render selected country item ──────────────────────────────────────────────

function seljev_render_selected_country_item(string $code, string $name): string
{
    $code_attr = esc_attr($code);
    $name_attr = esc_attr($name);
    $name_html = esc_html($name);

    $html  = '<li class="svf-selected-item" data-code="' . $code_attr . '" data-name="' . $name_attr . '">';
    $html .= '<span class="svf-selected-handle" aria-hidden="true">&#9776;</span>';
    $html .= '<span class="svf-selected-label">' . $name_html . ' (' . esc_html($code) . ')</span>';
    $html .= '<input type="hidden" name="seljev_selected_countries[]" value="' . $code_attr . '" />';
    $html .= '<button type="button" class="button-link svf-selected-remove">' . esc_html__('Remove', 'seljevisitorsflags') . '</button>';
    $html .= '</li>';

    return $html;
}

// ── Save handler ──────────────────────────────────────────────────────────────

function seljev_handle_save_settings(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Forbidden', 'seljevisitorsflags'));
    }

    if (empty($_POST['seljev_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['seljev_nonce'])), 'seljev_save_settings')) {
        wp_die(esc_html__('Invalid nonce', 'seljevisitorsflags'));
    }

    $tab = 'countries';
    if (!empty($_POST['seljev_tab'])) {
        $candidate = sanitize_key(wp_unslash($_POST['seljev_tab']));
        if (in_array($candidate, ['countries', 'display', 'shortcode', 'preview'], true)) {
            $tab = $candidate;
        }
    }

    $hint = '';

    // Reset to defaults action (display tab only)
    $action = !empty($_POST['seljev_action']) ? sanitize_key(wp_unslash($_POST['seljev_action'])) : '';
    if ($action === 'reset_defaults' && $tab === 'display') {
        update_option('seljev_display_settings', seljev_get_display_settings_defaults(), false);
        $hint = 'reset_done';
    } else {
        // Save selected countries when on the countries tab (handles empty selection too)
        if ($tab === 'countries') {
            $selected = [];
            if (isset($_POST['seljev_selected_countries']) && is_array($_POST['seljev_selected_countries'])) {
                $raw = array_map('sanitize_text_field', (array) wp_unslash($_POST['seljev_selected_countries']));
                foreach ($raw as $code) {
                    $san = seljev_sanitize_country_code($code);
                    if ($san !== null) {
                        $selected[] = $san;
                    }
                }
            }
            $selected = array_values(array_unique($selected));
            update_option('seljev_selected_countries', $selected, false);
            $hint = !empty($selected) ? 'countries_saved' : 'countries_empty';
        }

        // Save display settings when submitted from the display tab
        if ($tab === 'display' && isset($_POST['seljev_settings']) && is_array($_POST['seljev_settings'])) {
            $settings_raw = array_map('sanitize_text_field', (array) wp_unslash($_POST['seljev_settings']));
            update_option('seljev_display_settings', seljev_sanitize_display_settings($settings_raw), false);
            $hint = 'display_saved';
        }
    }

    $redirect_args = [
        'page'             => 'seljev-settings',
        'settings-updated' => '1',
        'tab'              => $tab,
        '_wpnonce'         => wp_create_nonce('seljev_settings_saved'),
    ];
    if ($hint !== '') {
        $redirect_args['seljev_hint'] = $hint;
    }

    wp_safe_redirect(add_query_arg($redirect_args, admin_url('options-general.php')));
    exit;
}
