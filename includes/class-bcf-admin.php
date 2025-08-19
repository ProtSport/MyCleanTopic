<?php
/**
 * Main admin management class
 * Coordinates all admin functionality using dependency injection
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Admin {
    
    private $menu_manager;
    private $ajax_handler;
    
    /**
     * Constructor - initialize all admin components
     */
    public function __construct() {
        $this->init_dependencies();
        $this->init_components();
    }
    
    /**
     * Initialize dependencies and load required files
     */
    private function init_dependencies() {
        // Load all admin component classes
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-admin-menu.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-forms-list.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-admin-renderer.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-form-builder.php';
        require_once BCF_PLUGIN_PATH . 'includes/class-bcf-ajax-handler.php';
    }
    
    /**
     * Initialize admin components
     */
    private function init_components() {
        $this->menu_manager = new BCF_Admin_Menu();
        $this->ajax_handler = new BCF_AJAX_Handler();
    }
    
    /**
     * Get menu manager instance
     */
    public function get_menu_manager() {
        return $this->menu_manager;
    }
    
    /**
     * Get AJAX handler instance
     */
    public function get_ajax_handler() {
        return $this->ajax_handler;
    }
    
    /**
     * Static method to create admin renderer
     */
    public static function create_renderer() {
        return new BCF_Admin_Renderer();
    }
    
    /**
     * Static method to create forms list
     */
    public static function create_forms_list() {
        return new BCF_Forms_List();
    }
    
    /**
     * Static method to create form builder
     */
    public static function create_form_builder() {
        return new BCF_Form_Builder();
    }
}