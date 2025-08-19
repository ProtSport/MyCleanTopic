<?php
/**
 * Blacklist management class
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Blacklist {
    
    private $table_name;
    
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'bcf_blacklist';
        $this->create_blacklist_table();
        
        add_action('wp_ajax_bcf_export_blacklist', array($this, 'bcf_export_blacklist'));
    }
    
    /**
     * Create blacklist table if it doesn't exist
     */
    private function create_blacklist_table() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE {$this->table_name} (
            id int(11) NOT NULL AUTO_INCREMENT,
            ip_address VARCHAR(45) NOT NULL,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY ip_address (ip_address)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Add IP address to blacklist
     */
    public function add_ip($ip_address, $description = '') {
        global $wpdb;
        
        // Validate IP address
        if (!filter_var($ip_address, FILTER_VALIDATE_IP)) {
            return new WP_Error('invalid_ip', __('Invalid IP address format', 'b-contact-form'));
        }
        
        // Check if IP already exists
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$this->table_name} WHERE ip_address = %s",
            $ip_address
        ));
        
        if ($existing) {
            return new WP_Error('ip_exists', __('IP address already exists in blacklist', 'b-contact-form'));
        }
        
        $result = $wpdb->insert(
            $this->table_name,
            array(
                'ip_address' => $ip_address,
                'description' => sanitize_textarea_field($description)
            ),
            array('%s', '%s')
        );
        
        if ($result === false) {
            return new WP_Error('db_error', __('Failed to add IP to blacklist', 'b-contact-form'));
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Remove IP address from blacklist
     */
    public function remove_ip($id) {
        global $wpdb;
        
        $result = $wpdb->delete(
            $this->table_name,
            array('id' => intval($id)),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Update IP address description
     */
    public function update_ip($id, $description) {
        global $wpdb;
        
        $result = $wpdb->update(
            $this->table_name,
            array('description' => sanitize_textarea_field($description)),
            array('id' => intval($id)),
            array('%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Get all blacklisted IPs
     */
    public function get_all_ips() {
        global $wpdb;
        
        return $wpdb->get_results(
            "SELECT * FROM {$this->table_name} ORDER BY created_at DESC",
            ARRAY_A
        );
    }
    
    /**
     * Check if IP is blacklisted
     */
    public function is_ip_blacklisted($ip_address) {
        global $wpdb;
        
        $result = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$this->table_name} WHERE ip_address = %s",
            $ip_address
        ));
        
        return $result !== null;
    }
    
    /**
     * Get blacklisted IP by ID
     */
    public function get_ip_by_id($id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE id = %d",
            intval($id)
        ), ARRAY_A);
    }
    
    /**
     * Render blacklist page
     */
    public function render_blacklist_page() {
        // Handle form submissions
        $this->handle_form_submissions();
        
        // Get all blacklisted IPs
        $blacklisted_ips = $this->get_all_ips();
        
        echo '<div class="wrap">';
        echo '<h1>' . __('IP Blacklist Management', 'b-contact-form') . '</h1>';
        
        // Add new IP form
        $this->render_add_ip_form();
        
        // Import/Export section
        $this->render_import_export_section();
        
        // Display existing blacklisted IPs
        $this->render_blacklist_table($blacklisted_ips);
        
        echo '</div>';
        
        // Enqueue scripts and styles
        $this->enqueue_assets();
    }
    
    /**
     * Handle form submissions
     */
    private function handle_form_submissions() {
        if (!isset($_POST['bcf_blacklist_nonce']) || !wp_verify_nonce($_POST['bcf_blacklist_nonce'], 'bcf_blacklist_action')) {
            return;
        }
        
        $action = isset($_POST['bcf_action']) ? sanitize_text_field($_POST['bcf_action']) : '';
        
        switch ($action) {
            case 'add_ip':
                $this->handle_add_ip();
                break;
            case 'remove_ip':
                $this->handle_remove_ip();
                break;
            case 'update_ip':
                $this->handle_update_ip();
                break;
            case 'import_blacklist':
                $this->handle_import_blacklist();
                break;
        }
    }
    
    /**
     * Handle add IP submission
     */
    private function handle_add_ip() {
        $ip_address = isset($_POST['ip_address']) ? sanitize_text_field($_POST['ip_address']) : '';
        $description = isset($_POST['description']) ? sanitize_textarea_field($_POST['description']) : '';
        
        if (empty($ip_address)) {
            echo '<div class="notice notice-error"><p>' . __('IP address is required', 'b-contact-form') . '</p></div>';
            return;
        }
        
        $result = $this->add_ip($ip_address, $description);
        
        if (is_wp_error($result)) {
            echo '<div class="notice notice-error"><p>' . esc_html($result->get_error_message()) . '</p></div>';
        } else {
            echo '<div class="notice notice-success"><p>' . __('IP address added to blacklist successfully', 'b-contact-form') . '</p></div>';
        }
    }
    
    /**
     * Handle remove IP submission
     */
    private function handle_remove_ip() {
        $id = isset($_POST['ip_id']) ? intval($_POST['ip_id']) : 0;
        
        if ($id > 0) {
            $result = $this->remove_ip($id);
            if ($result) {
                echo '<div class="notice notice-success"><p>' . __('IP address removed from blacklist successfully', 'b-contact-form') . '</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>' . __('Failed to remove IP address', 'b-contact-form') . '</p></div>';
            }
        }
    }
    
    /**
     * Handle update IP submission
     */
    private function handle_update_ip() {
        $id = isset($_POST['ip_id']) ? intval($_POST['ip_id']) : 0;
        $description = isset($_POST['description']) ? sanitize_textarea_field($_POST['description']) : '';
        
        if ($id > 0) {
            $result = $this->update_ip($id, $description);
            if ($result) {
                echo '<div class="notice notice-success"><p>' . __('IP address description updated successfully', 'b-contact-form') . '</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>' . __('Failed to update IP address description', 'b-contact-form') . '</p></div>';
            }
        }
    }
    
    /**
     * Render add IP form
     */
    private function render_add_ip_form() {
        echo '<div class="bcf-add-ip-form">';
        echo '<h2>' . __('Add New IP Address', 'b-contact-form') . '</h2>';
        
        echo '<form method="post" action="">';
        wp_nonce_field('bcf_blacklist_action', 'bcf_blacklist_nonce');
        echo '<input type="hidden" name="bcf_action" value="add_ip">';
        
        echo '<table class="form-table">';
        echo '<tr>';
        echo '<th scope="row"><label for="ip_address">' . __('IP Address', 'b-contact-form') . '</label></th>';
        echo '<td><input type="text" id="ip_address" name="ip_address" class="regular-text" required placeholder="192.168.1.1"></td>';
        echo '</tr>';
        echo '<tr>';
        echo '<th scope="row"><label for="description">' . __('Description', 'b-contact-form') . '</label></th>';
        echo '<td><textarea id="description" name="description" class="large-text" rows="3" placeholder="' . __('Reason for blocking (e.g., spam, bot, etc.)', 'b-contact-form') . '"></textarea></td>';
        echo '</tr>';
        echo '</table>';
        
        echo '<p class="submit">';
        echo '<input type="submit" name="submit" id="submit" class="button button-primary" value="' . __('Add to Blacklist', 'b-contact-form') . '">';
        echo '</p>';
        
        echo '</form>';
        echo '</div>';
    }
    
    /**
     * Render blacklist table
     */
    private function render_blacklist_table($blacklisted_ips) {
        echo '<div class="bcf-blacklist-table">';
        echo '<h2>' . __('Blacklisted IP Addresses', 'b-contact-form') . '</h2>';
        
        echo '<div class="bcf-sync-blacklist">';
        echo '<button class="button button-primary" id="bcf-sync-blacklist">' . __('Sync Blacklist', 'b-contact-form') . '</button>';
        echo '</div>';
        
        if (empty($blacklisted_ips)) {
            echo '<p>' . __('No IP addresses are currently blacklisted.', 'b-contact-form') . '</p>';
            echo '</div>';
            return;
        }
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>' . __('IP Address', 'b-contact-form') . '</th>';
        echo '<th>' . __('Description', 'b-contact-form') . '</th>';
        echo '<th>' . __('Added Date', 'b-contact-form') . '</th>';
        echo '<th>' . __('Actions', 'b-contact-form') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($blacklisted_ips as $ip) {
            echo '<tr>';
            echo '<td><strong>' . esc_html($ip['ip_address']) . '</strong></td>';
            echo '<td>' . esc_html($ip['description']) . '</td>';
            echo '<td>' . esc_html(date('Y-m-d H:i:s', strtotime($ip['created_at']))) . '</td>';
            echo '<td>';
            
            // Edit button
            echo '<button type="button" class="button button-small edit-ip-btn" data-id="' . esc_attr($ip['id']) . '" data-description="' . esc_attr($ip['description']) . '">' . __('Edit', 'b-contact-form') . '</button> ';
            
            // Remove button
            echo '<form method="post" action="" style="display: inline;">';
            wp_nonce_field('bcf_blacklist_action', 'bcf_blacklist_nonce');
            echo '<input type="hidden" name="bcf_action" value="remove_ip">';
            echo '<input type="hidden" name="ip_id" value="' . esc_attr($ip['id']) . '">';
            echo '<button type="submit" class="button button-small button-link-delete">' . __('Remove', 'b-contact-form') . '</button>';
            echo '</form>';
            
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        
        // Edit modal
        $this->render_edit_modal();
    }
    
    /**
     * Render edit modal
     */
    private function render_edit_modal() {
        echo '<div id="edit-ip-modal" class="bcf-modal" style="display: none;">';
        echo '<div class="bcf-modal-content">';
        echo '<span class="bcf-modal-close">&times;</span>';
        echo '<h3>' . __('Edit IP Description', 'b-contact-form') . '</h3>';
        
        echo '<form method="post" action="" id="edit-ip-form">';
        wp_nonce_field('bcf_blacklist_action', 'bcf_blacklist_nonce');
        echo '<input type="hidden" name="bcf_action" value="update_ip">';
        echo '<input type="hidden" name="ip_id" id="edit_ip_id">';
        
        echo '<p>';
        echo '<label for="edit_description">' . __('Description:', 'b-contact-form') . '</label><br>';
        echo '<textarea id="edit_description" name="description" class="large-text" rows="3"></textarea>';
        echo '</p>';
        
        echo '<p class="submit">';
        echo '<input type="submit" class="button button-primary" value="' . __('Update', 'b-contact-form') . '">';
        echo '<button type="button" class="button bcf-modal-cancel">' . __('Cancel', 'b-contact-form') . '</button>';
        echo '</p>';
        
        echo '</form>';
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Enqueue assets
     */
    private function enqueue_assets() {
        wp_enqueue_style(
            'bcf-blacklist',
            BCF_PLUGIN_URL . 'assets/css/blacklist.css',
            array(),
            BCF_VERSION
        );
        
        wp_enqueue_script(
            'bcf-blacklist',
            BCF_PLUGIN_URL . 'assets/js/blacklist.js',
            array('jquery'),
            BCF_VERSION,
            true
        );
        
        // Localize script for AJAX
        wp_localize_script('bcf-blacklist', 'bcf_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bcf_export_blacklist_nonce'),
            'export_text' => __('Export to CSV', 'b-contact-form'),
            'exporting_text' => __('Exporting...', 'b-contact-form'),
            'export_success' => __('Export completed successfully!', 'b-contact-form'),
            'export_error' => __('Export failed. Please try again.', 'b-contact-form')
        ));
        
    }
    
    /**
     * Render import/export section
     */
    private function render_import_export_section() {
        echo '<div class="bcf-import-export-section">';
        echo '<h2>' . __('Import/Export Blacklist', 'b-contact-form') . '</h2>';
        
        echo '<div class="bcf-import-export-buttons">';
        
        // Export button (AJAX)
        echo '<button type="button" id="bcf-export-blacklist" class="button button-secondary" style="margin-right: 10px;">' . __('Export to CSV', 'b-contact-form') . '</button>';
        echo '<br>';
        // Import form
        echo '<form method="post" action="" enctype="multipart/form-data" style="display: inline-block;">';
        wp_nonce_field('bcf_blacklist_action', 'bcf_blacklist_nonce');
        echo '<input type="submit" class="button button-secondary" value="' . __('Import from CSV', 'b-contact-form') . '">';
        echo '<input type="hidden" name="bcf_action" value="import_blacklist">';
        echo '<input type="file" name="blacklist_file" accept=".csv" required style="margin-right: 10px;">';
        echo '</form>';
        
        echo '</div>';
        
        // Add nonce for AJAX export
        echo '<input type="hidden" id="bcf-export-nonce" value="' . wp_create_nonce('bcf_export_blacklist_nonce') . '">';
        
        echo '<p class="description">' . __('Export your blacklist to CSV file or import IP addresses from a CSV file. CSV should have columns: IP Address, Description (optional).', 'b-contact-form') . '</p>';
        echo '</div>';
    }
    
    /**
     * AJAX handler for export blacklist
     */
    public function bcf_export_blacklist() {
        if (!is_user_logged_in()) {
            wp_send_json_error(__('You must be logged in to export blacklist.', 'b-contact-form'));
            return;
        }
        
        // Check nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'bcf_export_blacklist_nonce')) {
            wp_send_json_error(__('Security check failed.', 'b-contact-form'));
            return;
        }
        
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('You do not have permission to export blacklist.', 'b-contact-form'));
            return;
        }
        
        $blacklisted_ips = $this->get_all_ips();
        
        if (empty($blacklisted_ips)) {
            wp_send_json_error(__('No IP addresses to export.', 'b-contact-form'));
            return;
        }
        
        $csv_content = '';
        $csv_content .= chr(0xEF).chr(0xBB).chr(0xBF);
        $csv_content .= $this->array_to_csv(array('IP Address', 'Description', 'Created Date'));
        
        foreach ($blacklisted_ips as $ip) {
            $csv_content .= $this->array_to_csv(array(
                $ip['ip_address'],
                $ip['description'],
                $ip['created_at']
            ));
        }
        $filename = 'blacklist_' . date('Y-m-d_H-i-s') . '.csv';
        
        wp_send_json_success(array(
            'csv_content' => $csv_content,
            'filename' => $filename
        ));
    }
    
    /**
     * Convert array to CSV line
     */
    private function array_to_csv($array) {
        $output = fopen('php://temp', 'r+');
        fputcsv($output, $array);
        rewind($output);
        $csv_line = fgets($output);
        fclose($output);
        return $csv_line;
    }
    

    
    /**
     * Handle import blacklist
     */
    private function handle_import_blacklist() {
        if (!isset($_FILES['blacklist_file']) || $_FILES['blacklist_file']['error'] !== UPLOAD_ERR_OK) {
            echo '<div class="notice notice-error"><p>' . __('Please select a valid CSV file to import.', 'b-contact-form') . '</p></div>';
            return;
        }
        
        $file = $_FILES['blacklist_file'];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($file_extension !== 'csv') {
            echo '<div class="notice notice-error"><p>' . __('Please upload a CSV file.', 'b-contact-form') . '</p></div>';
            return;
        }
        
        // Read CSV file
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            echo '<div class="notice notice-error"><p>' . __('Failed to read the uploaded file.', 'b-contact-form') . '</p></div>';
            return;
        }
        
        $imported = 0;
        $skipped = 0;
        $errors = array();
        $row_number = 0;
        
        while (($data = fgetcsv($handle)) !== false) {
            $row_number++;
            
            // Skip header row
            if ($row_number === 1) {
                continue;
            }
            
            // Validate data
            if (count($data) < 1) {
                $skipped++;
                continue;
            }
            
            $ip_address = trim($data[0]);
            $description = isset($data[1]) ? trim($data[1]) : '';
            
            // Validate IP address
            if (!filter_var($ip_address, FILTER_VALIDATE_IP)) {
                $errors[] = sprintf(__('Row %d: Invalid IP address "%s"', 'b-contact-form'), $row_number, $ip_address);
                $skipped++;
                continue;
            }
            
            // Try to add IP
            $result = $this->add_ip($ip_address, $description);
            
            if (is_wp_error($result)) {
                if ($result->get_error_code() === 'ip_exists') {
                    $skipped++;
                } else {
                    $errors[] = sprintf(__('Row %d: %s', 'b-contact-form'), $row_number, $result->get_error_message());
                    $skipped++;
                }
            } else {
                $imported++;
            }
        }
        
        fclose($handle);
        
        // Show results
        $message = sprintf(
            __('Import completed: %d imported, %d skipped.', 'b-contact-form'),
            $imported,
            $skipped
        );
        
        if ($imported > 0) {
            echo '<div class="notice notice-success"><p>' . $message . '</p></div>';
        } else {
            echo '<div class="notice notice-warning"><p>' . $message . '</p></div>';
        }
        
        if (!empty($errors)) {
            echo '<div class="notice notice-error"><p><strong>' . __('Errors:', 'b-contact-form') . '</strong></p><ul>';
            foreach ($errors as $error) {
                echo '<li>' . esc_html($error) . '</li>';
            }
            echo '</ul></div>';
        }
    }
}
