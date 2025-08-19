<?php
/**
 * Email Manager Page class
 * Handles displaying and managing sent emails from contact forms
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Email_Manager_Page {
    
    /**
     * Items per page for pagination
     */
    private $per_page = 10;
    
    /**
     * Constructor
     */
    public function __construct() {
        // Constructor
    }
    
    /**
     * Render Email Manager page with settings and test functionality
     */
    public function render_email_manager_page() {
        $email_settings = $this->get_email_settings();
        
        echo '<div class="wrap">';
        echo '<h1>' . __('Email Manager', 'b-contact-form') . '</h1>';
        echo '<p>' . __('Configure email sending settings and test your email configuration.', 'b-contact-form') . '</p>';
        
        echo '<div class="bcf-email-manager-container">';
        echo '<div class="bcf-email-settings">';
        $this->render_email_settings_form($email_settings);
        echo '</div>';
        
        echo '<div class="bcf-email-test">';
        $this->render_test_email_section();
        echo '</div>';
        echo '</div>';
        
        echo '</div>';
        
        $this->enqueue_email_manager_assets();
    }
    
    /**
     * Get email settings from database
     */
    private function get_email_settings() {
        return BCF_Database::get_email_settings();
    }
    
    /**
     * Render the Email Manager page
     */
    public function render() {
        // Handle form submission for form selection
        $selected_form_id = $this->get_selected_form_id();
        $current_page = $this->get_current_page();
        $offset = ($current_page - 1) * $this->per_page;
        
        echo '<div class="wrap">';
        echo '<h1>' . __('Email Manager', 'b-contact-form') . '</h1>';
        
        // Form selector
        $this->render_form_selector($selected_form_id);
        
        // Display submissions if form is selected
        if ($selected_form_id) {
            $this->render_submissions_table($selected_form_id, $offset);
            $this->render_pagination($selected_form_id, $current_page);
        } else {
            echo '<div class="notice notice-info">';
            echo '<p>' . __('Please select a contact form to view sent emails.', 'b-contact-form') . '</p>';
            echo '</div>';
        }
        
        echo '</div>';
    }
    
    /**
     * Get selected form ID from request
     */
    private function get_selected_form_id() {
        return isset($_GET['form_id']) ? intval($_GET['form_id']) : null;
    }
    
    /**
     * Get current page number
     */
    private function get_current_page() {
        return isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    }
    

    
    /**
     * Get selected date from from request
     */
    private function get_selected_date_from() {
        return isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
    }
    
    /**
     * Get selected status from request
     */
    private function get_selected_status() {
        return isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
    }
    
    /**
     * Get status label
     */
    private function get_status_label($status) {
        $labels = array(
            'delivered' => __('Delivered', 'b-contact-form'),
            'not_delivered' => __('Not Delivered', 'b-contact-form')
        );
        
        return isset($labels[$status]) ? $labels[$status] : $status;
    }
    
    /**
     * Get selected date to from request
     */
    private function get_selected_date_to() {
        return isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
    }
    
    /**
     * Get filtered count for pagination
     */
    private function get_filtered_count($form_id, $status = '', $date_from = '', $date_to = '') {
        global $wpdb;
        $table_submissions = $wpdb->prefix . 'bcf_submissions';
        
        $where_conditions = array("form_id = %d");
        $where_values = array($form_id);
        
        if (!empty($status)) {
            $where_conditions[] = "status = %s";
            $where_values[] = $status;
        }
        
        if (!empty($date_from)) {
            $where_conditions[] = "DATE(submission_time) >= %s";
            $where_values[] = $date_from;
        }
        
        if (!empty($date_to)) {
            $where_conditions[] = "DATE(submission_time) <= %s";
            $where_values[] = $date_to;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        $sql = "SELECT COUNT(*) FROM $table_submissions WHERE $where_clause";
        
        return $wpdb->get_var($wpdb->prepare($sql, $where_values));
    }
    

    
    /**
     * Render form selector dropdown
     */
    private function render_form_selector($selected_form_id) {
        $forms = BCF_Database::get_forms();
        
        // Get filter values
        $selected_status = $this->get_selected_status();
        $selected_date_from = $this->get_selected_date_from();
        $selected_date_to = $this->get_selected_date_to();
        
        echo '<div class="tablenav top">';
        echo '<div class="alignleft actions">';
        echo '<form method="get" action="" class="bcf-filter-form">';
        echo '<input type="hidden" name="page" value="bcf-list-of-all-forms" />';
        
        // Form selector
        echo '<select name="form_id" id="form-selector" style="margin-right: 10px;">';
        echo '<option value="">' . __('Select Contact Form', 'b-contact-form') . '</option>';
        
        foreach ($forms as $form) {
            $selected = ($selected_form_id == $form['id']) ? 'selected' : '';
            echo '<option value="' . esc_attr($form['id']) . '" ' . $selected . '>';
            echo esc_html($form['title'] ? $form['title'] : $form['name']);
            echo '</option>';
        }
        echo '</select>';
        
        // Status filter
        echo '<select name="status" id="status-filter" style="margin-right: 10px;">';
        echo '<option value="">' . __('All Statuses', 'b-contact-form') . '</option>';
        echo '<option value="delivered"' . ($selected_status === 'delivered' ? ' selected' : '') . '>' . __('Delivered', 'b-contact-form') . '</option>';
        echo '<option value="not_delivered"' . ($selected_status === 'not_delivered' ? ' selected' : '') . '>' . __('Not Delivered', 'b-contact-form') . '</option>';
        echo '</select>';
        
        // Date range filters
        echo '<label for="date-from" class="date-from" style="margin-right: 5px;">' . __('From:', 'b-contact-form') . '</label>';
        echo '<input type="date" name="date_from" id="date-from" value="' . esc_attr($selected_date_from) . '" style="margin-right: 10px;">';
        
        echo '<label for="date-to" class="date-from" style="margin-right: 5px;">' . __('To:', 'b-contact-form') . '</label>';
        echo '<input type="date" name="date_to" id="date-to" value="' . esc_attr($selected_date_to) . '" style="margin-right: 10px;">';
        
        echo '<input type="submit" class="button action" value="' . __('Filter', 'b-contact-form') . '" />';
        echo '<a href="' . admin_url('admin.php?page=bcf-list-of-all-forms') . '" class="button" style="margin-left: 5px;">' . __('Clear Filters', 'b-contact-form') . '</a>';
        echo '</form>';
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Render submissions table
     */
    private function render_submissions_table($form_id, $offset) {
        // Get filter values
        $status = $this->get_selected_status();
        $date_from = $this->get_selected_date_from();
        $date_to = $this->get_selected_date_to();
        
        $submissions = BCF_Database::get_submissions($form_id, $this->per_page, $offset, $status, $date_from, $date_to);
        
        // Get total count for display
        $total_count = $this->get_filtered_count($form_id, $status, $date_from, $date_to);
        
        // Show results count
        echo '<div class="bcf-results-info" style="margin: 20px 0; padding: 10px; background: #f9f9f9; border-left: 4px solid #0073aa;">';
        echo '<strong>' . sprintf(__('Showing %d of %d results', 'b-contact-form'), count($submissions), $total_count) . '</strong>';
        
        // Show active filters
        $active_filters = array();
        if ($status) $active_filters[] = __('Status: ', 'b-contact-form') . $this->get_status_label($status);
        if ($date_from) $active_filters[] = __('From: ', 'b-contact-form') . $date_from;
        if ($date_to) $active_filters[] = __('To: ', 'b-contact-form') . $date_to;
        
        echo '</div>';
        
        if (empty($submissions)) {
            echo '<div class="notice notice-warning">';
            echo '<p>' . __('No emails found for this form with the current filters.', 'b-contact-form') . '</p>';
            echo '</div>';
            return;
        }
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th scope="col">' . __('ID', 'b-contact-form') . '</th>';
        echo '<th scope="col">' . __('Submission Date', 'b-contact-form') . '</th>';
        echo '<th scope="col">' . __('Form Data', 'b-contact-form') . '</th>';
        echo '<th scope="col">' . __('IP Address', 'b-contact-form') . '</th>';
        echo '<th scope="col">' . __('User Agent', 'b-contact-form') . '</th>';
        echo '<th scope="col">' . __('Actions', 'b-contact-form') . '</th>';
        echo '<th scope="col">' . __('Status', 'b-contact-form') . '</th>';
        echo '<th scope="col">' . __('Logs', 'b-contact-form') . '</th>';
        echo '<th scope="col">' . __('Resend', 'b-contact-form') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($submissions as $submission) {
            echo '<tr>';
            echo '<td>' . esc_html($submission['id']) . '</td>';
            echo '<td>' . esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($submission['submission_time']))) . '</td>';
            echo '<td>';
            $this->render_form_data_preview($submission['form_data']);
            echo '</td>';
            echo '<td>' . (!empty($submission['user_ip']) ? esc_html($submission['user_ip']) : '-') . '</td>';
            echo '<td>' . (!empty($submission['user_agent']) ? esc_html(substr($submission['user_agent'], 0, 50)) . '...' : '-') . '</td>';
            echo '<td>';
            echo '<a href="#" class="button button-small view-details" data-submission-id="' . esc_attr($submission['id']) . '">' . __('View Details', 'b-contact-form') . '</a>';
            echo '</td>';
            echo '<td>' . esc_html($this->get_status_label($submission['status'])) . '</td>';
            echo '<td>';
            echo $submission['logs'] ?? '';
            echo '</td>';
            if ($submission['status'] === 'not_delivered') {
                echo '<td><a href="#" class="button button-small resend-email" data-submission-id="' . esc_attr($submission['id']) . '">' . __('Resend', 'b-contact-form') . '</a></td>';
            } else {
                echo '<td>-</td>';
            }
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        
        // Add modal for viewing full details
        $this->render_details_modal();
    }
    
    
    /**
     * Render form data preview
     */
    private function render_form_data_preview($form_data_json) {
        $form_data = json_decode($form_data_json, true);
        
        if (!$form_data) {
            echo '<em>' . __('No data', 'b-contact-form') . '</em>';
            return;
        }
        
        $preview_items = array_slice($form_data, 0, 2);
        
        foreach ($preview_items as $key => $value) {
            echo '<strong>' . esc_html($key) . ':</strong> ';
            echo esc_html(is_array($value) ? implode(', ', $value) : substr($value, 0, 50));
            echo '<br/>';
        }
        
        if (count($form_data) > 2) {
            echo '<em>' . sprintf(__('... and %d more fields', 'b-contact-form'), count($form_data) - 2) . '</em>';
        }
    }
    
    /**
     * Render pagination
     */
    private function render_pagination($form_id, $current_page) {
        // Get filter values
        $status = $this->get_selected_status();
        $date_from = $this->get_selected_date_from();
        $date_to = $this->get_selected_date_to();
        
        // Get total count for this form with filters
        global $wpdb;
        $table_submissions = $wpdb->prefix . 'bcf_submissions';
        
        $where_conditions = array("form_id = %d");
        $where_values = array($form_id);
        
        if (!empty($status)) {
            $where_conditions[] = "status = %s";
            $where_values[] = $status;
        }
        
        if (!empty($date_from)) {
            $where_conditions[] = "DATE(submission_time) >= %s";
            $where_values[] = $date_from;
        }
        
        if (!empty($date_to)) {
            $where_conditions[] = "DATE(submission_time) <= %s";
            $where_values[] = $date_to;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        $sql = "SELECT COUNT(*) FROM $table_submissions WHERE $where_clause";
        
        $total_items = $wpdb->get_var($wpdb->prepare($sql, $where_values));
        
        $total_pages = ceil($total_items / $this->per_page);
        
        if ($total_pages <= 1) {
            return;
        }
        
        echo '<div class="tablenav bottom">';
        echo '<div class="tablenav-pages">';
        echo '<span class="displaying-num">' . sprintf(_n('%s item', '%s items', $total_items, 'b-contact-form'), number_format_i18n($total_items)) . '</span>';
        
        // Build pagination arguments with filters
        $pagination_args = array(
            'base' => add_query_arg('paged', '%#%'),
            'format' => '',
            'prev_text' => __('&laquo; Previous'),
            'next_text' => __('Next &raquo;'),
            'total' => $total_pages,
            'current' => $current_page,
            'add_args' => array(
                'form_id' => $form_id,
                'status' => $status,
                'date_from' => $date_from,
                'date_to' => $date_to
            )
        );
        
        echo paginate_links($pagination_args);
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Render modal for viewing submission details
     */
    private function render_details_modal() {
        ?>
        <div id="submission-details-modal" style="display: none;">
            <div class="modal-overlay"></div>
            <div class="modal-content">
                <div class="modal-header">
                    <h3><?php _e('Submission Details', 'b-contact-form'); ?></h3>
                    <button type="button" class="modal-close"></button>
                </div>
                <div class="modal-body">
                    <div id="submission-details-content">
                        <?php _e('Loading...', 'b-contact-form'); ?>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        // Передача nonce для Email Manager
        if (typeof bcfAdmin === 'undefined') {
            window.bcfAdmin = {};
        }
        bcfAdmin.emailManagerNonce = '<?php echo wp_create_nonce('bcf_submission_details'); ?>';
        </script>
        <?php
    }
    
    /**
     * Render email settings form
     */
    private function render_email_settings_form($settings) {
        echo '<div class="bcf-settings-section">';
        echo '<h2>' . __('Email Sending Settings', 'b-contact-form') . '</h2>';
        
        echo '<form method="post" action="" id="bcf-email-settings-form">';
        
        // Priority Method Selection
        echo '<div class="bcf-priority-method">';
        echo '<table class="form-table">';
        echo '<tr>';
        echo '<th scope="row"><label for="priority_method">' . __('Priority Sending Method', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<select id="priority_method" name="priority_method" class="regular-text">';
        echo '<option value="smtp-wpmail"' . selected($settings['priority_method'] ?? 'smtp-wpmail', 'smtp-wpmail', false) . '>' . __('SMTP → wp_mail → Centralized Server', 'b-contact-form') . '</option>';
        echo '<option value="centralized-server"' . selected($settings['priority_method'] ?? 'smtp-wpmail', 'centralized-server', false) . '>' . __('Centralized Server → SMTP → wp_mail', 'b-contact-form') . '</option>';
        echo '</select>';
        echo '<p class="description">' . __('Choose the priority order for email sending methods. If one method fails, the system will try the next method in the sequence.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        echo '</table>';
        echo '</div>';
        
        // Email Method Tabs
        echo '<div class="bcf-email-tabs">';
        echo '<div class="bcf-tab-nav">';
        echo '<button type="button" class="bcf-tab-button active" data-tab="smtp-wpmail">' . __('SMTP/wp_mail', 'b-contact-form') . '</button>';
        echo '<button type="button" class="bcf-tab-button" data-tab="centralized-server">' . __('Centralized Server', 'b-contact-form') . '</button>';
        echo '</div>';
        
        // SMTP/wp_mail Tab Content
        echo '<div class="bcf-tab-content active" data-tab="smtp-wpmail">';
        echo '<table class="form-table">';
        
        // Email Method Selection (hidden field)
        echo '<input type="hidden" id="email_method" name="email_method" value="' . esc_attr($settings['email_method'] ?? 'wp_mail') . '">';
        
        // SMTP Host
        echo '<tr>';
        echo '<th scope="row"><label for="smtp_host">' . __('SMTP Host', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="text" id="smtp_host" name="smtp_host" value="' . esc_attr($settings['smtp_host'] ?? '') . '" class="regular-text" placeholder="smtp.gmail.com" />';
        echo '<p class="description">' . __('SMTP server hostname (e.g., smtp.gmail.com, smtp.yahoo.com)', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // SMTP Port
        echo '<tr>';
        echo '<th scope="row"><label for="smtp_port">' . __('SMTP Port', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="number" id="smtp_port" name="smtp_port" value="' . esc_attr($settings['smtp_port'] ?? '587') . '" class="small-text" min="1" max="65535" />';
        echo '<p class="description">' . __('SMTP port (587 for TLS, 465 for SSL, 25 for unencrypted)', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // SMTP Encryption
        echo '<tr>';
        echo '<th scope="row"><label for="smtp_encryption">' . __('Encryption', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<select id="smtp_encryption" name="smtp_encryption" class="regular-text">';
        echo '<option value="tls"' . selected($settings['smtp_encryption'] ?? 'tls', 'tls', false) . '>' . __('TLS', 'b-contact-form') . '</option>';
        echo '<option value="ssl"' . selected($settings['smtp_encryption'] ?? 'tls', 'ssl', false) . '>' . __('SSL', 'b-contact-form') . '</option>';
        echo '<option value="none"' . selected($settings['smtp_encryption'] ?? 'tls', 'none', false) . '>' . __('None', 'b-contact-form') . '</option>';
        echo '</select>';
        echo '<p class="description">' . __('Encryption method for SMTP connection', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // SMTP Username
        echo '<tr>';
        echo '<th scope="row"><label for="smtp_username">' . __('SMTP Username', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="text" id="smtp_username" name="smtp_username" value="' . esc_attr($settings['smtp_username'] ?? '') . '" class="regular-text" />';
        echo '<p class="description">' . __('SMTP username (usually your email address)', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // SMTP Password
        echo '<tr>';
        echo '<th scope="row"><label for="smtp_password">' . __('SMTP Password', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="password" id="smtp_password" name="smtp_password" value="' . esc_attr($settings['smtp_password'] ?? '') . '" class="regular-text" />';
        echo '<p class="description">' . __('SMTP password or app password', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // From Email
        echo '<tr>';
        echo '<th scope="row"><label for="from_email">' . __('From Email', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="email" id="from_email" name="from_email" value="' . esc_attr($settings['from_email'] ?? get_option('admin_email')) . '" class="regular-text" />';
        echo '<p class="description">' . __('Email address that will appear as the sender', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // From Name
        echo '<tr>';
        echo '<th scope="row"><label for="from_name">' . __('From Name', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="text" id="from_name" name="from_name" value="' . esc_attr($settings['from_name'] ?? get_bloginfo('name')) . '" class="regular-text" />';
        echo '<p class="description">' . __('Name that will appear as the sender', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        echo '</table>';
        echo '</div>';
        
        // Centralized Server Tab Content
        echo '<div class="bcf-tab-content" data-tab="centralized-server">';
        echo '<table class="form-table">';
        
        // Centralized Server settings will go here
        echo '<tr>';
        echo '<th scope="row"><label for="centralized_server_url">' . __('Server URL', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="url" id="centralized_server_url" name="centralized_server_url" value="' . esc_attr($settings['centralized_server_url'] ?? '') . '" class="regular-text" placeholder="https://your-server.com/api/send-email" />';
        echo '<p class="description">' . __('URL of your centralized email server', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<th scope="row"><label for="centralized_server_api_key">' . __('API Key', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="text" id="centralized_server_api_key" name="centralized_server_api_key" value="' . esc_attr($settings['centralized_server_api_key'] ?? '') . '" class="regular-text" />';
        echo '<p class="description">' . __('API key for authentication with the centralized server', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        echo '</table>';
        echo '</div>';
        
        echo '</div>'; // Close bcf-email-tabs
        
        echo '<p class="submit">';
        echo '<input type="submit" name="submit" id="submit" class="button button-primary" value="' . __('Save Email Settings', 'b-contact-form') . '">';
        echo '<span class="spinner" style="float: none; margin-left: 10px;"></span>';
        echo '</p>';
        
        echo '</form>';
        echo '</div>';
    }
    
    /**
     * Render test email section
     */
    private function render_test_email_section() {
        echo '<div class="bcf-test-section">';
        echo '<h2>' . __('Test Email Configuration', 'b-contact-form') . '</h2>';
        echo '<p>' . __('Send a test email to verify your email configuration is working correctly.', 'b-contact-form') . '</p>';
        
        echo '<form method="post" action="" id="bcf-test-email-form">';
        
        // Test Email Address
        echo '<div class="form-container">';
        echo '<div class="form-field">';
        echo '<div class="field-label"><label for="test_email"><strong>Email Address</strong></label></div>';
        echo '<div class="field-content">';
        echo '<input type="email" id="test_email" name="test_email" value="' . esc_attr(get_option('admin_email')) . '" class="regular-email-field" required />';
        echo '<p class="description">Email address to send the test email to</p>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        
        echo '<p class="submit">';
        echo '<button type="submit" id="send_test_email" class="button button-secondary">' . __('Send Test Email', 'b-contact-form') . '</button>';
        echo '<span class="spinner" style="float: none; margin-left: 10px;"></span>';
        echo '</p>';
        
        echo '</form>';
        
        echo '<div id="test_email_result" style="display: none;"></div>';
        echo '</div>';
    }
    
    /**
     * Enqueue assets for email manager page
     */
    private function enqueue_email_manager_assets() {
        wp_enqueue_script('bcf-email-manager', BCF_PLUGIN_URL . 'assets/js/email-manager.js', array('jquery'), BCF_VERSION, true);
        wp_enqueue_style('bcf-email-manager', BCF_PLUGIN_URL . 'assets/css/email-manager.css', array(), BCF_VERSION);
    }
}