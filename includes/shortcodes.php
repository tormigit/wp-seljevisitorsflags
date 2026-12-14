<?php

if (!defined('ABSPATH')) {
    exit;
}

// Primary shortcode — seljev_ prefix satisfies the WP 4-char requirement
add_shortcode('seljev_flags', 'seljev_shortcode_flags');

add_action('wp_enqueue_scripts', 'seljev_register_frontend_assets');

function seljev_register_frontend_assets(): void
{
    wp_register_style('seljev-frontend', SELJEV_PLUGIN_URL . 'assets/css/seljev-frontend.css', [], SELJEV_VERSION);
    wp_register_script('seljev-frontend', SELJEV_PLUGIN_URL . 'assets/js/seljev-frontend.js', [], SELJEV_VERSION, true);
}

function seljev_shortcode_flags($atts): string
{
    $settings = seljev_get_display_settings();

    $atts = shortcode_atts(
        [
            'countries'         => '',
            'mode'              => '',
            'ticker_direction'  => '',
            'ticker_duration'   => '',
            'ticker_edge_fade'  => '',
            'ticker_bounce'     => '',
            'size'              => '',
            'layout'            => '',
            'columns'           => '',
            'gap'               => '',
            'align'             => '',
            'names'             => '',
            'animation'         => '',
            'duration'          => '',
            'stagger'           => '',
            'trigger'           => '',
        ],
        is_array($atts) ? $atts : [],
        'seljev_flags'
    );

    $countries = seljev_get_selected_countries();

    if (is_string($atts['countries']) && trim($atts['countries']) !== '') {
        $countries = seljev_parse_countries_attr($atts['countries']);
    }

    $settings = seljev_apply_shortcode_overrides($settings, $atts);

    if (empty($countries)) {
        return '';
    }

    wp_enqueue_style('seljev-frontend');
    wp_enqueue_script('seljev-frontend');

    return seljev_render_flags_html($countries, $settings);
}

function seljev_parse_countries_attr(string $value): array
{
    $parts = preg_split('/\s*,\s*/', trim($value));
    if (!is_array($parts)) {
        return [];
    }

    $out = [];
    foreach ($parts as $part) {
        $san = seljev_sanitize_country_code($part);
        if ($san !== null) {
            $out[] = $san;
        }
    }

    return array_values(array_unique($out));
}

function seljev_apply_shortcode_overrides(array $settings, array $atts): array
{
    if (is_string($atts['mode']) && $atts['mode'] !== '' && in_array($atts['mode'], ['static', 'ticker'], true)) {
        $settings['display_mode'] = $atts['mode'];
    }

    if (is_string($atts['ticker_direction']) && $atts['ticker_direction'] !== '' && in_array($atts['ticker_direction'], ['left', 'right', 'up', 'down'], true)) {
        $settings['ticker_direction'] = $atts['ticker_direction'];
    }

    if (is_string($atts['ticker_duration']) && $atts['ticker_duration'] !== '') {
        $settings['ticker_duration_s'] = max(5, min(120, absint($atts['ticker_duration'])));
    }

    if (is_string($atts['ticker_edge_fade']) && $atts['ticker_edge_fade'] !== '' && in_array($atts['ticker_edge_fade'], ['0', '1'], true)) {
        $settings['ticker_edge_fade'] = ($atts['ticker_edge_fade'] === '1');
    }

    if (is_string($atts['ticker_bounce']) && $atts['ticker_bounce'] !== '' && in_array($atts['ticker_bounce'], ['0', '1'], true)) {
        $settings['ticker_bounce'] = ($atts['ticker_bounce'] === '1');
    }

    if (is_string($atts['size']) && $atts['size'] !== '') {
        $settings['size_px'] = max(8, min(256, absint($atts['size'])));
    }

    if (is_string($atts['layout']) && $atts['layout'] !== '' && in_array($atts['layout'], ['row', 'grid'], true)) {
        $settings['layout'] = $atts['layout'];
    }

    if (is_string($atts['columns']) && $atts['columns'] !== '') {
        $settings['columns'] = max(1, min(20, absint($atts['columns'])));
    }

    if (is_string($atts['gap']) && $atts['gap'] !== '') {
        $settings['gap_px'] = max(0, min(64, absint($atts['gap'])));
    }

    if (is_string($atts['align']) && $atts['align'] !== '' && in_array($atts['align'], ['left', 'center', 'right'], true)) {
        $settings['align'] = $atts['align'];
    }

    if (is_string($atts['names']) && $atts['names'] !== '' && in_array($atts['names'], ['none', 'tooltip', 'caption'], true)) {
        $settings['names'] = $atts['names'];
    }

    if (is_string($atts['animation']) && $atts['animation'] !== '' && array_key_exists($atts['animation'], seljev_get_animation_options())) {
        $settings['animation'] = $atts['animation'];
    }

    if (is_string($atts['duration']) && $atts['duration'] !== '') {
        $settings['duration_ms'] = max(0, min(5000, absint($atts['duration'])));
    }

    if (is_string($atts['stagger']) && $atts['stagger'] !== '') {
        $settings['stagger_ms'] = max(0, min(2000, absint($atts['stagger'])));
    }

    if (is_string($atts['trigger']) && $atts['trigger'] !== '' && in_array($atts['trigger'], ['on_scroll', 'on_load'], true)) {
        $settings['trigger'] = $atts['trigger'];
    }

    return $settings;
}

