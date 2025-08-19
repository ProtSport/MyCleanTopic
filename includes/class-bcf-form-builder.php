<?php
/**
 * Form builder class
 * Responsible for rendering form creation and editing interface
 */

if (!defined('ABSPATH')) {
    exit;
}

// Load required dependencies
require_once BCF_PLUGIN_PATH . 'includes/interfaces/interface-bcf-renderable.php';
require_once BCF_PLUGIN_PATH . 'includes/abstracts/abstract-bcf-admin-page.php';

class BCF_Form_Builder extends BCF_Abstract_Admin_Page {
    
    /**
     * Current form data
     */
    private $form_data;
    
    /**
     * Initialize the page
     */
    protected function init() {
        // Will be set by specific render methods
    }
    
    /**
     * Render add new form page
     */
    public function render_add_form_page() {
        $this->set_page_title(__('Add New Form', 'b-contact-form'));
        $this->form_data = $this->prepare_form_data(null);
        $this->render();
    }
    
    /**
     * Render edit form page
     */
    public function render_edit_form_page() {
        $form_id = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;
        $form = BCF_Database::get_form($form_id);
        
        if (!$form) {
            $this->set_page_title(__('Edit Form', 'b-contact-form'));
            $this->render_notice(__('Form not found.', 'b-contact-form'), 'error');
            return;
        }
        
        $title = __('Edit Form', 'b-contact-form') . ': ' . esc_html($form['title'] ?? '');
        $this->set_page_title($title);
        $this->form_data = $this->prepare_form_data($form);
        $this->render();
    }
    
    /**
     * Get page content
     */
    protected function get_content() {
        ob_start();
        $this->render_form_builder_interface();
        return ob_get_clean();
    }
    
    /**
     * Render form builder interface
     */
    private function render_form_builder_interface() {
        $this->render_hidden_fields($this->form_data);
        $this->render_builder_interface($this->form_data);
        $this->render_field_popup();
    }
    
    /**
     * Prepare form data with defaults
     */
    private function prepare_form_data($form) {
        $defaults = array(
            'id' => 0,
            'name' => '',
            'title' => '',
            'form_structure' => $this->get_default_form_structure(),
            'email_template' => $this->get_default_email_template(),
            'recipient_email' => get_option('admin_email'),
            'sender_email' => '<wordpress@' . parse_url(home_url(), PHP_URL_HOST) . '>',
            'subject_line' => __('New Contact Form Submission', 'b-contact-form'),
            'additional_headers' => 'Reply-To: [your-email]',
            'redirect_url' => '',
            'action_type' => 'popup',
            'popup_title' => __('Thank You!', 'b-contact-form'),
            'popup_message' => __('Your message has been sent successfully.', 'b-contact-form')
        );
        
        return $form ? array_merge($defaults, $form) : $defaults;
    }
    
    /**
     * Get default form structure
     */
    private function get_default_form_structure() {
        return '<label> [text* your-name] </label>

<label> [email* your-email] </label>

<label> [text* your-subject] </label>

<label> [textarea your-message] </label>

[submit "Send"]';
    }
    
    /**
     * Render hidden fields for form data
     */
    private function render_hidden_fields($form_data) {
        echo '<input type="hidden" id="bcf-form-id" value="' . esc_attr($form_data['id']) . '">';
        echo '<input type="hidden" id="current-field-type" value="">';
        echo '<input type="hidden" id="current-cursor-position" value="">';
    }
    
    /**
     * Render main builder interface
     */
    private function render_builder_interface($form_data) {
        echo '<div id="bcf-form-builder">';
        
        $this->render_form_title_input($form_data);
        $this->render_tabs();
        $this->render_tab_content($form_data);
        
        echo '</div>';
    }
    
