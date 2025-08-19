<?php
/**
 * AJAX handler class
 * Responsible for handling all AJAX requests
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_AJAX_Handler {
    
    /**
     * Constructor - register AJAX actions
     */
    public function __construct() {
        $this->register_ajax_actions();
    }
    
    /**
     * Register all AJAX actions
     */
    private function register_ajax_actions() {
        // Form management AJAX actions
        add_action('wp_ajax_bcf_save_form', array($this, 'save_form'));
        add_action('wp_ajax_bcf_delete_form', array($this, 'delete_form'));
        add_action('wp_ajax_bcf_duplicate_form', array($this, 'duplicate_form'));
        add_action('wp_ajax_bcf_get_form', array($this, 'get_form'));

        
        // Frontend AJAX actions
        
        // Field configuration AJAX actions
        add_action('wp_ajax_bcf_edit_field_form', array($this, 'edit_field_form'));
        
        // Email Manager AJAX actions
        add_action('wp_ajax_bcf_get_submission_details', array($this, 'get_submission_details'));
        add_action('wp_ajax_bcf_resend_email', array($this, 'resend_email'));
        
        // Email Settings AJAX actions
        add_action('wp_ajax_bcf_save_email_settings', array($this, 'save_email_settings'));
        add_action('wp_ajax_bcf_send_test_email', array($this, 'send_test_email'));
    }
    
    /**
     * Handle form save AJAX request
     */
    public function save_form() {
        $this->verify_ajax_request();
        
        try {
            $form_data = $this->sanitize_form_data($_POST);
            
            // Validate email settings before saving
            $validation_errors = BCF_Email_Manager::validate_email_settings($form_data);
            if (!empty($validation_errors)) {
                wp_send_json_error(array(
                    'message' => __('Please fix the following errors:', 'b-contact-form'),
                    'errors' => $validation_errors
                ));
                return;
            }
            
            // Add messages to form data if provided
            if (isset($_POST['messages']) && is_array($_POST['messages'])) {
                $form_data['messages'] = $_POST['messages'];
            }
            
            $form_id = BCF_Database::save_form($form_data);
            if ($form_id) {
                // Get active tab from POST data or default to 'form'
                $active_tab = isset($_POST['active_tab']) ? sanitize_text_field($_POST['active_tab']) : 'form';
                
                // Debug: log the active tab value
                error_log('BCF Active Tab: ' . $active_tab);
                
                // Build redirect URL with active tab
                $redirect_url = admin_url('admin.php?page=bcf-edit-form&form_id=' . $form_id . '&active-tab=' . $active_tab);
                
                wp_send_json_success(array(
                    'form_id' => $form_id,
                    'message' => __('Form saved successfully!', 'b-contact-form'),
                    'redirect_url' => $redirect_url
                ));
            } else {
                wp_send_json_error(__('Error saving form.', 'b-contact-form'));
            }
            
        } catch (Exception $e) {
            error_log('BCF Form Save Error: ' . $e->getMessage());
            wp_send_json_error(__('An unexpected error occurred while saving the form.', 'b-contact-form'));
        }
    }
    
    /**
     * Handle form delete AJAX request
     */
    public function delete_form() {
        $this->verify_ajax_request();
        
        try {
            $form_id = intval($_POST['form_id']);
            if (!$form_id) {
                wp_send_json_error(__('Invalid form ID.', 'b-contact-form'));
            }

            $form = BCF_Database::get_form($form_id);
            if (!$form) {
                wp_send_json_error(__('Form not found.', 'b-contact-form'));
            }
            
            $result = BCF_Database::delete_form($form_id);
            if ($result !== false) {
                wp_send_json_success(array(
                    'message' => sprintf(
                        __('Form "%s" deleted successfully!', 'b-contact-form'),
                        $form['title']
                    )
                ));
            } else {
                wp_send_json_error(__('Error deleting form. Please try again.', 'b-contact-form'));
            }
            
        } catch (Exception $e) {
            error_log('BCF Form Delete Error: ' . $e->getMessage());
            wp_send_json_error(__('An unexpected error occurred while deleting the form.', 'b-contact-form'));
        }
    }
    
    /**
     * Handle duplicate form AJAX request
     */
    public function duplicate_form() {
        $this->verify_ajax_request();
        
        try {
            $form_id = intval($_POST['form_id']);
            if (!$form_id) {
                wp_send_json_error(__('Invalid form ID.', 'b-contact-form'));
            }
            
            // Get original form
            $original_form = BCF_Database::get_form($form_id);
            if (!$original_form) {
                wp_send_json_error(__('Form not found.', 'b-contact-form'));
            }
            
            // Duplicate the form
            $duplicated_form_id = BCF_Database::duplicate_form($form_id);
            if ($duplicated_form_id) {
                wp_send_json_success(array(
                    'message' => sprintf(
                        __('Form "%s" duplicated successfully!', 'b-contact-form'),
                        $original_form['title']
                    ),
                    'form_id' => $duplicated_form_id,
                    'redirect_url' => admin_url('admin.php?page=b-contact-form')
                ));
            } else {
                wp_send_json_error(__('Error duplicating form. Please try again.', 'b-contact-form'));
            }
            
        } catch (Exception $e) {
            error_log('BCF Form Duplicate Error: ' . $e->getMessage());
            wp_send_json_error(__('An unexpected error occurred while duplicating the form.', 'b-contact-form'));
        }
    }
    
    /**
     * Handle get form AJAX request
     */
    public function get_form() {
        $this->verify_ajax_request();
        
        try {
            $form_id = intval($_POST['form_id']);
            if (!$form_id) {
                wp_send_json_error(__('Invalid form ID.', 'b-contact-form'));
            }
            
            $form = BCF_Database::get_form($form_id);
            if ($form) {
                wp_send_json_success($form);
            } else {
                wp_send_json_error(__('Form not found.', 'b-contact-form'));
            }
            
        } catch (Exception $e) {
            error_log('BCF Get Form Error: ' . $e->getMessage());
            wp_send_json_error(__('An unexpected error occurred while retrieving the form.', 'b-contact-form'));
        }
    }
    

    

    
    /**
     * Handle edit field form AJAX request
     */
    public function edit_field_form() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Access denied', 'b-contact-form'));
        }
        
        try {
            $template_path = $this->get_field_template_path();
            
            if (!file_exists($template_path)) {
                wp_send_json_error(__('Template file not found.', 'b-contact-form'));
            }
            
            ob_start();
            include $template_path;
            $template_content = ob_get_clean();
            
            wp_send_json_success(array(
                'template' => $template_content
            ));
            
        } catch (Exception $e) {
            error_log('BCF Edit Field Form Error: ' . $e->getMessage());
            wp_send_json_error(__('An unexpected error occurred while loading the field template.', 'b-contact-form'));
        }
    }
    
    /**
     * Verify AJAX request security
     */
    private function verify_ajax_request() {
        // Verify nonce
        if (!check_ajax_referer('bcf_admin_nonce', 'nonce', false)) {
            wp_send_json_error(__('Security check failed.', 'b-contact-form'));
        }
        
        // Verify user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied.', 'b-contact-form'));
        }
    }
    
    /**
     * Sanitize form data from POST request
     */
    private function sanitize_form_data($post_data) {
        return array(
            'id' => intval($post_data['form_id'] ?? 0),
            'name' => sanitize_text_field($post_data['name'] ?? ''),
            'title' => sanitize_text_field($post_data['title'] ?? ''),
            'form_structure' => $this->sanitize_form_structure($post_data['form_structure'] ?? ''),
            'email_template' => wp_kses_post($post_data['email_template'] ?? ''),
            'recipient_email' => sanitize_email($post_data['recipient_email'] ?? ''),
            'cc_recipients' => sanitize_textarea_field($post_data['cc_recipients'] ?? ''),
            'sender_email' => $this->sanitize_sender_email($post_data['sender_email'] ?? ''),
            'subject_line' => sanitize_text_field($post_data['subject_line'] ?? ''),
            'additional_headers' => sanitize_textarea_field($post_data['additional_headers'] ?? ''),
            'redirect_url' => esc_url_raw($post_data['redirect_url'] ?? ''),
            'action_type' => sanitize_text_field($post_data['action_type'] ?? 'popup'),
            'popup_title' => sanitize_text_field($post_data['popup_title'] ?? ''),
            'popup_message' => sanitize_textarea_field($post_data['popup_message'] ?? '')
        );
    }
    
    /**
     * Sanitize form structure while preserving necessary HTML
     */
    private function sanitize_form_structure($form_structure) {
        $structure = stripslashes($form_structure);
        $allowed_tags = array(
            'label' => array(),
            'span' => array('class' => array()),
            'div' => array('class' => array()),
            'br' => array(),
            'hr' => array()
        );
        
        return wp_kses($structure, $allowed_tags);
    }
    
    /**
     * Get field template file path
     */
    private function get_field_template_path() {
        return dirname(plugin_dir_path(__FILE__)) . '/templates/field-popup-template.php';
    }
    
    /**
     * Log AJAX errors for debugging
     */
    private function log_error($message, $context = array()) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('BCF AJAX Error: ' . $message . ' Context: ' . print_r($context, true));
        }
    }


    
    /**
     * Sanitize sender email field to allow "Name <email@domain.com>" format
     *
     * @param string $sender_email
     * @return string
     */
    private function sanitize_sender_email($sender_email) {
        $sender_email = preg_replace('/[^\w\s@.\-<>]/', '', $sender_email);
        return trim($sender_email);
    }
    
    /**
     * Get submission details for Email Manager
     */
    public function get_submission_details() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'bcf_submission_details')) {
            wp_send_json_error(__('Security check failed', 'b-contact-form'));
            return;
        }
        
        // Check user capability
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions', 'b-contact-form'));
            return;
        }
        
        $submission_id = intval($_POST['submission_id']);
        if (!$submission_id) {
            wp_send_json_error(__('Invalid submission ID', 'b-contact-form'));
            return;
        }
        
        $submission = BCF_Database::get_submission($submission_id);
        if (!$submission) {
            wp_send_json_error(__('Submission not found', 'b-contact-form'));
            return;
        }
        
        $html = $this->render_submission_details($submission);
        wp_send_json_success($html);
    }
    

    
    /**
     * Render submission details HTML
     */
    private function render_submission_details($submission) {
        ob_start();
        
        echo '<div class="submission-details">';
        
        // Basic info
        echo '<h4>' . __('Basic Information', 'b-contact-form') . '</h4>';
        echo '<table class="form-table">';
        echo '<tr><th>' . __('Submission ID', 'b-contact-form') . '</th><td>' . esc_html($submission['id']) . '</td></tr>';
        echo '<tr><th>' . __('Form', 'b-contact-form') . '</th><td>' . esc_html($submission['form_title'] ?: $submission['form_name']) . '</td></tr>';
        echo '<tr><th>' . __('Date & Time', 'b-contact-form') . '</th><td>' . esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($submission['submission_time']))) . '</td></tr>';
        echo '<tr><th>' . __('IP Address', 'b-contact-form') . '</th><td>' . esc_html($submission['ip_address']) . '</td></tr>';
        echo '<tr><th>' . __('User Agent', 'b-contact-form') . '</th><td>' . esc_html($submission['user_agent']) . '</td></tr>';
        echo '</table>';
        
        // Form data
        echo '<h4>' . __('Form Data', 'b-contact-form') . '</h4>';
        $form_data = json_decode($submission['form_data'], true);
        
        if ($form_data && !empty($form_data)) {
            echo '<table class="form-table">';
            foreach ($form_data as $key => $value) {
                echo '<tr>';
                echo '<th>' . esc_html($key) . '</th>';
                echo '<td>';
                if (is_array($value)) {
                    echo esc_html(implode(', ', $value));
                } else {
                    echo nl2br(esc_html($value));
                }
                echo '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p><em>' . __('No form data available', 'b-contact-form') . '</em></p>';
        }
        
        echo '</div>';
        
        return ob_get_clean();
    }
    
    /**
     * Handle save email settings AJAX request
     */
    public function save_email_settings() {
        if (!check_ajax_referer('bcf_admin_nonce', 'nonce', false)) {
            wp_send_json_error(__('Security check failed 1.', 'b-contact-form'));
        }
        
        // Verify user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied.', 'b-contact-form'));
        }
        
        try {
            $settings = array(
                'email_method' => sanitize_text_field($_POST['email_method'] ?? 'wp_mail'),
                'priority_method' => sanitize_text_field($_POST['priority_method'] ?? 'smtp-wpmail'),
                'smtp_host' => sanitize_text_field($_POST['smtp_host'] ?? ''),
                'smtp_port' => intval($_POST['smtp_port'] ?? 587),
                'smtp_encryption' => sanitize_text_field($_POST['smtp_encryption'] ?? 'tls'),
                'smtp_username' => sanitize_text_field($_POST['smtp_username'] ?? ''),
                'smtp_password' => $_POST['smtp_password'] ?? '', // Don't sanitize password
                'from_email' => sanitize_email($_POST['from_email'] ?? get_option('admin_email')),
                'from_name' => sanitize_text_field($_POST['from_name'] ?? get_bloginfo('name')),
                'centralized_server_url' => sanitize_url($_POST['centralized_server_url'] ?? ''),
                'centralized_server_api_key' => sanitize_text_field($_POST['centralized_server_api_key'] ?? '')
            );
            
            // Validate settings based on priority method
            $validation_errors = array();
            
            if ($settings['priority_method'] === 'smtp-wpmail') {
                // Validate SMTP settings if SMTP is configured
                if (!empty($settings['smtp_host']) && !empty($settings['smtp_username'])) {
                    $smtp_errors = BCF_Email_Manager::validate_smtp_settings($settings);
                    if (!empty($smtp_errors)) {
                        $validation_errors = array_merge($validation_errors, $smtp_errors);
                    }
                }
            } elseif ($settings['priority_method'] === 'centralized-server') {
                // Validate centralized server settings if configured
                if (!empty($settings['centralized_server_url'])) {
                    if (empty($settings['centralized_server_api_key'])) {
                        $validation_errors[] = __('API Key is required for centralized server', 'b-contact-form');
                    }
                }
            }
            
            if (!empty($validation_errors)) {
                wp_send_json_error(array(
                    'message' => __('Please fix the following errors:', 'b-contact-form'),
                    'errors' => $validation_errors
                ));
                return;
            }
            $result = BCF_Database::save_email_settings($settings);
            
            if ($result) {
                wp_send_json_success(array(
                    'message' => __('Email settings saved successfully! Page will reload in a moment...', 'b-contact-form')
                ));
            } else {
                wp_send_json_error(__('Error saving email settings 1', 'b-contact-form'));
            }
            
        } catch (Exception $e) {
            error_log('BCF Save Email Settings Error: ' . $e->getMessage());
            wp_send_json_error(__('An unexpected error occurred while saving email settings.', 'b-contact-form'));
        }
    }
    
    /**
     * Handle send test email AJAX request
     */
    public function send_test_email() {
        // Verify nonce for email manager
        if (!check_ajax_referer('bcf_admin_nonce', 'nonce', false)) {
            wp_send_json_error(__('Security check failed.', 'b-contact-form'));
        }
        
        // Verify user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied.', 'b-contact-form'));
        }
        
        try {
            $test_email = sanitize_email($_POST['test_email']);
            if (!$test_email) {
                wp_send_json_error(__('Invalid email address.', 'b-contact-form'));
            }
            
            // Get email settings
            $email_settings = BCF_Database::get_email_settings();
            
            // Send test email
            $result = $this->send_test_email_with_settings($test_email, $email_settings);
            
            if ($result) {
                wp_send_json_success(array(
                    'message' => __('Test email sent successfully! Please check your inbox.', 'b-contact-form')
                ));
            } else {
                wp_send_json_error(__('Failed to send test email. Please check your email settings.', 'b-contact-form'));
            }
            
        } catch (Exception $e) {
            error_log('BCF Send Test Email Error: ' . $e->getMessage());
            wp_send_json_error(__('An unexpected error occurred while sending test email.', 'b-contact-form'));
        }
    }
    
    /**
     * Send test email with given settings using fallback logic
     */
    private function send_test_email_with_settings($to_email, $settings) {
        $subject = 'Test Email from ' . get_bloginfo('name');
        $message = $this->get_test_email_content();
        
        // Apply email template if available
        $template_settings = BCF_Email_Template::get_email_template_settings();
        if ($template_settings) {
            $message = BCF_Email_Template::apply_template_to_email($message, $subject);
        }
        
        // Create email data structure similar to the main email manager
        $email_data = array(
            'recipient' => $to_email,
            'subject' => $subject,
            'content' => $message,
            'headers' => array('Content-Type: text/html; charset=UTF-8'),
            'attachments' => array()
        );
        
        // Add From header
        if (!empty($settings['from_email']) && !empty($settings['from_name'])) {
            $email_data['headers'][] = 'From: ' . $settings['from_name'] . ' <' . $settings['from_email'] . '>';
        }
        
        // Use the same fallback logic as the main email manager
        $priority_method = $settings['priority_method'] ?? 'smtp-wpmail';
        return BCF_Email_Manager::send_email_with_fallback($email_data, $settings, $priority_method);
    }
    

    
    /**
     * Handle resend email AJAX request
     */
    public function resend_email() {
        $this->verify_ajax_request();
        
        try {
            $submission_id = intval($_POST['submission_id']);
            if (!$submission_id) {
                wp_send_json_error(__('Invalid submission ID.', 'b-contact-form'));
            }
            
            // Get submission data
            $submission = BCF_Database::get_submission($submission_id);
            if (!$submission) {
                wp_send_json_error(__('Submission not found.', 'b-contact-form'));
            }
            
            // Get form data
            $form = BCF_Database::get_form($submission['form_id']);
            if (!$form) {
                wp_send_json_error(__('Form not found.', 'b-contact-form'));
            }
            
            // Parse form data
            $form_data = json_decode($submission['form_data'], true);
            if (!$form_data) {
                wp_send_json_error(__('Invalid form data.', 'b-contact-form'));
            }
            
            // Prepare email data
            $email_data = array(
                'recipient' => $form['recipient_email'],
                'subject' => $form['subject_line'],
                'content' => $form['email_template'],
                'headers' => array('Content-Type: text/html; charset=UTF-8'),
                'attachments' => array()
            );
            
            // Add From header
            if (!empty($form['sender_email'])) {
                $email_data['headers'][] = 'From: ' . $form['sender_email'];
            }
            
            // Add CC recipients if configured
            if (!empty($form['cc_recipients'])) {
                $cc_emails = BCF_Email_Manager::process_cc_recipients($form['cc_recipients'], $form_data);
                if (!empty($cc_emails)) {
                    $email_data['headers'][] = 'Cc: ' . implode(', ', $cc_emails);
                }
            }
            
            // Replace placeholders in email template
            $email_data['content'] = BCF_Shortcode::replace_placeholders($email_data['content'], $form_data);
            $email_data['subject'] = BCF_Shortcode::replace_placeholders($email_data['subject'], $form_data);
            
            // Get email settings
            $email_settings = BCF_Database::get_email_settings();
            
            // Send email using email manager
            $result = BCF_Email_Manager::send_email_with_fallback($email_data, $email_settings);
            
            if ($result) {
                wp_send_json_success(array(
                    'message' => __('Email resent successfully!', 'b-contact-form')
                ));
            } else {
                wp_send_json_error(__('Failed to resend email. Please check your email settings.', 'b-contact-form'));
            }
            
        } catch (Exception $e) {
            error_log('BCF Resend Email Error: ' . $e->getMessage());
            wp_send_json_error(__('An unexpected error occurred while resending email.', 'b-contact-form'));
        }
    }
    
    /**
     * Get test email content
     */
    private function get_test_email_content() {
        return '<h2>Test Email</h2>
        <p>This is a test email from your contact form plugin.</p>
        <p><strong>Time:</strong> ' . current_time('Y-m-d H:i:s') . '</p>
        <p><strong>Site:</strong> ' . get_bloginfo('name') . '</p>
        <p>If you received this email, your email configuration is working correctly!</p>';
    }
    

}