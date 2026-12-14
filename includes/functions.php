<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Sanitize a country code to exactly 2 uppercase ASCII letters.
 *
 * The [A-Z]{2} regex guarantees no path traversal is possible when the code
 * is used to build file paths inside the userflags directory.
 */
function seljev_sanitize_country_code($code): ?string
{
    if (!is_string($code)) {
        return null;
    }

    $code = strtoupper(trim($code));

    if (!preg_match('/^[A-Z]{2}$/', $code)) {
        return null;
    }

    return $code;
}

function seljev_get_selected_countries(): array
{
    $value = get_option('seljev_selected_countries', []);
    if (!is_array($value)) {
        return [];
    }

    $out = [];
    foreach ($value as $code) {
        $san = seljev_sanitize_country_code($code);
        if ($san !== null) {
            $out[] = $san;
        }
    }

    return $out;
}

function seljev_get_display_settings_defaults(): array
{
    return [
        'size_px'          => 48,
        'flag_source'      => 'flagcdn_svg',
        'display_mode'     => 'static',
        'ticker_direction' => 'left',
        'ticker_duration_s'=> 20,
        'ticker_edge_fade' => false,
        'ticker_bounce'    => false,
        'layout'           => 'grid',
        'columns'          => 6,
        'gap_px'           => 8,
        'align'            => 'center',
        'names'            => 'none',
        'text_color_mode'  => 'theme',
        'text_color'       => '',
        'animation'        => 'fade',
        'duration_ms'      => 400,
        'stagger_ms'       => 50,
        'trigger'          => 'on_scroll',
    ];
}

function seljev_get_display_settings(): array
{
    $defaults = seljev_get_display_settings_defaults();
    $value = get_option('seljev_display_settings', []);
    if (!is_array($value)) {
        return $defaults;
    }

    $san = seljev_sanitize_display_settings($value);

    return array_merge($defaults, $san);
}

function seljev_sanitize_display_settings(array $settings): array
{
    $defaults = seljev_get_display_settings_defaults();

    $out = [];

    $out['size_px'] = isset($settings['size_px']) ? max(8, min(256, absint($settings['size_px']))) : $defaults['size_px'];

    $flag_source = isset($settings['flag_source']) ? (string) $settings['flag_source'] : $defaults['flag_source'];
    $out['flag_source'] = in_array($flag_source, ['flagcdn_svg', 'flagcdn_png_4x3', 'circle_flags_svg', 'userflags'], true) ? $flag_source : $defaults['flag_source'];

    $display_mode = isset($settings['display_mode']) ? (string) $settings['display_mode'] : $defaults['display_mode'];
    $out['display_mode'] = in_array($display_mode, ['static', 'ticker'], true) ? $display_mode : $defaults['display_mode'];

    $ticker_direction = isset($settings['ticker_direction']) ? (string) $settings['ticker_direction'] : $defaults['ticker_direction'];
    $out['ticker_direction'] = in_array($ticker_direction, ['left', 'right', 'up', 'down'], true) ? $ticker_direction : $defaults['ticker_direction'];

    $out['ticker_duration_s'] = isset($settings['ticker_duration_s']) ? max(5, min(120, absint($settings['ticker_duration_s']))) : $defaults['ticker_duration_s'];

    $out['ticker_edge_fade'] = !empty($settings['ticker_edge_fade']);
    $out['ticker_bounce']    = !empty($settings['ticker_bounce']);

    $layout = isset($settings['layout']) ? (string) $settings['layout'] : $defaults['layout'];
    $out['layout'] = in_array($layout, ['row', 'grid'], true) ? $layout : $defaults['layout'];

    $out['columns'] = isset($settings['columns']) ? max(1, min(20, absint($settings['columns']))) : $defaults['columns'];
    $out['gap_px']  = isset($settings['gap_px'])  ? max(0, min(64, absint($settings['gap_px'])))  : $defaults['gap_px'];

    $align = isset($settings['align']) ? (string) $settings['align'] : $defaults['align'];
    $out['align'] = in_array($align, ['left', 'center', 'right'], true) ? $align : $defaults['align'];

    $names = isset($settings['names']) ? (string) $settings['names'] : $defaults['names'];
    $out['names'] = in_array($names, ['none', 'tooltip', 'caption'], true) ? $names : $defaults['names'];

    $text_color_mode = isset($settings['text_color_mode']) ? (string) $settings['text_color_mode'] : $defaults['text_color_mode'];
    $text_color_mode = in_array($text_color_mode, ['theme', 'custom'], true) ? $text_color_mode : $defaults['text_color_mode'];
    $out['text_color_mode'] = $text_color_mode;
    $out['text_color'] = '';
    if ($text_color_mode === 'custom') {
        $candidate = isset($settings['text_color']) ? (string) $settings['text_color'] : '';
        $san = sanitize_hex_color($candidate);
        if (is_string($san) && $san !== '') {
            $out['text_color'] = $san;
        } else {
            $out['text_color_mode'] = 'theme';
        }
    }

    $animation = isset($settings['animation']) ? (string) $settings['animation'] : $defaults['animation'];
    $out['animation'] = array_key_exists($animation, seljev_get_animation_options()) ? $animation : $defaults['animation'];

    $out['duration_ms'] = isset($settings['duration_ms']) ? max(0, min(5000, absint($settings['duration_ms']))) : $defaults['duration_ms'];
    $out['stagger_ms']  = isset($settings['stagger_ms'])  ? max(0, min(2000, absint($settings['stagger_ms'])))  : $defaults['stagger_ms'];

    $trigger = isset($settings['trigger']) ? (string) $settings['trigger'] : $defaults['trigger'];
    $out['trigger'] = in_array($trigger, ['on_scroll', 'on_load'], true) ? $trigger : $defaults['trigger'];

    if ($out['display_mode'] === 'ticker') {
        $out['animation'] = 'none';
    }

    return $out;
}

function seljev_info_tip(string $text): string
{
    return '<span class="svf-info-tip" tabindex="0" aria-label="' . esc_attr($text) . '">'
        . '<span aria-hidden="true">i</span>'
        . '<span class="svf-info-tip__bubble" role="tooltip">' . esc_html($text) . '</span>'
        . '</span>';
}

function seljev_get_animation_options(): array
{
    return [
        'none'        => __('None', 'seljevisitorsflags'),
        'fade'        => __('Fade in', 'seljevisitorsflags'),
        'slide-left'  => __('Fly in from left', 'seljevisitorsflags'),
        'slide-right' => __('Fly in from right', 'seljevisitorsflags'),
        'slide-up'    => __('Fly in from bottom', 'seljevisitorsflags'),
        'slide-down'  => __('Fly in from top', 'seljevisitorsflags'),
        'zoom'        => __('Zoom in', 'seljevisitorsflags'),
    ];
}
