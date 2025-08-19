<?php
/**
 * Abstract admin page class
 * Base class for all admin pages with common functionality
 */

if (!defined('ABSPATH')) {
    exit;
}

abstract class BCF_Abstract_Admin_Page implements BCF_Renderable {
    
    /**
     * Page title
     */
    protected $page_title;
    
    /**
     * Admin renderer instance
     */
    protected $renderer;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->renderer = new BCF_Admin_Renderer();
        $this->init();
    }
    
    /**
     * Initialize the page - to be implemented by child classes
     */
    abstract protected function init();
    
    /**
     * Get page content - to be implemented by child classes
     */
    abstract protected function get_content();
    
    /**
     * Render the page
     */
    public function render() {
        echo '<div class="wrap">';
        $this->render_header();
        $this->render_content();
        echo '</div>';
    }
    
    /**
     * Render page header
     */
    protected function render_header() {
        if ($this->page_title) {
            echo '<h1 class="wp-heading-inline">' . esc_html($this->page_title) . '</h1>';
        }
        
        $this->render_header_actions();
        echo '<hr class="wp-header-end">';
    }
    
    /**
     * Render header actions (can be overridden)
     */
    protected function render_header_actions() {
        // Override in child classes if needed
    }
    
    /**
     * Render page content
     */
    protected function render_content() {
        echo $this->get_content();
    }
    
    /**
     * Set page title
     */
    public function set_page_title($title) {
        $this->page_title = $title;
    }
    
    /**
     * Get page title
     */
    public function get_page_title() {
        return $this->page_title;
    }
    
    /**
     * Render notice/message
     */
    protected function render_notice($message, $type = 'info') {
        $this->renderer->render_notice($message, $type);
    }
    
    /**
     * Check user capabilities
     */
    protected function check_capabilities($capability = 'manage_options') {
        if (!current_user_can($capability)) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'b-contact-form'));
        }
    }
}