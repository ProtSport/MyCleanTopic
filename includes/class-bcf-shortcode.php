<?php
/**
 * Shortcode handler class
 * Responsible for rendering forms on frontend
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Shortcode {
    
    /**
     * Constructor - register shortcode
     */
    public function __construct() {
        add_shortcode('bcf_form', array($this, 'render_form'));
        add_action('wp_ajax_bcf_submit_form', array($this, 'handle_form_submission'));
        add_action('wp_ajax_nopriv_bcf_submit_form', array($this, 'handle_form_submission'));
    }
    
    /**
     * Render form shortcode
     */
    public function render_form($atts) {
        $atts = shortcode_atts(array(
            'id' => 0
        ), $atts, 'bcf_form');
        
        $form_id = intval($atts['id']);
        
        if (!$form_id) {
            return '<p>' . __('Invalid form ID', 'b-contact-form') . '</p>';
        }
        
        $form = BCF_Database::get_form($form_id);
        
        if (!$form) {
            return '<p>' . __('Form not found', 'b-contact-form') . '</p>';
        }
        
        return $this->generate_form_html($form);
    }
    
    /**
     * Generate HTML for form
     */
    private function generate_form_html($form) {
        $form_structure = $form['form_structure'];
        $form_id = $form['id'];
        
        // Generate nonce with proper action
        // $nonce_action = 'bcf_submit_form_' . $form_id;
        $nonce_action = 'bcf_nonce';
        $nonce = wp_create_nonce($nonce_action);
        
        ob_start();
        ?>
        <div class="bcf-form-container" data-form-id="<?php echo esc_attr($form_id); ?>">
            <form class="bcf-form" method="post" action="#" data-form-id="<?php echo esc_attr($form_id); ?>">
                <input type="hidden" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                <?php echo $this->parse_form_structure($form_structure, $form_id); ?>

                <div class="bcf-honeypot" style="position: absolute; left: -9999px; top: -9999px; visibility: hidden;">
                    <input type="text" name="website" autocomplete="off" tabindex="-1" aria-hidden="true">
                </div>
                <input type="hidden" name="bcf_nonce" value="<?php echo esc_attr($nonce); ?>">
            </form>
            <div class="bcf-form-messages"></div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Parse form structure and generate HTML fields
     */
    private function parse_form_structure($structure, $form_id) {
        $html = '';
        $last_label = null; // Remember last label to add 'for' attribute
        
        // Split by lines and process each line
        $lines = explode("\n", $structure);
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (empty($line)) {
                continue;
            }
            
            // Check if line contains a field shortcode [field_type ...]
            if (preg_match('/\[([a-zA-Z]+)(\*?)\s+([^\]]+)\]/', $line, $matches)) {
                $field_type = $matches[1];
                $required = !empty($matches[2]);
                $field_params = trim($matches[3]);
                
                // Extract field name for the for attribute
                $parts = explode(' ', $field_params, 2);
                $field_name = $parts[0];
                $field_id = 'bcf_field_' . $form_id . '_' . sanitize_key($field_name);
                
                // If we have a previous label, add 'for' attribute to it (except for radio/checkbox groups)
                if ($last_label !== null) {
                    if (in_array($field_type, ['radio', 'checkbox'])) {
                        // For radio/checkbox groups, use div instead of label for group title
                        $html .= str_replace(['<label>', '</label>'], ['<div class="bcf-group-title">', '</div>'], $last_label) . "\n";
                    } else {
                        // For other fields, add 'for' attribute
                        $html .= str_replace('<label>', '<label for="' . esc_attr($field_id) . '">', $last_label) . "\n";
                    }
                    $last_label = null;
                }
                
                $html .= $this->generate_field_html($field_type, $field_params, $required, $form_id);
            } 
            // Check for labels containing fields and add for attributes  
            else if (preg_match('/<label>(.*?)\[([a-zA-Z]+)(\*?)\s+([^\]]+)\](.*?)<\/label>/', $line, $matches)) {
                $label_before = $matches[1]; // Text before field
                $field_type = $matches[2];
                $required = !empty($matches[3]);
                $field_params = trim($matches[4]);
                $label_after = $matches[5]; // Text after field
                
                // Extract field name for the for attribute
                $parts = explode(' ', $field_params, 2);
                $field_name = $parts[0];
                $field_id = 'bcf_field_' . $form_id . '_' . sanitize_key($field_name);
                
                // Generate the field HTML
                $field_html = $this->generate_field_html($field_type, $field_params, $required, $form_id);
                
                // Create label with or without for attribute based on field type
                if (in_array($field_type, ['radio', 'checkbox'])) {
                    // For radio/checkbox groups, use div for group title
                    $html .= sprintf('<div class="bcf-group-title">%s</div>%s%s', 
                        $label_before, 
                        $field_html, 
                        $label_after
                    ) . "\n";
                } else {
                    // For other fields, add 'for' attribute
                    $html .= sprintf('<label for="%s">%s%s%s</label>', 
                        esc_attr($field_id), 
                        $label_before, 
                        $field_html, 
                        $label_after
                    ) . "\n";
                }
            }
            // Check for standalone labels - save them for next field
            else if (preg_match('/^<label>.*<\/label>$/', $line)) {
                $last_label = $line; // Remember this label for the next field
            }
            // Check for other HTML
            else if (strpos($line, '<hr>') !== false || strpos($line, '<div>') !== false) {
                // Output any pending label first
                if ($last_label !== null) {
                    $html .= $last_label . "\n";
                    $last_label = null;
                }
                $html .= $line . "\n";
            }
            // Plain text
            else {
                // Output any pending label first
                if ($last_label !== null) {
                    $html .= $last_label . "\n";
                    $last_label = null;
                }
                $html .= esc_html($line) . "\n";
            }
        }
        
        // Output any remaining label
        if ($last_label !== null) {
            $html .= $last_label . "\n";
        }
        
        return $html;
    }
    
    /**
     * Generate HTML for specific field type
     */
    private function generate_field_html($type, $params, $required, $form_id) {
        $html = '';
        $field_name = '';
        $placeholder = '';
        $classes = 'bcf-field';
        $options = array();
        
        // Simple parsing - much easier to understand
        $params_clean = trim($params);
        
        // 1. Get field name (first word)
        $parts = explode(' ', $params_clean, 2);
        $field_name = $parts[0];
        $rest = isset($parts[1]) ? $parts[1] : '';
        
        // 2. Extract quoted options first
        preg_match_all('/"([^"]+)"/', $rest, $matches);
        $options = $matches[1];
        
        // 3. Remove quotes from the rest
        $rest = preg_replace('/"[^"]+"/', '', $rest);
        
        // 4. Find placeholder
        if (strpos($rest, 'placeholder:') !== false) {
            $placeholder_start = strpos($rest, 'placeholder:') + 12; // length of 'placeholder:'
            $placeholder_part = substr($rest, $placeholder_start);
            
            // Find where placeholder ends (before 'class:' or end of string)
            $class_pos = strpos($placeholder_part, 'class:');
            if ($class_pos !== false) {
                $placeholder = trim(substr($placeholder_part, 0, $class_pos));
            } else {
                $placeholder = trim($placeholder_part);
            }
        }
        
        // 5. Find class
        if (strpos($rest, 'class:') !== false) {
            $class_start = strpos($rest, 'class:') + 6; // length of 'class:'
            $class_part = substr($rest, $class_start);
            
            // Find where class ends (before 'placeholder:' or end of string)
            $placeholder_pos = strpos($class_part, 'placeholder:');
            if ($placeholder_pos !== false) {
                $classes .= ' ' . trim(substr($class_part, 0, $placeholder_pos));
            } else {
                $classes .= ' ' . trim($class_part);
            }
        }
        
        if ($required) {
            $classes .= ' bcf-required';
        }
        
        // Generate unique field ID
        $field_id = 'bcf_field_' . $form_id . '_' . sanitize_key($field_name);
        
        switch ($type) {
            case 'text':
                $html = sprintf(
                    '<input type="text" id="%s" name="%s" class="%s" placeholder="%s" %s data-form-id="%d">',
                    esc_attr($field_id),
                    esc_attr($field_name),
                    esc_attr($classes),
                    esc_attr($placeholder),
                    $required ? 'required' : '',
                    $form_id
                );
                break;
                
            case 'email':
                $html = sprintf(
                    '<input type="email" id="%s" name="%s" class="%s" placeholder="%s" %s data-form-id="%d">',
                    esc_attr($field_id),
                    esc_attr($field_name),
                    esc_attr($classes),
                    esc_attr($placeholder),
                    $required ? 'required' : '',
                    $form_id
                );
                break;
                
            case 'tel':
                $html = sprintf(
                    '<input type="tel" id="%s" name="%s" class="%s" placeholder="%s" %s data-form-id="%d">',
                    esc_attr($field_id),
                    esc_attr($field_name),
                    esc_attr($classes),
                    esc_attr($placeholder),
                    $required ? 'required' : '',
                    $form_id
                );
                break;
                
            case 'number':
                $html = sprintf(
                    '<input type="number" id="%s" name="%s" class="%s" placeholder="%s" %s data-form-id="%d">',
                    esc_attr($field_id),
                    esc_attr($field_name),
                    esc_attr($classes),
                    esc_attr($placeholder),
                    $required ? 'required' : '',
                    $form_id
                );
                break;
                
            case 'date':
                $html = sprintf(
                    '<input type="date" id="%s" name="%s" class="%s" %s data-form-id="%d">',
                    esc_attr($field_id),
                    esc_attr($field_name),
                    esc_attr($classes),
                    $required ? 'required' : '',
                    $form_id
                );
                break;
                
            case 'textarea':
                $html = sprintf(
                    '<textarea id="%s" name="%s" class="%s" placeholder="%s" rows="5" %s data-form-id="%d"></textarea>',
                    esc_attr($field_id),
                    esc_attr($field_name),
                    esc_attr($classes),
                    esc_attr($placeholder),
                    $required ? 'required' : '',
                    $form_id
                );
                break;
                
            case 'select':
                $html = sprintf('<select id="%s" name="%s" class="%s" %s data-form-id="%d">', 
                    esc_attr($field_id), esc_attr($field_name), esc_attr($classes), $required ? 'required' : '', $form_id);
                
                if (!$required) {
                    $html .= '<option value="">' . __('Select an option', 'b-contact-form') . '</option>';
                }
                
                foreach ($options as $option) {
                    $html .= sprintf('<option value="%s">%s</option>', esc_attr($option), esc_html($option));
                }
                $html .= '</select>';
                break;
                
            case 'radio':
                $html = '<div class="bcf-radio-group">';
                foreach ($options as $i => $option) {
                    $radio_id = $field_id . '_' . $i;
                    $html .= sprintf(
                        '<label class="bcf-radio-label" for="%s"><input type="radio" id="%s" name="%s" value="%s" class="%s" %s data-form-id="%d"> %s</label>',
                        esc_attr($radio_id),
                        esc_attr($radio_id),
                        esc_attr($field_name),
                        esc_attr($option),
                        esc_attr($classes),
                        $required ? 'required' : '',
                        $form_id,
                        esc_html($option)
                    );
                }
                $html .= '</div>';
                break;
                
            case 'checkbox':
                $html = '<div class="bcf-checkbox-group">';
                foreach ($options as $i => $option) {
                    $checkbox_name = $field_name . '[]';
                    $checkbox_id = $field_id . '_' . $i;
                    $html .= sprintf(
                        '<label class="bcf-checkbox-label" for="%s"><input type="checkbox" id="%s" name="%s" value="%s" class="%s" data-form-id="%d"> %s</label>',
                        esc_attr($checkbox_id),
                        esc_attr($checkbox_id),
                        esc_attr($checkbox_name),
                        esc_attr($option),
                        esc_attr($classes),
                        $form_id,
                        esc_html($option)
                    );
                }
                $html .= '</div>';
                break;
                
            case 'submit':
                $button_text = !empty($options[0]) ? $options[0] : __('Submit', 'b-contact-form');
                $html = sprintf(
                    '<button type="submit" id="%s" class="bcf-submit-btn %s" data-form-id="%d">%s</button>',
                    esc_attr($field_id),
                    esc_attr($classes),
                    $form_id,
                    esc_html($button_text)
                );
                break;
        }
        
        return $html . "\n";
    }
    
    /**
     * Validate field lengths based on field types from form structure
     */
    private function validate_field_lengths($form_data) {
        $form = BCF_Database::get_form($_POST['form_id']);
        if (!$form) {
            return array();
        }
        
        return BCF_Validator::validate_form_data($form_data, $form['form_structure']);
    }

    

    
    
    /**
     * Handle form submission via AJAX
     */
    public function handle_form_submission() {
        if (!isset($_POST['form_id'])) {
            $this->log_error('Form ID not found in POST data');
            wp_send_json_error(__('Form ID not found', 'b-contact-form'));
        }
        
        $form_id = intval($_POST['form_id']);
        
        // Get user IP address
        $user_ip = $_SERVER['REMOTE_ADDR'] ?? '';
        
        // Check if IP is blacklisted
        $blacklist = new BCF_Blacklist();
        if ($blacklist->is_ip_blacklisted($user_ip)) {
            $this->log_error('IP address is blacklisted: ' . $user_ip . ' for form ID ' . $form_id);
            wp_send_json_error(__('Access denied. Your IP address is blocked.', 'b-contact-form'));
        }
        
        // Honeypot check - if the hidden field is filled, it's likely spam
        if (BCF_Validator::check_honeypot($_POST)) {
            $this->log_error('Spam detected via honeypot for form ID ' . $form_id);
            wp_send_json_error(__('Spam detected.', 'b-contact-form'));
        }
        
        if (!isset($_POST['bcf_nonce'])) {
            $this->log_error('Nonce not found in POST data');
            wp_send_json_error(__('Security check failed: Nonce missing', 'b-contact-form'));
        }
        
        if (!wp_verify_nonce($_POST['bcf_nonce'], 'bcf_nonce')) {
            $this->log_error('Nonce verification failed');
            wp_send_json_error(__('Security check failed', 'b-contact-form'));
        }
        
        // Get form data
        $form = BCF_Database::get_form($form_id);
        if (!$form) {
            $this->log_error('Form not found in database for ID: ' . $form_id);
            wp_send_json_error(__('Form not found', 'b-contact-form'));
        }
        
        // Sanitize and validate form data
        $form_data = array();
        foreach ($_POST as $key => $value) {
            if ($key === 'action' || $key === 'bcf_nonce' || $key === 'form_id' || $key === 'website') {
                continue;
            }
            
            if (is_array($value)) {
                $form_data[$key] = array_map('sanitize_text_field', $value);
            } else {
                $form_data[$key] = sanitize_text_field($value);
            }
        }
        
        // Validate field lengths
        $validation_errors = $this->validate_field_lengths($form_data);
        if (!empty($validation_errors)) {
            $this->log_error('Validation errors: ' . implode('; ', $validation_errors));
            wp_send_json_error(implode('<br>', $validation_errors));
        }
        
        // Save submission to database
        $user_ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $referrer = $_SERVER['HTTP_REFERER'] ?? '';
        
        $submission_id = BCF_Database::save_submission($form_id, $form_data, $user_ip, $user_agent, $referrer, '');
        if ($submission_id) {
            // Send email if configured
            $email_result = BCF_Email_Manager::send_notification($form, $form_data, $submission_id);
            
            if (!$email_result) {
                $this->log_submission_error($submission_id, 'Email notification failed for submission ID: ' . $submission_id);
                
                // Get form messages for error
                $form_messages = BCF_Messages::get_form_messages($form_id);
                wp_send_json_error($form_messages['error'] ?? __('Error sending email notification', 'b-contact-form'));
            }
            
            // Get form messages
            $form_messages = BCF_Messages::get_form_messages($form_id);
            
            wp_send_json_success(array(
                'message' => $form_messages['success'] ?? __('Form submitted successfully!', 'b-contact-form'),
                'redirect_url' => $form['redirect_url'] ?? '',
                'action_type' => $form['action_type'] ?? 'popup',
                'popup_title' => $form['popup_title'] ?? __('Thank You!', 'b-contact-form'),
                'popup_message' => $form['popup_message'] ?? __('Your message has been sent successfully.', 'b-contact-form')
            ));
        } else {
            $this->log_error('Failed to save submission to database for form ID: ' . $form_id);
            
            // Get form messages for error
            $form_messages = BCF_Messages::get_form_messages($form_id);
            wp_send_json_error($form_messages['error'] ?? __('Error saving form submission', 'b-contact-form'));
        }
    }
    
    /**
     * Log error to database and WordPress error log
     */
    private function log_error($message) {
        $log_entry = '[' . current_time('Y-m-d H:i:s') . '] ERROR: ' . $message;
        
        // Log to WordPress error log
        error_log('BCF Form Submission Error: ' . $message);
        
        // Note: We can't log to submission logs here because submission_id might not exist yet
        // This method is called before submission is saved to database
    }
    
    /**
     * Log error to submission logs (when submission_id is available)
     */
    private function log_submission_error($submission_id, $message) {
        $log_entry = '[' . current_time('Y-m-d H:i:s') . '] ERROR: ' . $message;
        
        // Log to WordPress error log
        error_log('BCF Form Submission Error: ' . $message);
        
        // Update submission logs
        $current_logs = BCF_Database::get_submission($submission_id)['logs'] ?? '';
        BCF_Database::update_submission_logs($submission_id, $current_logs . "\n" . $log_entry);
    }

}