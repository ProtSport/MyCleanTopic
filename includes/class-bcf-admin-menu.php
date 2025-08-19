<?php
/**
 * Admin menu management class
 * Responsible for creating and managing WordPress admin menu items
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Admin_Menu {
    
    /**
     * Menu capability required
     */
    private $capability = 'manage_options';
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
    }
    
    /**
     * Add admin menu items
     */
    public function add_admin_menu() {
        // Main menu page
        add_menu_page(
            __('B Contact Form', 'b-contact-form'),
            __('B Contact Forms', 'b-contact-form'),
            $this->capability,
            'b-contact-form',
            array($this, 'forms_page_callback'),
            'dashicons-email-alt',
            30
        );
        
        // Forms submenu (same as main page)
        add_submenu_page(
            'b-contact-form',
            __('Forms', 'b-contact-form'),
            __('Forms', 'b-contact-form'),
            $this->capability,
            'b-contact-form',
            array($this, 'forms_page_callback')
        );
        
        // Add new form submenu
        add_submenu_page(
            'b-contact-form',
            __('Add New Form', 'b-contact-form'),
            __('Add New Form', 'b-contact-form'),
            $this->capability,
            'bcf-add-form',
            array($this, 'add_form_page_callback')
        );
        
        // Edit form submenu (hidden from menu)
        add_submenu_page(
            'b-contact-form',
            __('Edit Form', 'b-contact-form'),
            __('Edit Form', 'b-contact-form'),
            $this->capability,
            'bcf-edit-form',
            array($this, 'edit_form_page_callback')
        );
        
        // Email Manager submenu
        add_submenu_page(
            'b-contact-form',
            __('Email Manager', 'b-contact-form'),
            __('Email Manager', 'b-contact-form'),
            $this->capability,
            'bcf-email-manager',
            array($this, 'email_manager_page_callback')
        );

        // Email Template submenu
        add_submenu_page(
            'b-contact-form',
            __('Email Template', 'b-contact-form'),
            __('Email Template', 'b-contact-form'),
            $this->capability,
            'bcf-email-template',
            array($this, 'email_template_page_callback')
        );

        // List of all forms submenu
        add_submenu_page(
            'b-contact-form',
            __('List of all forms', 'b-contact-form'),
            __('List of all forms', 'b-contact-form'),
            $this->capability,
            'bcf-list-of-all-forms',
            array($this, 'email_list_of_all_forms_page_callback')
        );

        // List of all forms submenu
        add_submenu_page(
            'b-contact-form',
            __('Blacklist', 'b-contact-form'),
            __('Blacklist', 'b-contact-form'),
            $this->capability,
            'bcf-blacklist',
            array($this, 'blacklist_page_callback')
        );
        
        // Logs submenu
        add_submenu_page(
            'b-contact-form',
            __('Documentation', 'b-contact-form'),
            __('Documentation', 'b-contact-form'),
            $this->capability,
            'bcf-Documentation',
            array($this, 'documentation_page_callback')
        );
    }
    
    /**
     * Forms page callback - delegate to Forms List class
     */
    public function forms_page_callback() {
        $forms_list = new BCF_Forms_List();
        $forms_list->render();
    }
    
    /**
     * Add form page callback - delegate to Form Builder class
     */
    public function add_form_page_callback() {
        $form_builder = new BCF_Form_Builder();
        $form_builder->render_add_form_page();
    }
    
    /**
     * Edit form page callback - delegate to Form Builder class
     */
    public function edit_form_page_callback() {
        $form_builder = new BCF_Form_Builder();
        $form_builder->render_edit_form_page();
    }

    /**
     * Email manager page callback
     */
    public function email_manager_page_callback() {
        $email_manager_page = new BCF_Email_Manager_Page();
        $email_manager_page->render_email_manager_page();
    }
    
    /**
     * Get email settings
     */
    private function get_email_settings() {
        return BCF_Database::get_email_settings();
    }
    
    /**
     * Enqueue email manager assets
     */
    private function enqueue_email_manager_assets() {
        wp_enqueue_style(
            'bcf-email-manager',
            BCF_PLUGIN_URL . 'assets/css/email-manager.css',
            array(),
            BCF_VERSION
        );
        
        wp_enqueue_script(
            'bcf-email-manager',
            BCF_PLUGIN_URL . 'assets/js/email-manager.js',
            array('jquery'),
            BCF_VERSION,
            true
        );
    }
    

    /**
     * Email template page callback
     */
    public function email_template_page_callback() {
        $email_template = new BCF_Email_Template();
        $email_template->render();
    }
    
    /**
     * Email list of all forms page callback
     */
    public function email_list_of_all_forms_page_callback() {
        $email_manager_page = new BCF_Email_Manager_Page();
        $email_manager_page->render();
    }
    
    /**
     * Documentation page callback
     */
    public function documentation_page_callback() {
        $form_builder = new BCF_Form_Builder();
        $form_builder->render_documantation_form_page();
        
    }

    /**
     * Blacklist page callback
     */
    public function blacklist_page_callback() {
        $blacklist = new BCF_Blacklist();
        $blacklist->render_blacklist_page();
    }
}   