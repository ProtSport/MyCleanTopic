<?php
/**
 * Plugin Name: B Contact Form
 * Plugin URI: https://example.com/b-contact-form
 * Description: Advanced contact form plugin with visual designer and comprehensive admin panel
 * Version: 1.0.0
 * Author: ...
 * License: GPL v2 or later
 * Text Domain: b-contact-form
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BCF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BCF_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('BCF_VERSION', '1.0.0');

/**
 * Main plugin class
 */
class BContactForm {
    
    /**
     * Plugin instance
     */
    private static $instance = null;
    
    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        // register_uninstall_hook(__FILE__, array('BContactForm', 'uninstall'));
        
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'add_plugin_action_links'));
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-messages.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-database.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-admin.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-email-manager.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-email-manager-page.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-email-template.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-validator.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-shortcode.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-blacklist.php';
        // require_once BCF_PLUGIN_PATH . 'includes/class-bcf-security.php';
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        BCF_Database::create_tables();
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Plugin uninstall - delete all data
     */
    // public static function uninstall() {
    //     global $wpdb;
        
    //     // Unschedule cleanup events
    //     $timestamp = wp_next_scheduled('bcf_cleanup_logs');
    //     if ($timestamp) {
    //         wp_unschedule_event($timestamp, 'bcf_cleanup_logs');
    //     }
        
    //     // Drop all plugin tables
    //     $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}bcf_forms");
    //     $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}bcf_submissions");
    //     $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}bcf_email_settings");
    //     $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}bcf_blacklist");
        
    //     // Clear rewrite rules
    //     flush_rewrite_rules();
        
    //     // Delete plugin options
    //     delete_option('bcf_version');
    //     delete_option('bcf_db_version');
    // }
    
    /**
     * Initialize plugin
     */
    public function init() {
        BCF_Database::update_table_structure();
        
        // Initialize classes
        new BCF_Admin();
        new BCF_Shortcode();
        new BCF_Email_Template();
        new BCF_Blacklist();
        
        load_plugin_textdomain('b-contact-form', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    

    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_frontend_scripts() {
        wp_enqueue_script('bcf-frontend', BCF_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), BCF_VERSION, true);
        wp_enqueue_style('bcf-frontend', BCF_PLUGIN_URL . 'assets/css/frontend.css', array(), BCF_VERSION);
        
        // Localize script with default messages
        // Form-specific messages will be loaded dynamically via AJAX
        wp_localize_script('bcf-frontend', 'bcf_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bcf_nonce'),
            'messages' => $this->get_localized_messages()
        ));
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ((is_string($hook) && strpos($hook, 'b-contact-form') !== false) || (isset($_GET['page']) && $_GET['page'] === 'bcf-edit-form')) {
            wp_enqueue_script('bcf-admin', BCF_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), BCF_VERSION, true);
            wp_enqueue_style('bcf-admin', BCF_PLUGIN_URL . 'assets/css/admin.css', array(), BCF_VERSION);
    
            wp_enqueue_media();
    
            wp_localize_script('bcf-admin', 'bcf_admin', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('bcf_admin_nonce'),
                'messages' => $this->get_admin_messages()
            ));
        }
    }
    
    /**
     * Get localized messages with custom overrides
     */
    private function get_localized_messages($form_id = null) {
        return BCF_Messages::get_localized_messages($form_id);
    }
    
    /**
     * Get admin messages (includes both customizable and admin-only messages)
     */
    private function get_admin_messages() {
        $messages = BCF_Messages::get_localized_messages();
        
        // Add admin-only messages that are not customizable
        $messages['form_title_required'] = __('Form title is required!', 'b-contact-form');
        $messages['form_structure_required'] = __('Form structure cannot be empty!', 'b-contact-form');
        
        // Email Manager messages
        $messages['loading'] = __('Loading...', 'b-contact-form');
        $messages['error'] = __('Error loading submission details.', 'b-contact-form');
        
        return $messages;
    }
    
    /**
     * Add plugin action links (Settings)
     */
    public function add_plugin_action_links($links) {
        $settings_link = '<a href="' . admin_url('admin.php?page=b-contact-form') . '">' . __('Settings', 'b-contact-form') . '</a>';
        array_unshift($links, $settings_link);

        return $links;
    }
}

// Initialize plugin
function bcf_init() {
    return BContactForm::get_instance();
}

// Plugin activation hook
function bcf_activate() {
    // Messages are now stored per form, no global initialization needed
}

register_activation_hook(__FILE__, 'bcf_activate');

// Start the plugin
bcf_init();