function seljev_render_flags_html(array $countries, array $settings): string
{
    $all_countries = seljev_get_countries();

    $size_px = isset($settings['size_px']) ? absint($settings['size_px']) : 48;
    $columns = isset($settings['columns']) ? absint($settings['columns']) : 6;
    $gap_px  = isset($settings['gap_px'])  ? absint($settings['gap_px'])  : 8;

    $flag_source = isset($settings['flag_source']) ? (string) $settings['flag_source'] : 'flagcdn_svg';
    $ratio_w = 0;
    $ratio_h = 0;
    if (in_array($flag_source, ['flagcdn_svg', 'flagcdn_png_4x3'], true)) {
        $ratio_w = 4;
        $ratio_h = 3;
    } elseif ($flag_source === 'circle_flags_svg') {
        $ratio_w = 1;
        $ratio_h = 1;
    }

    $layout = isset($settings['layout']) ? (string) $settings['layout'] : 'grid';
    $layout = in_array($layout, ['row', 'grid'], true) ? $layout : 'grid';

    $align = isset($settings['align']) ? (string) $settings['align'] : 'center';
    $align = in_array($align, ['left', 'center', 'right'], true) ? $align : 'center';

    $names = isset($settings['names']) ? (string) $settings['names'] : 'none';
    $names = in_array($names, ['none', 'tooltip', 'caption'], true) ? $names : 'none';

    $animation = isset($settings['animation']) ? (string) $settings['animation'] : 'fade';
    $animation = array_key_exists($animation, seljev_get_animation_options()) ? $animation : 'fade';

    $duration_ms = isset($settings['duration_ms']) ? absint($settings['duration_ms']) : 400;
    $stagger_ms  = isset($settings['stagger_ms'])  ? absint($settings['stagger_ms'])  : 50;

    $trigger = isset($settings['trigger']) ? (string) $settings['trigger'] : 'on_scroll';
    $trigger = in_array($trigger, ['on_scroll', 'on_load'], true) ? $trigger : 'on_scroll';

    $display_mode = isset($settings['display_mode']) ? (string) $settings['display_mode'] : 'static';
    $display_mode = in_array($display_mode, ['static', 'ticker'], true) ? $display_mode : 'static';

    if ($display_mode === 'ticker') {
        $animation = 'none';
    }

    $ticker_direction = isset($settings['ticker_direction']) ? (string) $settings['ticker_direction'] : 'left';
    $ticker_direction = in_array($ticker_direction, ['left', 'right', 'up', 'down'], true) ? $ticker_direction : 'left';

    $ticker_duration_s = isset($settings['ticker_duration_s']) ? absint($settings['ticker_duration_s']) : 20;
    $ticker_duration_s = max(5, min(120, $ticker_duration_s));

    $text_color_mode = isset($settings['text_color_mode']) ? (string) $settings['text_color_mode'] : 'theme';
    $text_color_mode = in_array($text_color_mode, ['theme', 'custom'], true) ? $text_color_mode : 'theme';
    $text_color = isset($settings['text_color']) ? (string) $settings['text_color'] : '';

    $container_classes = ['svf-flags'];
    if ($display_mode === 'ticker') {
        $container_classes[] = 'svf-mode-ticker';
        $container_classes[] = 'svf-ticker-dir-' . $ticker_direction;

        if (!empty($settings['ticker_edge_fade'])) {
            $container_classes[] = 'svf-ticker-edge-fade';
        }
        if (!empty($settings['ticker_bounce'])) {
            $container_classes[] = 'svf-ticker-bounce';
        }
    } else {
        $container_classes[] = 'svf-layout-' . $layout;
        $container_classes[] = 'svf-align-' . $align;
    }

    if ($animation !== 'none') {
        $container_classes[] = 'svf-has-anim';
        $container_classes[] = 'svf-trigger-' . $trigger;
        $container_classes[] = 'svf-anim-' . $animation;
    }

    $style = sprintf(
        '--svf-size:%dpx;--svf-cols:%d;--svf-gap:%dpx;--svf-duration:%dms;--svf-ticker-duration:%ds;',
        $size_px,
        $columns,
        $gap_px,
        $duration_ms,
        $ticker_duration_s
    );

    if ($text_color_mode === 'custom' && $text_color !== '') {
        $san_color = sanitize_hex_color($text_color);
        if (is_string($san_color) && $san_color !== '') {
            $style .= '--svf-text-color:' . $san_color . ';';
        }
    }

    $items_html = '';
    $idx = 0;
    foreach ($countries as $code) {
        $code = seljev_sanitize_country_code($code);
        if ($code === null) {
            continue;
        }

        $url = seljev_get_flag_url($code, $settings);
        if ($url === null) {
            continue;
        }
        $name = isset($all_countries[$code]) ? $all_countries[$code] : $code;

        /* translators: %s: Country name */
        $alt = sprintf(__('Flag of %s', 'seljevisitorsflags'), $name);

        $delay = ($animation !== 'none') ? $idx * $stagger_ms : 0;

        $item_style = ($delay > 0) ? 'transition-delay:' . absint($delay) . 'ms;' : '';

        $flag_attr = ($names === 'tooltip') ? ' data-svf-tooltip="' . esc_attr($name) . '"' : '';

        $items_html .= '<div class="svf-flag"' . $flag_attr . ($item_style !== '' ? ' style="' . esc_attr($item_style) . '"' : '') . '>';

        $img_attr_title    = ($names === 'tooltip') ? ' title="' . esc_attr($name) . '"'  : '';
        $img_attr_tabindex = ($names === 'tooltip') ? ' tabindex="0"'                      : '';

        $img_attr_dimensions = '';
        if ($ratio_w > 0 && $ratio_h > 0) {
            $img_width  = max(1, absint($size_px));
            $img_height = max(1, (int) round($img_width * $ratio_h / $ratio_w));
            $img_attr_dimensions = ' width="' . absint($img_width) . '" height="' . absint($img_height) . '"';
        }

        $img_inline_style = 'max-width:' . absint($size_px) . 'px;width:100%;height:auto;';
        $loading = ($display_mode === 'ticker') ? 'eager' : 'lazy';

        $items_html .= '<img class="svf-flag__img" src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '" loading="' . esc_attr($loading) . '" style="' . esc_attr($img_inline_style) . '"' . $img_attr_title . $img_attr_tabindex . $img_attr_dimensions . ' />';

        if ($names === 'caption') {
            $items_html .= '<div class="svf-flag__caption">' . esc_html($name) . '</div>';
        }

        $items_html .= '</div>';

        $idx++;
    }

    if ($items_html === '') {
        return '';
    }

    if ($display_mode === 'ticker') {
        $html  = '<div class="' . esc_attr(implode(' ', $container_classes)) . '" style="' . esc_attr($style) . '">';
        $html .= '<div class="svf-ticker__track">';
        $html .= '<div class="svf-ticker__group">' . $items_html . '</div>';
        $html .= '<div class="svf-ticker__group" aria-hidden="true">' . $items_html . '</div>';
        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }

    $html  = '<div class="' . esc_attr(implode(' ', $container_classes)) . '" style="' . esc_attr($style) . '">';
    $html .= $items_html;
    $html .= '</div>';

    return $html;
}