    /**
     * Render form title input
     */
    private function render_form_title_input($form_data) {
        echo '<div id="titlewrap">';
        echo '<input type="text" name="post_title" value="' . esc_attr($form_data['title']) . '" ';
        echo 'id="form-title" spellcheck="true" autocomplete="off" ';
        echo 'placeholder="' . esc_attr__('Form name', 'b-contact-form') . '" ';
        echo 'aria-label="' . esc_attr__('Form name', 'b-contact-form') . '">';
        echo '</div>';
    }
    
    /**
     * Render tabs navigation
     */
    private function render_tabs() {
        echo '<div class="bcf-tabs">';
        echo '<div class="bcf-button-tab" data-tab="form">';
        echo '<span>' . __('Form', 'b-contact-form') . '</span>';
        echo '</div>';
        echo '<div class="bcf-button-tab" data-tab="email">';
        echo '<span>' . __('Email', 'b-contact-form') . '</span>';
        echo '</div>';
        echo '<div class="bcf-button-tab" data-tab="messages">';
        echo '<span>' . __('Messages', 'b-contact-form') . '</span>';
        echo '</div>';
        echo '<div class="bcf-button-tab" data-tab="additional">';
        echo '<span>' . __('Additional', 'b-contact-form') . '</span>';
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Render tab content
     */
    private function render_tab_content($form_data) {
        echo '<div class="bcf-content-tabs">';
        
        $this->render_form_tab($form_data);
        $this->render_email_tab();
        $this->render_messages_tab();
        $this->render_additional_tab($form_data);
       
        
        echo '</div>';
        
        $this->render_save_button();
    }
    
    /**
     * Render form building tab
     */
    private function render_form_tab($form_data) {
        echo '<div class="bcf-content-tab" data-tab="form">';
        echo '<div class="bcf-builder-container">';
        
        $this->render_form_sidebar();
        $this->render_form_main_area($form_data);
        
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Render form builder sidebar with field types
     */
    private function render_form_sidebar() {
        echo '<div class="bcf-builder-sidebar">';
        echo '<div class="bcf-field-types">';
        echo '<h3>' . __('Form Fields', 'b-contact-form') . '</h3>';
        echo '<div class="bcf-field-buttons">';
        
        $field_types = $this->get_field_types();
        $field_icons = $this->get_field_icons();
        
        foreach ($field_types as $type => $label) {
            echo '<button type="button" class="bcf-add-field" data-type="' . esc_attr($type) . '">';
            
            // Add icon if available
            if (isset($field_icons[$type])) {
                echo '<img src="' . esc_url($field_icons[$type]) . '" alt="' . esc_attr($label) . '" width="24" height="24" onerror="this.style.display=\'none\'">';
            }
            
            echo '<span>' . esc_html($label) . '</span>';
            echo '</button>';
        }
        
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Get available field types
     */
    private function get_field_types() {
        return array(
            'text' => __('Text Input', 'b-contact-form'),
            'textarea' => __('Textarea', 'b-contact-form'),
            'email' => __('Email', 'b-contact-form'),
            'tel' => __('Phone', 'b-contact-form'),
            'number' => __('Number', 'b-contact-form'),
            'select' => __('Select', 'b-contact-form'),
            'radio' => __('Radio Buttons', 'b-contact-form'),
            'checkbox' => __('Checkboxes', 'b-contact-form'),
            'date' => __('Date Picker', 'b-contact-form'),
            'divider' => __('Divider', 'b-contact-form'),
            'submit' => __('Submit Button', 'b-contact-form'),
        );
    }
    
    /**
     * Get field type icons
     */
    private function get_field_icons() {
        $plugin_url = plugin_dir_url(dirname(__FILE__));
        
        return array(
            'text' => $plugin_url . 'assets/img/bfc_text.svg',
            'textarea' => $plugin_url . 'assets/img/bfc_text_area.svg',
            'email' => $plugin_url . 'assets/img/bfc_email.svg',
            'tel' => $plugin_url . 'assets/img/bfc_phone.svg',
            'number' => $plugin_url . 'assets/img/bfc_number.svg',
            'select' => $plugin_url . 'assets/img/bfc_select.svg',
            'radio' => $plugin_url . 'assets/img/bfc_radio.svg',
            'checkbox' => $plugin_url . 'assets/img/bfc_checkbox.svg',
            'date' => $plugin_url . 'assets/img/bfc_date.svg',
            'divider' => $plugin_url . 'assets/img/bfc_divider.svg',
            'submit' => $plugin_url . 'assets/img/bfc_submit.svg',
        );
    }
    
    /**
     * Render main form configuration area
     */
    private function render_form_main_area($form_data) {
        echo '<div class="bcf-builder-main">';
        echo '<div class="bcf-form-config">';
        echo '<h3>' . __('Form Configuration', 'b-contact-form') . '</h3>';
        echo '<div class="bcf-config-editor">';
        
        $form_structure = $this->prepare_form_structure($form_data['form_structure']);
        
        echo '<textarea id="bcf-form-structure" name="bcf-form" cols="100" rows="24" ';
        echo 'class="large-text code" data-config-field="form.body">';
        echo esc_textarea($form_structure);
        echo '</textarea>';
        
        echo '</div>';
        echo '</div>';
        
        
        echo '</div>';
    }
   
    /**
     * Prepare form structure for display
     */
    private function prepare_form_structure($form_structure) {
        $structure = str_replace('\\n', "\n", $form_structure);
        $structure = stripslashes($structure);
        return htmlspecialchars_decode($structure);
    }
    
    /**
     * Render save button
     */
    private function render_save_button() {
        echo '<div class="bcf-form-actions">';
        echo '<button type="button" id="bcf-save-form" class="button button-primary">';
        echo __('Save Form', 'b-contact-form');
        echo '</button>';
        echo '</div>';
    }
    
    /**
     * Render email configuration tab
     */
    private function render_email_tab() {
        echo '<div class="bcf-content-tab" data-tab="email">';
        echo '<div class="bcf-builder-container">';
        
        // Sidebar with available shortcodes
        echo '<div class="bcf-builder-sidebar">';
        echo '<div class="bcf-field-types">';
        echo '<h3>' . __('Available Mail Tags', 'b-contact-form') . '</h3>';
        echo '<p class="bcf-help-text">' . __('You can use these mail tags in the following fields:', 'b-contact-form') . '</p>';
        
        $this->render_available_mail_tags();
        
        echo '</div>';
        echo '</div>';
        
        // Main email configuration area
        echo '<div class="bcf-builder-main">';
        echo '<div class="bcf-email-config">';
        echo '<h3>' . __('Email Settings', 'b-contact-form') . '</h3>';
        
        $this->render_email_fields();
        
        echo '</div>';
        echo '</div>';
        
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Render field configuration popup
     */
    private function render_field_popup() {
        echo '<div id="popupOverlay"></div>';
        echo '<div id="popupWindow" style="display: none;">';
        echo '<div class="popup-inner">';
        
        echo '<div class="popup-header">';
        echo '<h3>' . __('Field Configuration', 'b-contact-form') . '</h3>';
        echo '<div type="button" class="popup-close">';
        echo '<img src="' . esc_url(plugin_dir_url(dirname(__FILE__)) . 'assets/img/close.svg') . '" ';
        echo 'alt="close" width="24" height="24">';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="popup-body"></div>';
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Render available mail tags from form structure
     */
    private function render_available_mail_tags() {
        $mail_tags = $this->extract_mail_tags_from_form();
        
        if (!empty($mail_tags)) {
            echo '<div class="bcf-mail-tags">';
            foreach ($mail_tags as $tag) {
                echo '<div class="bcf-mail-tag" data-tag="[' . esc_attr($tag) . ']">';
                echo '<code>[' . esc_html($tag) . ']</code>';
                echo '</div>';
            }
            echo '</div>';
        } else {
            echo '<p class="bcf-no-tags">' . __('No mail tags available. Add form fields to generate mail tags.', 'b-contact-form') . '</p>';
        }
    }
    
    /**
     * Extract mail tags from current form structure
     */
    private function extract_mail_tags_from_form() {
        if (!isset($this->form_data['form_structure'])) {
            return array();
        }
        
        $form_structure = $this->form_data['form_structure'];
        $tags = array();
        
        // Simple regex to find form field names
        preg_match_all('/\[(?:text|email|tel|number|textarea|select|radio|checkbox|date)\*?\s+([a-zA-Z0-9_-]+)/', $form_structure, $matches);
        
        if (!empty($matches[1])) {
            $tags = array_unique($matches[1]);
            sort($tags);
        }
        
        return $tags;
    }
    
    /**
     * Render email configuration fields
     */
    private function render_email_fields() {
        echo '<div class="bcf-email-fields">';
        
        // Recipient Settings Section
        echo '<div class="bcf-section">';
        echo '<h4>' . __('Recipient Settings', 'b-contact-form') . '</h4>';
        
        // To (Whom) - Enhanced with variable support
        echo '<div class="bcf-field-group bcf-field-with-variables">';
        echo '<label for="recipient-email">' . __('To (Whom)', 'b-contact-form') . '</label>';
        echo '<div class="bcf-input-wrapper">';
        echo '<input type="email" id="recipient-email" name="recipient_email" class="regular-text bcf-variable-field" ';
        echo 'value="' . esc_attr($this->form_data['recipient_email'] ?? get_option('admin_email')) . '" ';
        echo 'placeholder="' . esc_attr__('admin@example.com', 'b-contact-form') . '">';
        echo '</div>';
        echo '<p class="description">' . __('Email address to receive form submissions', 'b-contact-form') . '</p>';
        echo '</div>';
        
        // CC Recipients - Enhanced with variable support
        echo '<div class="bcf-field-group bcf-field-with-variables">';
        echo '<label for="cc-recipients">' . __('CC Recipients', 'b-contact-form') . '</label>';
        echo '<div class="bcf-input-wrapper">';
        echo '<textarea id="cc-recipients" name="cc_recipients" class="regular-text bcf-variable-field" rows="3" ';
        echo 'placeholder="' . esc_attr__('manager@example.com, supervisor@example.com', 'b-contact-form') . '">';
        echo esc_textarea($this->form_data['cc_recipients'] ?? '');
        echo '</textarea>';
        echo '</div>';
        echo '<p class="description">' . __('Additional email addresses to CC (separate multiple emails with commas).', 'b-contact-form') . '</p>';
        echo '</div>';
        
        // From (From whom) - Enhanced
        echo '<div class="bcf-field-group bcf-field-with-variables">';
        echo '<label for="sender-email">' . __('From (From whom)', 'b-contact-form') . '</label>';
        echo '<div class="bcf-input-wrapper">';
        echo '<input type="text" id="sender-email" name="sender_email" class="regular-text bcf-variable-field" ';
        echo 'value="' . esc_attr($this->form_data['sender_email'] ?? '') . '" ';
        echo 'placeholder="">';
        echo '</div>';
        echo '<p class="description">' . __('Sender email address (use mail tags like [your-email])', 'b-contact-form') . '</p>';
        echo '</div>';
        
        // Subject - Enhanced with variable support
        echo '<div class="bcf-field-group bcf-field-with-variables">';
        echo '<label for="subject-line">' . __('Subject', 'b-contact-form') . '</label>';
        echo '<div class="bcf-input-wrapper">';
        echo '<input type="text" id="subject-line" name="subject_line" class="regular-text bcf-variable-field" ';
        echo 'value="' . esc_attr($this->form_data['subject_line'] ?? __('New Contact Form Submission', 'b-contact-form')) . '" ';
        echo 'placeholder="' . esc_attr__('Contact Form: [your-subject]', 'b-contact-form') . '">';
        echo '</div>';
        echo '<p class="description">' . __('Email subject line (supports variables and mail tags)', 'b-contact-form') . '</p>';
        echo '</div>';
        
        // Additional headers
        echo '<div class="bcf-field-group">';
        echo '<label for="additional-headers">' . __('Additional Headers', 'b-contact-form') . '</label>';
        echo '<textarea id="additional-headers" name="additional_headers" class="large-text bcf-variable-field" rows="4" ';
        echo 'placeholder="' . esc_attr__('Reply-To: [your-email]', 'b-contact-form') . '">';
        echo esc_textarea($this->form_data['additional_headers'] ?? 'Reply-To: [your-email]');
        echo '</textarea>';
        echo '<p class="description">' . __('Additional email headers (one per line, supports variables)', 'b-contact-form') . '</p>';
        echo '</div>';
        
        echo '</div>'; // End recipient settings section
        
        // Email Template Configuration Section
        echo '<div class="bcf-section">';
        echo '<h4>' . __('Message Body (HTML Editor)', 'b-contact-form') . '</h4>';
        // Rich Text Editor Toolbar
        echo '<div class="bcf-editor-toolbar">';
        echo '<div class="bcf-format-buttons">';
        echo '<button type="button" class="bcf-format-btn" data-command="bold" title="' . esc_attr__('Bold', 'b-contact-form') . '"><strong>B</strong></button>';
        echo '<button type="button" class="bcf-format-btn" data-command="italic" title="' . esc_attr__('Italic', 'b-contact-form') . '"><em>I</em></button>';
        echo '<button type="button" class="bcf-format-btn" data-command="underline" title="' . esc_attr__('Underline', 'b-contact-form') . '"><u>U</u></button>';
        echo '<span class="bcf-separator">|</span>';
        echo '<button type="button" class="bcf-format-btn" data-command="formatBlock" data-value="h2" title="' . esc_attr__('Heading 2', 'b-contact-form') . '">H2</button>';
        echo '<button type="button" class="bcf-format-btn" data-command="formatBlock" data-value="h3" title="' . esc_attr__('Heading 3', 'b-contact-form') . '">H3</button>';
        echo '<button type="button" class="bcf-format-btn" data-command="formatBlock" data-value="p" title="' . esc_attr__('Paragraph', 'b-contact-form') . '">P</button>';
        echo '</div>';
        echo '</div>';
        
        // Rich Text Editor
        echo '<div class="bcf-field-group">';
       
        echo '<div class="bcf-html-editor-wrapper">';
        echo '<div id="email-template-editor" class="bcf-html-editor" contenteditable="true">';
        
        // Load existing content or default template
        $template_content = $this->form_data['email_template'] ?? $this->get_default_email_template();
        echo wp_kses_post($template_content);
        
        echo '</div>';
        echo '<textarea id="email-template" name="email_template" class="bcf-hidden-textarea" style="display: none;">';
        echo esc_textarea($template_content);
        echo '</textarea>';
        echo '</div>';
        echo '</div>';
        echo '</div>'; // End email template section
        echo '</div>';
    }
    
    /**
     * Render messages configuration tab
     */
    private function render_messages_tab() {
        echo '<div class="bcf-content-tab" data-tab="messages">';
        echo '<div class="bcf-builder-container">';
        
        // Main messages configuration area
        echo '<div class="bcf-builder-main" style="width: 100%;">';
        echo '<div class="bcf-messages-config">';
        echo '<h3>' . __('Error Messages Settings', 'b-contact-form') . '</h3>';
        //echo '<p class="description">' . __('Customize error messages displayed to users. These messages support multiple languages if you are using a translation plugin.', 'b-contact-form') . '</p>';
        
        $this->render_message_fields();
        
        echo '</div>';
        echo '</div>';
        
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Render message configuration fields
     */
    private function render_message_fields() {
        $messages = BCF_Messages::get_default_messages();
        $form_id = $this->form_data['id'] ?? 0;
        
        // Get form-specific messages or fall back to defaults
        if ($form_id > 0) {
            $saved_messages = BCF_Messages::get_form_messages($form_id);
        }
        
        foreach ($messages as $key => $message_data) {
            $current_value = isset($saved_messages[$key]) ? $saved_messages[$key] : $message_data['default'];
            
            echo '<div class="bcf-field-group">';
            echo '<label for="message-' . esc_attr($key) . '">' . esc_html($message_data['label']) . '</label>';
            echo '<input type="text" id="message-' . esc_attr($key) . '" name="messages[' . esc_attr($key) . ']" ';
            echo 'value="' . esc_attr($current_value) . '" class="large-text">';
            if (!empty($message_data['description'])) {
                echo '<p class="description">' . esc_html($message_data['description']) . '</p>';
            }
            echo '</div>';
        }
        

    }
    
    /**
     * Render additional settings tab
     */
    private function render_additional_tab($form_data) {
        echo '<div class="bcf-content-tab" data-tab="additional">';
        echo '<div class="bcf-builder-container">';
        
        // Main additional configuration area
        echo '<div class="bcf-builder-main" style="width: 100%;">';
        echo '<div class="bcf-additional-config">';
        echo '<h3>' . __('Post-Submission Actions', 'b-contact-form') . '</h3>';
        echo '<p class="description">' . __('Configure what happens after a user submits the form.', 'b-contact-form') . '</p>';
        
        $this->render_action_type_selection($form_data);
        $this->render_popup_settings($form_data);
        $this->render_redirect_settings($form_data);
        $this->render_none_settings($form_data);
        
        echo '</div>';
        echo '</div>';
        
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render action type selection
     */
    private function render_action_type_selection($form_data) {
        $action_type = $form_data['action_type'] ?? 'popup';
        
        echo '<div class="bcf-field-group">';
        echo '<label for="action-type" class="bcf-field-label">' . __('Choose Action Type', 'b-contact-form') . '</label>';
        echo '<select id="action-type" name="action_type" class="bcf-action-type-select">';
        echo '<option value="popup"' . selected($action_type, 'popup', false) . '>' . __('Thank You Popup', 'b-contact-form') . '</option>';
        echo '<option value="redirect"' . selected($action_type, 'redirect', false) . '>' . __('Page Redirect', 'b-contact-form') . '</option>';
        echo '<option value="none"' . selected($action_type, 'none', false) . '>' . __('None', 'b-contact-form') . '</option>';
        echo '</select>';
        echo '<p class="description">' . __('Select how to respond after form submission.', 'b-contact-form') . '</p>';
        echo '</div>';
    }
    
    /**
     * Render popup settings
     */
    private function render_popup_settings($form_data) {
        $popup_title = $form_data['popup_title'] ?? __('Thank You!', 'b-contact-form');
        $popup_message = $form_data['popup_message'] ?? __('Your message has been sent successfully.', 'b-contact-form');
        
        echo '<div class="bcf-popup-settings" style="display: ' . (($form_data['action_type'] ?? 'popup') === 'popup' ? 'block' : 'none') . ';">';
        echo '<h4>' . __('Popup Settings', 'b-contact-form') . '</h4>';
        
        // Popup Title
        echo '<div class="bcf-field-group">';
        echo '<label for="popup-title" class="bcf-field-label">' . __('Popup Title', 'b-contact-form') . '</label>';
        echo '<input type="text" id="popup-title" name="popup_title" value="' . esc_attr($popup_title) . '" class="regular-text" />';
        echo '<p class="description">' . __('Title displayed in the thank you popup.', 'b-contact-form') . '</p>';
        echo '</div>';
        
        // Popup Message
        echo '<div class="bcf-field-group">';
        echo '<label for="popup-message" class="bcf-field-label">' . __('Popup Message', 'b-contact-form') . '</label>';
        echo '<textarea id="popup-message" name="popup_message" rows="4" class="large-text">' . esc_textarea($popup_message) . '</textarea>';
        echo '<p class="description">' . __('Message displayed in the thank you popup.', 'b-contact-form') . '</p>';
        echo '</div>';
        
        echo '</div>';
    }
    
    /**
     * Render redirect settings
     */
    private function render_redirect_settings($form_data) {
        $redirect_url = $form_data['redirect_url'] ?? '';
        
        echo '<div class="bcf-redirect-settings" style="display: ' . (($form_data['action_type'] ?? 'popup') === 'redirect' ? 'block' : 'none') . ';">';
        echo '<h4>' . __('Redirect Settings', 'b-contact-form') . '</h4>';
        
        // Redirect URL
        echo '<div class="bcf-field-group">';
        echo '<label for="redirect-url" class="bcf-field-label">' . __('Redirect URL', 'b-contact-form') . '</label>';
        echo '<input type="url" id="redirect-url" name="redirect_url" value="' . esc_attr($redirect_url) . '" class="regular-text" />';
        echo '<p class="description">' . __('URL to redirect users after successful form submission. Leave empty to stay on the same page.', 'b-contact-form') . '</p>';
        echo '</div>';
        
        echo '</div>';
    }

    /**
     * Render none settings
     */
    private function render_none_settings($form_data) {
        echo '<div class="bcf-none-settings" style="display: ' . (($form_data['action_type'] ?? 'popup') === 'none' ? 'block' : 'none') . ';">';
        echo '<h4>' . __('None Settings', 'b-contact-form') . '</h4>';
        echo '<p class="description">' . __('No action will be taken after form submission.', 'b-contact-form') . '</p>';
        echo '</div>';
    }
    

    
    /**
     * Get default email template
     */
    private function get_default_email_template() {
        return BCF_Email_Manager::get_default_template();
    }

    public function render_documantation_form_page(){
        echo '<div class="wrap">';
        echo '<h1>' . __('Documentation', 'b-contact-form') . '</h1>';
        echo '<div class="bcf-builder-container">';
        echo '<div class="bcf-builder-main">';
        echo '<div class="bcf-group-doc">JavaScript Events</div>';
        echo '<div class="method-wrapp">';
        echo '<span class="method-name"><strong>bcf_submit</strong> - </span>';
        echo '<span class="method-description">Triggered when the form is submitted.</span>';
        echo '<div class="method-code">';
        echo '<code>document.addEventListener("bcf_submit", function(event) {});</code>';
        echo '</div>';
        echo '</div>';
        echo '<div class="method-wrapp">';
        echo '<span class="method-name"><strong>bcf_mailsent</strong> - </span>';
        echo '<span class="method-description">Triggered when the form is submitted successfully.</span>';
        echo '<div class="method-code">';
        echo '<code>document.addEventListener("bcf_mailsent", function(event) {});</code>';
        echo '</div>';
        echo '</div>';
        echo '<div class="method-wrapp">';
        echo '<span class="method-name"><strong>bcf_mailfailed</strong> - </span>';
        echo '<span class="method-description">Triggered when the form is submitted failed.</span>';
        echo '<div class="method-code">';
        echo '<code>document.addEventListener("bcf_mailfailed", function(event) {});</code>';
        echo '</div>';
        echo '</div>';

        echo '<div class="bcf-group-doc">PHP Filters/Actions</div>';
        echo '<div class="method-wrapp">';
        echo '<span class="method-name"><strong>bcf_before_send_mail</strong> - </span>';
        echo '<span class="method-description">Triggered when the form is submitted.</span>';
        echo '<div class="method-code">';
        echo '<code>add_filter("bcf_before_send_mail", "modify_email_data", 10, 4);</code>';
        echo '</div>';
        echo '</div>';
        echo '<div class="method-wrapp">';
        echo '<span class="method-name"><strong>bcf_before_send_mail</strong> - </span>';
        echo '<span class="method-description">Triggered when the form is submitted successfully.</span>';
        echo '<div class="method-code">';
        echo '<code>add_action("bcf_after_send_mail", "modify_email_data", 10, 5);</code>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
}