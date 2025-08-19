<?php
/**
 * Forms list management class
 * Responsible for displaying forms list with pagination
 */

if (!defined('ABSPATH')) {
    exit;
}

// Load required dependencies
require_once BCF_PLUGIN_PATH . 'includes/interfaces/interface-bcf-renderable.php';
require_once BCF_PLUGIN_PATH . 'includes/abstracts/abstract-bcf-admin-page.php';

class BCF_Forms_List extends BCF_Abstract_Admin_Page {
    
    private $per_page = 5;
    private $current_page;
    private $total_forms;
    private $total_pages;
    private $forms;
    
    protected function init() {
        $this->set_page_title(__('Forms', 'b-contact-form'));
        $this->init_pagination();
        $this->load_forms();
    }
    
    /**
     * Initialize pagination settings
     */
    private function init_pagination() {
        $this->current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $this->total_forms = BCF_Database::get_forms_count();
        $this->total_pages = ceil($this->total_forms / $this->per_page);
    }
    
    /**
     * Load forms data with pagination
     */
    private function load_forms() {
        $offset = ($this->current_page - 1) * $this->per_page;
        $this->forms = BCF_Database::get_forms($this->per_page, $offset);
    }
    
    /**
     * Get page content
     */
    protected function get_content() {
        ob_start();
        
        if (empty($this->forms)) {
            $this->render_empty_state();
        } else {
            $this->render_forms_table();
            
            if ($this->total_pages > 1) {
                $this->render_pagination();
            }
        }
        
        return ob_get_clean();
    }
    
    /**
     * Render header actions
     */
    protected function render_header_actions() {
        echo '<a href="' . admin_url('admin.php?page=bcf-add-form') . '" class="page-title-action">';
        echo __('Add New', 'b-contact-form');
        echo '</a>';
    }
    
    /**
     * Render empty state when no forms exist
     */
    private function render_empty_state() {
        echo '<div class="notice notice-info">';
        echo '<p>' . __('No forms found. Create your first form!', 'b-contact-form') . '</p>';
        echo '</div>';
    }
    
    /**
     * Render forms table with header and data rows
     */
    private function render_forms_table() {
        echo '<div class="bcf-forms-grid">';
        
        $this->render_table_header();
        
        foreach ($this->forms as $form) {
            $this->renderer->render_form_card($form);
        }
        
        echo '</div>';
    }
    
    /**
     * Render table header row
     */
    private function render_table_header() {
        echo '<div class="bcf-form-header-row">';
        echo '<div class="bcf-form-title-header">' . __('Name', 'b-contact-form') . '</div>';
        echo '<div class="bcf-form-shortcode-header">' . __('Shortcode', 'b-contact-form') . '</div>';
        echo '<div class="bcf-form-date-header">' . __('Date Created', 'b-contact-form') . '</div>';
        echo '<div class="bcf-form-actions-header">' . __('Actions', 'b-contact-form') . '</div>';
        echo '</div>';
    }
    
    /**
     * Render pagination
     */
    private function render_pagination() {
        $this->renderer->render_pagination(
            $this->current_page,
            $this->total_pages,
            $this->total_forms
        );
    }
    
    /**
     * Get current pagination data
     */
    public function get_pagination_data() {
        return array(
            'current_page' => $this->current_page,
            'total_pages' => $this->total_pages,
            'total_forms' => $this->total_forms,
            'per_page' => $this->per_page
        );
    }
    
    /**
     * Set forms per page
     */
    public function set_per_page($per_page) {
        $this->per_page = max(1, intval($per_page));
        $this->init_pagination();
        $this->load_forms();
    }
    
    /**
     * Get forms data
     */
    public function get_forms() {
        return $this->forms;
    }
}