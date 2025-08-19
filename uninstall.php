<?php
/**
 * Uninstall script for B Contact Form plugin
 * This file is automatically executed when the plugin is deleted
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Include WordPress database functions
global $wpdb;


$wpdb->query("SET FOREIGN_KEY_CHECKS = 0");
$tables = array(
    $wpdb->prefix . 'bcf_submissions',
    $wpdb->prefix . 'bcf_email_template',
    $wpdb->prefix . 'bcf_forms',
    $wpdb->prefix . 'bcf_blacklist',
    $wpdb->prefix . 'bcf_email_settings'
);

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS $table");
}

$wpdb->query("SET FOREIGN_KEY_CHECKS = 1");

// Clear rewrite rules
flush_rewrite_rules();
