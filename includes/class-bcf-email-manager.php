<?php
/**
 * Email manager class
 * Responsible for sending form notifications and managing email templates
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Email_Manager {
    
    /**
     * Send notification email with fallback methods
     */
    public static function send_notification($form, $form_data, $submission_id = null) {
        if (empty($form['recipient_email'])) {
            if ($submission_id) {
                self::log_email_error($submission_id, 'No recipient email configured');
            }
            return false;
        }
        
        $email_data = self::prepare_email_data($form, $form_data);
        
        // Allow modification of email data before sending
        $email_data = apply_filters('bcf_before_send_mail', $email_data, $form, $form_data, $submission_id);
        
        // Merge additional headers if provided
        if (!empty($email_data['additional_headers'])) {
            $email_data['headers'] = array_merge($email_data['headers'], $email_data['additional_headers']);
        }
        
        // Get email settings to determine sending method
        $email_settings = BCF_Database::get_email_settings();
        $priority_method = $email_settings['priority_method'] ?? 'smtp-wpmail';
        
        // Send email with fallback logic
        $result = self::send_email_with_fallback($email_data, $email_settings, $priority_method, $submission_id);
        
        // Update submission status if submission_id is provided
        if ($submission_id && $result) {
            BCF_Database::update_submission_status($submission_id, 'delivered');
        } elseif ($submission_id && !$result) {
            BCF_Database::update_submission_status($submission_id, 'not_delivered');
        }
        
        // Trigger action after email sending attempt
        do_action('bcf_after_send_mail', $result, $email_data, $form, $form_data, $submission_id);
        
        return $result;
    }
    
    /**
     * Send email with fallback methods based on priority
     */
    public static function send_email_with_fallback($email_data, $email_settings, $priority_method, $submission_id = null) {
        $methods = self::get_method_sequence($priority_method);
        $errors = array();
        
        foreach ($methods as $method) {
            $result = false;
            
            switch ($method) {
                case 'smtp':
                    if (!empty($email_settings['smtp_host']) && !empty($email_settings['smtp_username'])) {
                        $result = self::send_smtp_email($email_data, $email_settings, $submission_id);
                        if (!$result) {
                            $errors[] = 'SMTP method failed';
                        }
                    } else {
                        $errors[] = 'SMTP not configured - missing host or username';
                    }
                    break;
                    
                case 'wp_mail':
                    $result = wp_mail(
                        $email_data['recipient'],
                        $email_data['subject'],
                        $email_data['content'],
                        $email_data['headers'],
                        $email_data['attachments']
                    );
                    if (!$result) {
                        $errors[] = 'wp_mail method failed';
                    }
                    break;
                    
                case 'centralized':
                    $result = false;
                    $errors[] = 'Centralized server method not implemented';
                    break;
            }
            
            if ($result) {
                // Log successful email sending
                if ($submission_id) {
                    self::log_email_success($submission_id, 'Email sent successfully via ' . $method);
                }
                return true;
            }
        }
        
        // All methods failed - log each error separately
        if ($submission_id && !empty($errors)) {
            foreach ($errors as $error) {
                self::log_email_error($submission_id, $error);
            }
        }
        
        return false;
    }
    
    /**
     * Get method sequence based on priority
     */
    public static function get_method_sequence($priority_method) {
        switch ($priority_method) {
            case 'smtp-wpmail':
                return array('smtp', 'wp_mail', 'centralized');
            case 'centralized-server':
                return array('centralized', 'smtp', 'wp_mail');
            default:
                return array('smtp', 'wp_mail', 'centralized');
        }
    }
    
    /**
     * Prepare email data with variable replacement
     */
    private static function prepare_email_data($form, $form_data) {
        $email_content = $form['email_template'] ?? '';
        $subject = $form['subject_line'] ?? __('New Form Submission', 'b-contact-form');
        foreach ($form_data as $field_name => $field_value) {
            $value = self::format_field_value($field_value);
            $email_content = str_replace('[' . $field_name . ']', $value, $email_content);
            $subject = str_replace('[' . $field_name . ']', $value, $subject);
        }
        
        // Apply email template if available
        if (class_exists('BCF_Email_Template')) {
            $email_content = BCF_Email_Template::apply_template_to_email($email_content, $subject);
        }
        
        $headers = self::prepare_headers($form, $form_data);
        
        // Process CC recipients
        $cc_recipients = array();
        if (!empty($form['cc_recipients'])) {
            $cc_emails = self::process_cc_recipients($form['cc_recipients'], $form_data);
            if (!empty($cc_emails)) {
                $cc_recipients = $cc_emails;
                $headers[] = 'Cc: ' . implode(', ', $cc_emails);
            }
        }
        
        return array(
            'recipient' => $form['recipient_email'],
            'cc_recipients' => $cc_recipients,
            'subject' => $subject,
            'content' => $email_content,
            'headers' => $headers,
            'attachments' => array(), // Allow attachments to be added via filter
            'additional_headers' => array() // Allow additional headers to be added via filter
        );
    }
    
    /**
     * Format field value for email display
     */
    private static function format_field_value($field_value) {
        if (is_array($field_value)) {
            return implode(', ', array_map('esc_html', $field_value));
        }
        return esc_html($field_value);
    }
    
    /**
     * Prepare email headers
     */
    private static function prepare_headers($form, $form_data) {
        $headers = array();
        
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        
        if (!empty($form['sender_email'])) {
            $from_email = $form['sender_email'];
            foreach ($form_data as $field_name => $field_value) {
                $value = self::format_field_value($field_value);
                $from_email = str_replace('[' . $field_name . ']', $value, $from_email);
            }
            
            if (self::is_valid_sender_email($from_email)) {
                $headers[] = 'From: ' . $from_email;
            }
        }
        
        if (!empty($form['additional_headers'])) {
            $additional_headers = self::process_additional_headers($form['additional_headers'], $form_data);
            $headers = array_merge($headers, $additional_headers);
        }
        
        return $headers;
    }
    
    /**
     * Process CC recipients with variable replacement
     */
    public static function process_cc_recipients($cc_recipients, $form_data) {
        $emails = array();
        $cc_lines = explode("\n", $cc_recipients);
        
        foreach ($cc_lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }
            
            // Split by commas and process each email
            $email_parts = explode(',', $line);
            foreach ($email_parts as $email_part) {
                $email_part = trim($email_part);
                if (empty($email_part)) {
                    continue;
                }
                
                // Replace variables in email
                foreach ($form_data as $field_name => $field_value) {
                    $value = self::format_field_value($field_value);
                    $email_part = str_replace('[' . $field_name . ']', $value, $email_part);
                }
                
                // Validate email after variable replacement
                if (is_email($email_part)) {
                    $emails[] = $email_part;
                }
            }
        }
        
        return array_unique($emails);
    }
    
    /**
     * Process additional headers with variable replacement
     */
    private static function process_additional_headers($additional_headers, $form_data) {
        $headers = array();
        $header_lines = explode("\n", $additional_headers);
        
        foreach ($header_lines as $header) {
            $header = trim($header);
            
            if (empty($header)) {
                continue;
            }
            
            foreach ($form_data as $field_name => $field_value) {
                $value = self::format_field_value($field_value);
                $header = str_replace('[' . $field_name . ']', $value, $header);
            }
            
            if (strpos($header, ':') !== false) {
                $headers[] = $header;
            }
        }
        return $headers;
    }
    
    /**
     * Get default email template
     */
    public static function get_default_template() {
        return __('<p><strong>From:</strong> [your-name] &lt;[your-email]&gt;</p><p><strong>Subject:</strong> [your-subject]</p><p><strong>Message:</strong> [your-message]</p>', 'b-contact-form');
    }
    
    /**
     * Validate email settings
     */
    public static function validate_email_settings($form) {
        $errors = array();
        if (empty($form['recipient_email'])) {
            $errors[] = __('Recipient email is required', 'b-contact-form');
        } elseif (!is_email($form['recipient_email'])) {
            $errors[] = __('Recipient email is not valid', 'b-contact-form');
        }
        
        if (!empty($form['sender_email']) && !self::is_valid_sender_email($form['sender_email'])) {
            $errors[] = __('Sender email format is not valid', 'b-contact-form');
        }
        
        if (empty($form['subject_line'])) {
            $errors[] = __('Email subject is required', 'b-contact-form');
        }
        
        if (empty($form['email_template'])) {
            $errors[] = __('Email template is required', 'b-contact-form');
        }
        return $errors;
    }
    
    /**
     * Validate SMTP settings
     */
    public static function validate_smtp_settings($settings) {
        $errors = array();
        
        if (empty($settings['smtp_host'])) {
            $errors[] = __('SMTP host is required', 'b-contact-form');
        }
        
        if (empty($settings['smtp_port'])) {
            $errors[] = __('SMTP port is required', 'b-contact-form');
        } elseif (!is_numeric($settings['smtp_port']) || $settings['smtp_port'] < 1 || $settings['smtp_port'] > 65535) {
            $errors[] = __('SMTP port must be a valid port number (1-65535)', 'b-contact-form');
        }
        
        if (empty($settings['smtp_username'])) {
            $errors[] = __('SMTP username is required', 'b-contact-form');
        }
        
        if (empty($settings['smtp_password'])) {
            $errors[] = __('SMTP password is required', 'b-contact-form');
        }
        
        if (empty($settings['from_email'])) {
            $errors[] = __('From email is required', 'b-contact-form');
        } elseif (!is_email($settings['from_email'])) {
            $errors[] = __('From email is not valid', 'b-contact-form');
        }
        
        if (empty($settings['from_name'])) {
            $errors[] = __('From name is required', 'b-contact-form');
        }
        
        return $errors;
    }
    
    
    /**
     * Log email error to submission logs
     */
    private static function log_email_error($submission_id, $message) {
        $log_entry = '[' . current_time('Y-m-d H:i:s') . '] EMAIL ERROR: ' . $message;
        
        // Update submission logs
        $current_logs = BCF_Database::get_submission($submission_id)['logs'] ?? '';
        BCF_Database::update_submission_logs($submission_id, $current_logs . "\n" . $log_entry);
    }
    
    /**
     * Log email success to submission logs
     */
    private static function log_email_success($submission_id, $message) {
        $log_entry = '[' . current_time('Y-m-d H:i:s') . '] EMAIL SUCCESS: ' . $message;
        
        // Update submission logs
        $current_logs = BCF_Database::get_submission($submission_id)['logs'] ?? '';
        BCF_Database::update_submission_logs($submission_id, $current_logs . "\n" . $log_entry);
    }

    
    
    /**
     * Validate sender email format - allows both "email@domain.com" and "Name <email@domain.com>" formats
     *
     * @param string $sender_email
     * @return bool
     */
    private static function is_valid_sender_email($sender_email) {
        if (is_email($sender_email)) {
            return true;
        }
        if (preg_match('/^.+<(.+)>$/', $sender_email, $matches)) {
            return is_email(trim($matches[1]));
        }
        return false;
    }
    
    /**
     * Send email via SMTP using PHPMailer
     */
    private static function send_smtp_email($email_data, $settings, $submission_id = null) {
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            if (file_exists(ABSPATH . 'wp-includes/PHPMailer/PHPMailer.php')) {
                require_once ABSPATH . 'wp-includes/PHPMailer/PHPMailer.php';
                require_once ABSPATH . 'wp-includes/PHPMailer/SMTP.php';
                require_once ABSPATH . 'wp-includes/PHPMailer/Exception.php';
            } else {
                return wp_mail(
                    $email_data['recipient'],
                    $email_data['subject'],
                    $email_data['content'],
                    $email_data['headers'],
                    $email_data['attachments']
                );
            }
        }
        
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = $settings['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $settings['smtp_username'];
            $mail->Password = $settings['smtp_password'];
            $mail->SMTPSecure = $settings['smtp_encryption'];
            $mail->Port = $settings['smtp_port'];
            
            // Recipients
            $mail->setFrom($settings['from_email'], $settings['from_name']);
            $mail->addAddress($email_data['recipient']);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $email_data['subject'];
            $mail->Body = $email_data['content'];
            
            // Set charset
            $mail->CharSet = 'UTF-8';
            
            // Add attachments if any
            if (!empty($email_data['attachments'])) {
                foreach ($email_data['attachments'] as $attachment) {
                    if (file_exists($attachment)) {
                        $mail->addAttachment($attachment);
                    }
                }
            }
            
            // Send email
            $result = $mail->send();
            return $result;
            
        } catch (Exception $e) {
            return false;
        }
    }
}