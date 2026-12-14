<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('seljev_selected_countries');
delete_option('seljev_display_settings');
delete_transient('seljev_show_welcome');
delete_transient('seljev_activation_redirect');