function seljev_get_flag_url(string $code, array $settings): ?string
{
    $code = seljev_sanitize_country_code($code);
    if ($code === null) {
        return null;
    }

    $flag_source = isset($settings['flag_source']) ? (string) $settings['flag_source'] : 'flagcdn_svg';

    if ($flag_source === 'userflags') {
        // seljev_sanitize_country_code enforces [A-Z]{2}, so no path traversal is possible here
        $base_path = SELJEV_PLUGIN_DIR . 'assets/flags/userflags/' . $code;
        $base_url  = SELJEV_PLUGIN_URL . 'assets/flags/userflags/' . rawurlencode($code);

        if (file_exists($base_path . '.svg')) {
            return $base_url . '.svg';
        }
        if (file_exists($base_path . '.png')) {
            return $base_url . '.png';
        }

        return null;
    }

    $lower = strtolower($code);

    if ($flag_source === 'circle_flags_svg') {
        return 'https://hatscripts.github.io/circle-flags/flags/' . rawurlencode($lower) . '.svg';
    }

    if ($flag_source === 'flagcdn_png_4x3') {
        $size_px = isset($settings['size_px']) ? absint($settings['size_px']) : 48;
        $size_px = max(8, min(256, $size_px));

        $available_widths = [
            16, 20, 24, 28, 32, 36,
            40, 48, 56, 60, 64, 72,
            80, 84, 96, 108, 112, 120,
            128, 144, 160, 192, 224, 256,
        ];

        $width = 256;
        foreach ($available_widths as $candidate) {
            if ($candidate >= $size_px) {
                $width = $candidate;
                break;
            }
        }
        $height = (int) round($width * 3 / 4);

        return 'https://flagcdn.com/' . absint($width) . 'x' . absint($height) . '/' . rawurlencode($lower) . '.png';
    }

    return 'https://flagcdn.com/' . rawurlencode($lower) . '.svg';
}
