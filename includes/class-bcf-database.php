<?php
/**
 * Database management class
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Database {
    
    /**
     * Create database tables
     */
    public static function create_tables() {
        self::create_tables_structure();
    }
    
    /**
     * Create database tables structure
     */
    private static function create_tables_structure() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Forms table
        $table_forms = $wpdb->prefix . 'bcf_forms';
        $sql_forms = "CREATE TABLE $table_forms (
            id int(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            title VARCHAR(255) NOT NULL,
            form_structure LONGTEXT NOT NULL,
            email_template LONGTEXT,
            recipient_email VARCHAR(255),
            cc_recipients TEXT,
            sender_email VARCHAR(255),
            subject_line VARCHAR(255),
            additional_headers TEXT,
            redirect_url VARCHAR(255),
            action_type VARCHAR(50) DEFAULT 'popup',
            popup_title VARCHAR(255),
            popup_message TEXT,
            form_messages JSON,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY name (name)
        ) $charset_collate;";
        
        // Submissions table
        $table_submissions = $wpdb->prefix . 'bcf_submissions';
        $sql_submissions = "CREATE TABLE $table_submissions (
            id int(11) NOT NULL AUTO_INCREMENT,
            form_id int(11) NOT NULL,
            form_data LONGTEXT NOT NULL,
            user_ip VARCHAR(45),
            user_agent TEXT,
            referrer_url TEXT,
            status ENUM('delivered', 'not_delivered') DEFAULT 'not_delivered',
            logs TEXT,
            submission_time DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY form_id (form_id),
            KEY submission_time (submission_time),
            FOREIGN KEY (form_id) REFERENCES $table_forms(id) ON DELETE CASCADE
        ) $charset_collate;";
        
        
        // Email Template Settings table
        $table_email_template = $wpdb->prefix . 'bcf_email_template';
        $sql_email_template = "            CREATE TABLE $table_email_template (
                id int(11) NOT NULL AUTO_INCREMENT,
                logo_url VARCHAR(500),
                header_text VARCHAR(255),
                background_color VARCHAR(7) DEFAULT '#ffffff',
                text_color VARCHAR(7) DEFAULT '#333333',
                header_background_color VARCHAR(7) DEFAULT '#f8f9fa',
                header_text_color VARCHAR(7) DEFAULT '#333333',
                footer_background_color VARCHAR(7) DEFAULT '#f8f9fa',
                footer_text_color VARCHAR(7) DEFAULT '#333333',
                footer_text TEXT,
                email_width int(4) DEFAULT 600,
                border_radius int(3) DEFAULT 8,
                box_shadow VARCHAR(20) DEFAULT 'light',
                template_type VARCHAR(20) DEFAULT 'custom_view',
                custom_html_template TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) $charset_collate;";
        
        // Email Settings table
        $table_email_settings = $wpdb->prefix . 'bcf_email_settings';
        $sql_email_settings = "CREATE TABLE $table_email_settings (
            id int(11) NOT NULL AUTO_INCREMENT,
            email_method VARCHAR(20) DEFAULT 'wp_mail',
            smtp_host VARCHAR(255),
            smtp_port int(5) DEFAULT 587,
            smtp_encryption VARCHAR(10) DEFAULT 'tls',
            smtp_username VARCHAR(255),
            smtp_password VARCHAR(255),
            from_email VARCHAR(255),
            from_name VARCHAR(255),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        // Blacklist table
        $table_blacklist = $wpdb->prefix . 'bcf_blacklist';
        $sql_blacklist = "CREATE TABLE $table_blacklist (
            id int(11) NOT NULL AUTO_INCREMENT,
            ip_address VARCHAR(45) NOT NULL,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY ip_address (ip_address)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_forms);
        dbDelta($sql_submissions);
        
        // Update existing tables with new columns
        self::update_table_structure();
        dbDelta($sql_email_template);
        dbDelta($sql_email_settings);
        dbDelta($sql_blacklist);
        
        // Insert default email template settings if table is empty
        self::insert_default_email_template();
    }
    
    /**
     * Update existing table structure to add new columns
     */
    public static function update_table_structure() {
        global $wpdb;
        
        $table_forms = $wpdb->prefix . 'bcf_forms';
        
        // Check if new columns exist, if not - add them
        $columns = $wpdb->get_col("DESCRIBE $table_forms");
        
        if (!in_array('action_type', $columns)) {
            $wpdb->query("ALTER TABLE $table_forms ADD COLUMN action_type VARCHAR(50) DEFAULT 'popup' AFTER redirect_url");
        }
        
        if (!in_array('popup_title', $columns)) {
            $wpdb->query("ALTER TABLE $table_forms ADD COLUMN popup_title VARCHAR(255) AFTER action_type");
        }
        
        if (!in_array('popup_message', $columns)) {
            $wpdb->query("ALTER TABLE $table_forms ADD COLUMN popup_message TEXT AFTER popup_title");
        }
        
        if (!in_array('form_messages', $columns)) {
            $wpdb->query("ALTER TABLE $table_forms ADD COLUMN form_messages JSON AFTER popup_message");
        }
        
        if (!in_array('cc_recipients', $columns)) {
            $wpdb->query("ALTER TABLE $table_forms ADD COLUMN cc_recipients TEXT AFTER recipient_email");
        }
        
        // Update submissions table structure
        $table_submissions = $wpdb->prefix . 'bcf_submissions';
        $submissions_columns = $wpdb->get_col("DESCRIBE $table_submissions");
        
        if (!in_array('status', $submissions_columns)) {
            $wpdb->query("ALTER TABLE $table_submissions ADD COLUMN status ENUM('delivered', 'not_delivered') DEFAULT 'not_delivered' AFTER referrer_url");
        }
        
        if (!in_array('logs', $submissions_columns)) {
            $wpdb->query("ALTER TABLE $table_submissions ADD COLUMN logs TEXT AFTER status");
        }
        
        // Update email template table structure
        $table_email_template = $wpdb->prefix . 'bcf_email_template';
        $email_columns = $wpdb->get_col("DESCRIBE $table_email_template");
        
        if (!in_array('footer_background_color', $email_columns)) {
            $wpdb->query("ALTER TABLE $table_email_template ADD COLUMN footer_background_color VARCHAR(7) DEFAULT '#f8f9fa' AFTER header_text_color");
        }
        
                        if (!in_array('footer_text_color', $email_columns)) {
                    $wpdb->query("ALTER TABLE $table_email_template ADD COLUMN footer_text_color VARCHAR(7) DEFAULT '#333333' AFTER footer_background_color");
                }
                
                if (!in_array('footer_text', $email_columns)) {
                    $wpdb->query("ALTER TABLE $table_email_template ADD COLUMN footer_text TEXT AFTER footer_text_color");
                }
    }
    
    /**
     * Insert default email template settings
     */
    public static function insert_default_email_template() {
        global $wpdb;
        
        $table_email_template = $wpdb->prefix . 'bcf_email_template';
        
        // Check if table is empty
        $count = $wpdb->get_var("SELECT COUNT(*) FROM $table_email_template");
        
        if ($count == 0) {
                                    $default_settings = array(
                            'logo_url' => '',
                            'header_text' => get_bloginfo('name'),
                            'background_color' => '#ffffff',
                            'text_color' => '#333333',
                            'header_background_color' => '#f8f9fa',
                            'header_text_color' => '#333333',
                            'footer_background_color' => '#f8f9fa',
                            'footer_text_color' => '#333333',
                            'footer_text' => '© ' . date('Y') . ' ' . get_bloginfo('name') . '. All rights reserved.',
                            'email_width' => 600,
                            'border_radius' => 8,
                            'box_shadow' => 'light'
                        );
            
            $wpdb->insert($table_email_template, $default_settings);
        }
    }
    
    /**
     * Get form by ID
     */
    public static function get_form($form_id) {
        global $wpdb;
        
        $form_id = intval($form_id);
        $table_name = $wpdb->prefix . 'bcf_forms';
        
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $form_id),
            ARRAY_A
        );
    }
    
    /**
     * Get all forms
     */
    public static function get_forms($limit = 0, $offset = 0) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'bcf_forms';
        $sql = "SELECT * FROM $table_name ORDER BY created_at DESC";
        
        if ($limit > 0) {
            $sql .= $wpdb->prepare(" LIMIT %d OFFSET %d", intval($limit), intval($offset));
        }
        
        return $wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * Get forms count
     */
    public static function get_forms_count() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'bcf_forms';
        
        return $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    }
    
    /**
     * Save form
     */
    public static function save_form($data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'bcf_forms';
        
        // Sanitize data
        $sanitized_data = array(
            'name' => sanitize_text_field($data['name']),
            'title' => sanitize_text_field($data['title']),
            'form_structure' => wp_kses_post($data['form_structure']),
            'email_template' => wp_kses_post($data['email_template']),
            'recipient_email' => sanitize_email($data['recipient_email']),
            'cc_recipients' => sanitize_textarea_field($data['cc_recipients'] ?? ''),
            'sender_email' => sanitize_email($data['sender_email']),
            'subject_line' => sanitize_text_field($data['subject_line']),
            'additional_headers' => sanitize_textarea_field($data['additional_headers']),
            'redirect_url' => esc_url_raw($data['redirect_url']),
            'action_type' => sanitize_text_field($data['action_type'] ?? 'popup'),
            'popup_title' => sanitize_text_field($data['popup_title'] ?? ''),
            'popup_message' => sanitize_textarea_field($data['popup_message'] ?? '')
        );
        
        // Handle form messages
        if (isset($data['messages']) && is_array($data['messages'])) {
            $sanitized_messages = array();
            foreach ($data['messages'] as $key => $message) {
                $sanitized_messages[sanitize_key($key)] = sanitize_text_field($message);
            }
            $sanitized_data['form_messages'] = json_encode($sanitized_messages);
        }

        
        if (isset($data['id']) && $data['id'] > 0) {
            // Update existing form
            $result = $wpdb->update(
                $table_name,
                $sanitized_data,
                array('id' => intval($data['id'])),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
                array('%d')
            );
            
            if ($result !== false) {
                return intval($data['id']);
            }
        } else {
            // Insert new form
            $result = $wpdb->insert(
                $table_name,
                $sanitized_data,
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
            );
            
            if ($result !== false) {
                $new_form_id = $wpdb->insert_id;
                
                // Initialize default messages for new form if no custom messages provided
                if (!isset($data['messages']) || empty($data['messages'])) {
                    BCF_Messages::init_form_messages($new_form_id);
                }
                
                return $new_form_id;
            }
        }
        
        return false;
    }
    
    /**
     * Delete form
     */
    public static function delete_form($form_id) {
        global $wpdb;
        
        $form_id = intval($form_id);
        $table_name = $wpdb->prefix . 'bcf_forms';
        
        $result = $wpdb->delete(
            $table_name,
            array('id' => $form_id),
            array('%d')
        );
        
        // Also delete form-specific messages
        if ($result !== false) {
            BCF_Messages::delete_form_messages($form_id);
        }
        
        return $result;
    }
    
    /**
     * Duplicate form
     */
    public static function duplicate_form($form_id) {
        global $wpdb;
        
        $form_id = intval($form_id);
        
        // Get original form
        $original_form = self::get_form($form_id);
        if (!$original_form) {
            return false;
        }
        
        // Prepare data for duplication
        $duplicate_data = array(
            'name' => $original_form['name'] . '_copy',
            'title' => $original_form['title'] . ' (Copy)',
            'form_structure' => $original_form['form_structure'],
            'email_template' => $original_form['email_template'],
            'recipient_email' => $original_form['recipient_email'],
            'sender_email' => $original_form['sender_email'],
            'subject_line' => $original_form['subject_line'],
            'additional_headers' => $original_form['additional_headers'],
            'redirect_url' => $original_form['redirect_url'],
            'action_type' => $original_form['action_type'] ?? 'popup',
            'popup_title' => $original_form['popup_title'] ?? '',
            'popup_message' => $original_form['popup_message'] ?? ''
        );
        
        // Copy form messages if they exist
        if (isset($original_form['form_messages']) && !empty($original_form['form_messages'])) {
            $duplicate_data['messages'] = json_decode($original_form['form_messages'], true);
        }
        
        // Save duplicated form
        $duplicated_form_id = self::save_form($duplicate_data);
        
        return $duplicated_form_id;
    }
    
    /**
     * Save form submission
     */
    public static function save_submission($form_id, $form_data, $user_ip = '', $user_agent = '', $referrer_url = '', $logs = '') {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'bcf_submissions';
        
        $data = array(
            'form_id' => intval($form_id),
            'form_data' => wp_json_encode($form_data),
            'user_ip' => sanitize_text_field($user_ip),
            'user_agent' => sanitize_text_field($user_agent),
            'referrer_url' => esc_url_raw($referrer_url),
            'status' => 'not_delivered', // Default status
            'logs' => sanitize_textarea_field($logs)
        );
        
        $result = $wpdb->insert(
            $table_name,
            $data,
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        if ($result !== false) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Get submissions
     */
    public static function get_submissions($form_id = null, $limit = 20, $offset = 0, $status = '', $date_from = '', $date_to = '') {
        global $wpdb;
        
        $table_submissions = $wpdb->prefix . 'bcf_submissions';
        $table_forms = $wpdb->prefix . 'bcf_forms';
        
        $sql = "SELECT s.*, f.name as form_name, f.title as form_title 
                FROM $table_submissions s 
                LEFT JOIN $table_forms f ON s.form_id = f.id";
        
        $where_conditions = array();
        $where_values = array();
        
        if ($form_id !== null) {
            $where_conditions[] = "s.form_id = %d";
            $where_values[] = intval($form_id);
        }
        
        if (!empty($status)) {
            $where_conditions[] = "s.status = %s";
            $where_values[] = $status;
        }
        
        if (!empty($date_from)) {
            $where_conditions[] = "DATE(s.submission_time) >= %s";
            $where_values[] = $date_from;
        }
        
        if (!empty($date_to)) {
            $where_conditions[] = "DATE(s.submission_time) <= %s";
            $where_values[] = $date_to;
        }
        
        if (!empty($where_conditions)) {
            $sql .= " WHERE " . implode(' AND ', $where_conditions);
        }
        
        $sql .= " ORDER BY s.submission_time DESC";
        
        // Add LIMIT and OFFSET to the values array
        if ($limit > 0) {
            $sql .= " LIMIT %d OFFSET %d";
            $where_values[] = intval($limit);
            $where_values[] = intval($offset);
        }
        
        // Prepare the entire SQL query with all values
        if (!empty($where_values)) {
            $sql = $wpdb->prepare($sql, $where_values);
        }
        
        return $wpdb->get_results($sql, ARRAY_A);
    }
    
    /**
     * Update submission status
     */
    public static function update_submission_status($submission_id, $status) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'bcf_submissions';
        
        $result = $wpdb->update(
            $table_name,
            array('status' => $status),
            array('id' => intval($submission_id)),
            array('%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Update submission logs
     */
    public static function update_submission_logs($submission_id, $logs) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'bcf_submissions';
        
        $result = $wpdb->update(
            $table_name,
            array('logs' => sanitize_textarea_field($logs)),
            array('id' => intval($submission_id)),
            array('%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Get submission by ID
     */
    public static function get_submission($submission_id) {
        global $wpdb;
        
        $table_submissions = $wpdb->prefix . 'bcf_submissions';
        $table_forms = $wpdb->prefix . 'bcf_forms';
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT s.*, f.name as form_name, f.title as form_title 
                 FROM $table_submissions s 
                 LEFT JOIN $table_forms f ON s.form_id = f.id 
                 WHERE s.id = %d",
                intval($submission_id)
            ),
            ARRAY_A
        );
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
     * Get email template settings
     */
    public static function get_email_template_settings() {
        global $wpdb;
        
        $table_email_template = $wpdb->prefix . 'bcf_email_template';
        
        $settings = $wpdb->get_row("SELECT * FROM $table_email_template ORDER BY id DESC LIMIT 1", ARRAY_A);
        
        if (!$settings) {
            // Return default settings if no record exists
            return array(
                'template_type' => 'default',
                'custom_html_template' => BCF_Email_Template::get_default_custom_html_static(),
                'logo_url' => '',
                'header_text' => get_bloginfo('name'),
                'background_color' => '#ffffff',
                'text_color' => '#333333',
                'header_background_color' => '#f8f9fa',
                'header_text_color' => '#333333',
                'footer_background_color' => '#f8f9fa',
                'footer_text_color' => '#333333',
                'footer_text' => '© ' . date('Y') . ' ' . get_bloginfo('name') . '. All rights reserved.',
                'email_width' => 600,
                'border_radius' => 8,
                'box_shadow' => 'light'
            );
        }
        
        return $settings;
    }
    
    /**
     * Save email template settings
     */
    public static function save_email_template_settings($settings) {
        global $wpdb;
        
        $table_email_template = $wpdb->prefix . 'bcf_email_template';
        
        // Sanitize and validate settings
        $sanitized_settings = array(
            'template_type' => sanitize_text_field($settings['template_type'] ?? 'default'),
            'custom_html_template' => $settings['custom_html_template'] ?? '',
            'logo_url' => sanitize_url($settings['logo_url'] ?? ''),
            'header_text' => sanitize_text_field($settings['header_text'] ?? ''),
            'background_color' => sanitize_hex_color($settings['background_color'] ?? '#ffffff'),
            'text_color' => sanitize_hex_color($settings['text_color'] ?? '#333333'),
            'header_background_color' => sanitize_hex_color($settings['header_background_color'] ?? '#f8f9fa'),
            'header_text_color' => sanitize_hex_color($settings['header_text_color'] ?? '#333333'),
            'footer_background_color' => sanitize_hex_color($settings['footer_background_color'] ?? '#f8f9fa'),
            'footer_text_color' => sanitize_hex_color($settings['footer_text_color'] ?? '#333333'),
            'footer_text' => wp_kses_post($settings['footer_text'] ?? ''),
            'email_width' => intval($settings['email_width'] ?? 600),
            'border_radius' => intval($settings['border_radius'] ?? 8),
            'box_shadow' => sanitize_text_field($settings['box_shadow'] ?? 'light')
        );
        
        // Check if record exists
        $existing = $wpdb->get_var("SELECT id FROM $table_email_template ORDER BY id DESC LIMIT 1");
        
        if ($existing) {
            // Update existing record
            $result = $wpdb->update(
                $table_email_template,
                $sanitized_settings,
                array('id' => $existing)
            );
        } else {
            // Insert new record
            $result = $wpdb->insert($table_email_template, $sanitized_settings);
        }
        
        return $result !== false;
    }
    
    /**
     * Reset email template settings to defaults
     */
    public static function reset_email_template_settings() {
        global $wpdb;
        
        $table_email_template = $wpdb->prefix . 'bcf_email_template';
        
        // Delete all records
        $wpdb->query("DELETE FROM $table_email_template");
        
        // Insert default settings
        return self::insert_default_email_template();
    }
    
    /**
     * Get email settings
     */
    public static function get_email_settings() {
        global $wpdb;
        
        $table_email_settings = $wpdb->prefix . 'bcf_email_settings';
        
        $settings = $wpdb->get_row("SELECT * FROM $table_email_settings ORDER BY id DESC LIMIT 1", ARRAY_A);
        
        if (!$settings) {
            // Return default settings if no record exists
            $settings = array(
                'email_method' => 'wp_mail',
                'smtp_host' => '',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'smtp_username' => '',
                'smtp_password' => '',
                'from_email' => get_option('admin_email'),
                'from_name' => get_bloginfo('name')
            );
        }
        
        return $settings;
    }
    
    /**
     * Save email settings
     */
    public static function save_email_settings($settings) {
        global $wpdb;
        
        $table_email_settings = $wpdb->prefix . 'bcf_email_settings';
        
        // Sanitize and validate settings
        $sanitized_settings = array(
            'email_method' => sanitize_text_field($settings['email_method'] ?? 'wp_mail'),
            'smtp_host' => sanitize_text_field($settings['smtp_host'] ?? ''),
            'smtp_port' => intval($settings['smtp_port'] ?? 587),
            'smtp_encryption' => sanitize_text_field($settings['smtp_encryption'] ?? 'tls'),
            'smtp_username' => sanitize_text_field($settings['smtp_username'] ?? ''),
            'smtp_password' => $settings['smtp_password'] ?? '', // Don't sanitize password
            'from_email' => sanitize_email($settings['from_email'] ?? get_option('admin_email')),
            'from_name' => sanitize_text_field($settings['from_name'] ?? get_bloginfo('name'))
        );
        
        // Check if record exists
        $existing = $wpdb->get_var("SELECT id FROM $table_email_settings ORDER BY id DESC LIMIT 1");
        
        if ($existing) {
            // Update existing record
            $result = $wpdb->update(
                $table_email_settings,
                $sanitized_settings,
                array('id' => $existing)
            );
        } else {
            // Insert new record
            $result = $wpdb->insert($table_email_settings, $sanitized_settings);
        }
        
        return $result !== false;
    }
    
    /**
     * Drop all plugin database tables
     */
    public static function drop_tables() {
        global $wpdb;
        
        // Disable foreign key checks completely
        $wpdb->query("SET FOREIGN_KEY_CHECKS = 0");
        
        // List of all plugin tables
        $tables = array(
            $wpdb->prefix . 'bcf_submissions',
            $wpdb->prefix . 'bcf_logs',
            $wpdb->prefix . 'bcf_email_template',
            $wpdb->prefix . 'bcf_email_settings',
            $wpdb->prefix . 'bcf_forms'
        );
        
        // Drop each table with error handling
        foreach ($tables as $table) {
            $result = $wpdb->query("DROP TABLE IF EXISTS $table");
            if ($result === false) {
                error_log("Failed to drop table: $table");
            }
        }
        
        // Re-enable foreign key checks
        $wpdb->query("SET FOREIGN_KEY_CHECKS = 1");
    }
}