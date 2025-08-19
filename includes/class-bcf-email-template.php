<?php
/**
 * Email Template Management Class
 * Handles email template design settings
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Email_Template {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_ajax_bcf_save_email_template', array($this, 'bcf_save_email_template'));
        add_action('wp_ajax_bcf_get_default_html_template', array($this, 'bcf_get_default_html_template'));
    }
    
    /**
     * Render the email template page
     */
    public function render() {
        $settings = $this->get_template_settings();
        
        echo '<div class="wrap">';
        echo '<h1 class="wp-heading-inline">' . __('Email Template Settings', 'b-contact-form') . '</h1>';
        echo '<p class="description">' . __('Configure the design of your email templates. These settings will be applied to all outgoing emails.', 'b-contact-form') . '</p>';
        
        echo '<div class="bcf-email-template-container">';
        echo '<div class="bcf-template-settings">';
        $this->render_settings_form($settings);
        echo '</div>';
        
        echo '<div class="bcf-template-preview">';
        $this->render_preview($settings);
        echo '</div>';
        echo '</div>';
        
        echo '</div>';
        
        // Enqueue necessary scripts and styles
        $this->enqueue_assets();
    }
    
    /**
     * Render settings form
     */
    private function render_settings_form($settings) {
        echo '<form method="post" action="" id="bcf-email-template-form">';
        echo '<table class="form-table">';

        // Template Type Selection
        echo '<tr>';
        echo '<th scope="row"><label for="template_type">' . __('Template Type', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<select id="template_type" name="template_type" class="regular-text">';
        echo '<option value="custom_view" ' . selected($settings['template_type'] ?? 'custom_view', 'custom_view', false) . '>' . __('Custom View', 'b-contact-form') . '</option>';
        echo '<option value="custom_html" ' . selected($settings['template_type'] ?? 'custom_view', 'custom_html', false) . '>' . __('Custom HTML', 'b-contact-form') . '</option>';
        echo '</select>';
        echo '<p class="description">' . __('Choose between Custom View (form-based) or Custom HTML (code-based) template.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';

        // Custom HTML Template Field
        echo '<tr id="custom_html_field" style="display: none;">';
        echo '<th scope="row"><label for="custom_html_template">' . __('Custom HTML Template', 'b-contact-form') . '</label></th>';
        echo '<td>';
        $default_html = $this->get_default_html_template();
        $custom_html = $settings['custom_html_template'] ?? $default_html;
        echo '<div class="ace-editor-wrapper">';
        echo '<div id="ace-editor-container" style="height: 400px;"></div>';
        echo '</div>';
        echo '<textarea id="custom_html_template" name="custom_html_template" style="display: none;">' . esc_textarea($custom_html) . '</textarea>';
        echo '<p class="description">' . __('Enter your custom HTML template. Use %content% placeholder for the email content.', 'b-contact-form') . '</p>';
        echo '<p><button type="button" id="reset_html_template" class="button">' . __('Reset to Default', 'b-contact-form') . '</button></p>';
        echo '</td>';
        echo '</tr>';

        // Logo/Header Section
        echo '<tbody class="email-template-settings">';
        echo '<tr><th colspan="2"><h3>' . __('Header Settings', 'b-contact-form') . '</h3></th></tr>';
        
        // Logo URL
        echo '<tr>';
        echo '<th scope="row"><label for="logo_url">' . __('Logo URL', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="url" id="logo_url" name="logo_url" value="' . esc_attr($settings['logo_url'] ?? '') . '" class="regular-text" />';
        echo '<p class="description">' . __('Enter the URL of your logo image. Leave empty to use text header.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Header Text
        echo '<tr>';
        echo '<th scope="row"><label for="header_text">' . __('Header Text', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="text" id="header_text" name="header_text" value="' . esc_attr($settings['header_text'] ?? get_bloginfo('name')) . '" class="regular-text" />';
        echo '<p class="description">' . __('Text to display as header if no logo is provided.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Colors Section
        echo '<tr><th colspan="2"><h3>' . __('Color Settings', 'b-contact-form') . '</h3></th></tr>';
        
        // Background Color
        echo '<tr>';
        echo '<th scope="row"><label for="background_color">' . __('Background Color', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="color" id="background_color" name="background_color" value="' . esc_attr($settings['background_color'] ?? '#ffffff') . '" />';
        echo '<p class="description">' . __('Background color of the email.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Text Color
        echo '<tr>';
        echo '<th scope="row"><label for="text_color">' . __('Text Color', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="color" id="text_color" name="text_color" value="' . esc_attr($settings['text_color'] ?? '#333333') . '" />';
        echo '<p class="description">' . __('Color of the main text content.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Header Background Color
        echo '<tr>';
        echo '<th scope="row"><label for="header_background_color">' . __('Header Background Color', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="color" id="header_background_color" name="header_background_color" value="' . esc_attr($settings['header_background_color'] ?? '#f8f9fa') . '" />';
        echo '<p class="description">' . __('Background color of the header section.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Header Text Color
        echo '<tr>';
        echo '<th scope="row"><label for="header_text_color">' . __('Header Text Color', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="color" id="header_text_color" name="header_text_color" value="' . esc_attr($settings['header_text_color'] ?? '#333333') . '" />';
        echo '<p class="description">' . __('Color of the header text.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Footer Background Color
        echo '<tr>';
        echo '<th scope="row"><label for="footer_background_color">' . __('Footer Background Color', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="color" id="footer_background_color" name="footer_background_color" value="' . esc_attr($settings['footer_background_color'] ?? '#f8f9fa') . '" />';
        echo '<p class="description">' . __('Background color of the footer section.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Footer Text Color
        echo '<tr>';
        echo '<th scope="row"><label for="footer_text_color">' . __('Footer Text Color', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="color" id="footer_text_color" name="footer_text_color" value="' . esc_attr($settings['footer_text_color'] ?? '#333333') . '" />';
        echo '<p class="description">' . __('Color of the footer text.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Footer Text
        echo '<tr>';
        echo '<th scope="row"><label for="footer_text">' . __('Footer Text', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<textarea id="footer_text" name="footer_text" rows="3" class="large-text">' . esc_textarea($settings['footer_text'] ?? '© ' . date('Y') . ' ' . get_bloginfo('name') . '. All rights reserved.') . '</textarea>';
        echo '<p class="description">' . __('Custom text to display in the footer. You can use HTML tags.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Layout Section
        echo '<tr><th colspan="2"><h3>' . __('Layout Settings', 'b-contact-form') . '</h3></th></tr>';
        
        // Email Width
        echo '<tr>';
        echo '<th scope="row"><label for="email_width">' . __('Email Width (px)', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="number" id="email_width" name="email_width" value="' . esc_attr($settings['email_width'] ?? '600') . '" min="300" max="1200" step="10" class="small-text" />';
        echo '<p class="description">' . __('Width of the email content area in pixels. Recommended range: 300-1200px for best compatibility.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Border Radius
        echo '<tr>';
        echo '<th scope="row"><label for="border_radius">' . __('Border Radius (px)', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<input type="number" id="border_radius" name="border_radius" value="' . esc_attr($settings['border_radius'] ?? '8') . '" min="0" max="50" step="1" class="small-text" />';
        echo '<p class="description">' . __('Border radius for rounded corners.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        
        // Box Shadow
        echo '<tr>';
        echo '<th scope="row"><label for="box_shadow">' . __('Box Shadow', 'b-contact-form') . '</label></th>';
        echo '<td>';
        echo '<select id="box_shadow" name="box_shadow">';
        echo '<option value="none"' . selected($settings['box_shadow'] ?? 'light', 'none', false) . '>' . __('None', 'b-contact-form') . '</option>';
        echo '<option value="light"' . selected($settings['box_shadow'] ?? 'light', 'light', false) . '>' . __('Light', 'b-contact-form') . '</option>';
        echo '<option value="medium"' . selected($settings['box_shadow'] ?? 'light', 'medium', false) . '>' . __('Medium', 'b-contact-form') . '</option>';
        echo '<option value="heavy"' . selected($settings['box_shadow'] ?? 'light', 'heavy', false) . '>' . __('Heavy', 'b-contact-form') . '</option>';
        echo '</select>';
        echo '<p class="description">' . __('Shadow effect for the email container.', 'b-contact-form') . '</p>';
        echo '</td>';
        echo '</tr>';
        echo '</tbody>';

        echo '</table>';
        
        echo '<p class="submit">';
        echo '<input type="submit" name="submit" id="submit" class="button button-primary" value="' . __('Save Template Settings', 'b-contact-form') . '">';
        echo '<span class="spinner" style="float: none; margin-left: 10px;"></span>';
        echo '</p>';
        
        echo '</form>';
    }
    
    /**
     * Render preview
     */
    private function render_preview($settings) {
        echo '<div class="bcf-preview-container">';
        echo '<h3>' . __('Preview', 'b-contact-form') . '</h3>';
        echo '<div class="bcf-email-preview" id="bcf-email-preview">';
        echo $this->generate_preview_html($settings);
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Generate preview HTML
     */
    private function generate_preview_html($settings) {
        $template_type = $settings['template_type'] ?? 'custom_view';
        
        if ($template_type === 'custom_html') {
            return $this->generate_custom_html_preview($settings);
        } else {
            return $this->generate_custom_view_preview($settings);
        }
    }
    
    /**
     * Generate custom HTML preview
     */
    private function generate_custom_html_preview($settings) {
        $custom_html = $settings['custom_html_template'] ?? $this->get_default_html_template();
        
        // Sample content for preview
        $sample_content = '<h2 style="margin-top: 0;">Sample Email Content</h2>';
        $sample_content .= '<p style="line-height: 1.6;">This is a preview of how your email template will look. The design settings you configure here will be applied to all outgoing emails from your contact forms.</p>';
        $sample_content .= '<p style="line-height: 1.6;">You can customize the colors, layout, and styling to match your brand identity.</p>';
        
        // Replace %content% placeholder with sample content
        $preview_html = str_replace('%content%', $sample_content, $custom_html);
        
        return $preview_html;
    }
    
    /**
     * Generate custom view preview
     */
    private function generate_custom_view_preview($settings) {
        $width = $settings['email_width'] ?? 600;
        $background_color = $settings['background_color'] ?? '#ffffff';
        $text_color = $settings['text_color'] ?? '#333333';
        $header_bg = $settings['header_background_color'] ?? '#f8f9fa';
        $header_text_color = $settings['header_text_color'] ?? '#333333';
        $footer_bg = $settings['footer_background_color'] ?? '#f8f9fa';
        $footer_text_color = $settings['footer_text_color'] ?? '#333333';
        $border_radius = $settings['border_radius'] ?? 8;
        $box_shadow = $this->get_box_shadow_css($settings['box_shadow'] ?? 'light');
        
        $logo_url = $settings['logo_url'] ?? '';
        $header_text = $settings['header_text'] ?? get_bloginfo('name');
        $footer_text = $settings['footer_text'] ?? '© ' . date('Y') . ' ' . get_bloginfo('name') . '. All rights reserved.';
        
        $html = '<div class="bcf-email-container" style="max-width: ' . $width . 'px; margin: 0 auto; background-color: ' . $background_color . '; color: ' . $text_color . '; border-radius: ' . $border_radius . 'px; ' . $box_shadow . '; overflow: hidden;">';
        
        // Header
        $html .= '<div class="bcf-email-header" style="background-color: ' . $header_bg . '; padding: 20px; text-align: center;">';
        if (!empty($logo_url)) {
            $html .= '<img src="' . esc_url($logo_url) . '" alt="Logo" style="max-height: 60px; max-width: 200px;">';
        } else {
            $html .= '<h1 style="margin: 0; color: ' . $header_text_color . '; font-size: 24px; font-weight: bold;">' . esc_html($header_text) . '</h1>';
        }
        $html .= '</div>';
        
        // Content
        $html .= '<div class="bcf-email-content" style="padding: 30px;">';
        $html .= '<h2 style="margin-top: 0; color: ' . $text_color . ';">Sample Email Content</h2>';
        $html .= '<p style="color: ' . $text_color . '; line-height: 1.6;">This is a preview of how your email template will look. The design settings you configure here will be applied to all outgoing emails from your contact forms.</p>';
        $html .= '<p style="color: ' . $text_color . '; line-height: 1.6;">You can customize the colors, layout, and styling to match your brand identity.</p>';
        $html .= '</div>';
        
        // Footer
        $html .= '<div class="bcf-email-footer" style="background-color: ' . $footer_bg . '; padding: 20px; text-align: center; color: ' . $footer_text_color . ';">';
        $html .= '<div style="margin: 0; font-size: 14px;">' . wp_kses_post($footer_text) . '</div>';
        $html .= '</div>';
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Get box shadow CSS
     */
    private function get_box_shadow_css($shadow_type) {
        return self::get_box_shadow_css_static($shadow_type);
    }
    
    /**
     * Get box shadow CSS (static version)
     */
    private static function get_box_shadow_css_static($shadow_type) {
        switch ($shadow_type) {
            case 'light':
                return 'box-shadow: 0 2px 8px rgba(0,0,0,0.1);';
            case 'medium':
                return 'box-shadow: 0 4px 16px rgba(0,0,0,0.15);';
            case 'heavy':
                return 'box-shadow: 0 8px 32px rgba(0,0,0,0.2);';
            default:
                return '';
        }
    }
    
    /**
     * Get template settings
     */
    private function get_template_settings() {
        return BCF_Database::get_email_template_settings();
    }
    
    /**
     * Save template settings via AJAX
     */
    public function bcf_save_email_template() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        check_ajax_referer('bcf_email_template_nonce', 'nonce');
        
        $settings = array(
            'template_type' => $_POST['template_type'] ?? 'custom_view',
            'custom_html_template' => wp_kses($_POST['custom_html_template'] ?? '', $this->get_allowed_html_tags()),
            'logo_url' => $_POST['logo_url'] ?? '',
            'header_text' => $_POST['header_text'] ?? '',
            'background_color' => $_POST['background_color'] ?? '#ffffff',
            'text_color' => $_POST['text_color'] ?? '#333333',
            'header_background_color' => $_POST['header_background_color'] ?? '#f8f9fa',
            'header_text_color' => $_POST['header_text_color'] ?? '#333333',
            'footer_background_color' => $_POST['footer_background_color'] ?? '#f8f9fa',
            'footer_text_color' => $_POST['footer_text_color'] ?? '#333333',
            'footer_text' => $_POST['footer_text'] ?? '',
            'email_width' => $_POST['email_width'] ?? 600,
            'border_radius' => $_POST['border_radius'] ?? 8,
            'box_shadow' => $_POST['box_shadow'] ?? 'light'
        );
        
        $result = BCF_Database::save_email_template_settings($settings);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('Template settings saved successfully!', 'b-contact-form'),
                'preview_html' => $this->generate_preview_html($settings)
            ));
        } else {
            wp_send_json_error(__('Error saving template settings', 'b-contact-form'));
        }
    }
    
    /**
     * Get default HTML template via AJAX
     */
    public function bcf_get_default_html_template() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        
        check_ajax_referer('bcf_email_template_nonce', 'nonce');
        
        $template = $this->get_default_html_template();
        
        wp_send_json_success(array(
            'template' => $template
        ));
    }
    
    
    /**
     * Enqueue assets
     */
    private function enqueue_assets() {
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        
        // Enqueue Ace Editor
        wp_enqueue_script(
            'ace-editor',
            'https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.0/ace.min.js',
            array(),
            '1.32.0',
            true
        );
        
        wp_enqueue_style(
            'bcf-email-template',
            BCF_PLUGIN_URL . 'assets/css/email-template.css',
            array(),
            BCF_VERSION
        );
        
        wp_enqueue_script(
            'bcf-email-template',
            BCF_PLUGIN_URL . 'assets/js/email-template.js',
            array('jquery', 'wp-color-picker', 'ace-editor'),
            BCF_VERSION,
            true
        );
        
        // Localize script with nonce
        wp_localize_script('bcf-email-template', 'bcfEmailTemplate', array(
            'nonce' => wp_create_nonce('bcf_email_template_nonce')
        ));
    }
    
    /**
     * Get template settings for use in email sending
     */
    public static function get_email_template_settings() {
        return BCF_Database::get_email_template_settings();
    }
    
    /**
     * Apply template to email content
     */
    public static function apply_template_to_email($content, $subject = '') {
        $settings = self::get_email_template_settings();
        $template_type = $settings['template_type'] ?? 'custom_view';
        
        // If custom HTML template is selected, use it
        if ($template_type === 'custom_html') {
            return self::apply_custom_html_template($content, $subject, $settings);
        } else {
            // Use custom view template
            return self::apply_custom_view_template($content, $subject, $settings);
        }
    }
    
    /**
     * Apply custom HTML template
     */
    private static function apply_custom_html_template($content, $subject, $settings) {
        $custom_html = $settings['custom_html_template'] ?? '';
        
        // If no custom HTML is set, get default template
        if (empty($custom_html)) {
            $custom_html = self::get_default_html_template_static();
        }
        
        // Replace placeholders
        $custom_html = str_replace('%content%', $content, $custom_html);
        
        return $custom_html;
    }
    
    /**
     * Apply custom view template
     */
    private static function apply_custom_view_template($content, $subject, $settings) {
        $width = $settings['email_width'] ?? 600;
        $background_color = $settings['background_color'] ?? '#ffffff';
        $text_color = $settings['text_color'] ?? '#333333';
        $header_bg = $settings['header_background_color'] ?? '#f8f9fa';
        $header_text_color = $settings['header_text_color'] ?? '#333333';
        $footer_bg = $settings['footer_background_color'] ?? '#f8f9fa';
        $footer_text_color = $settings['footer_text_color'] ?? '#333333';
        $border_radius = $settings['border_radius'] ?? 8;
        $box_shadow = self::get_box_shadow_css_static($settings['box_shadow'] ?? 'light');
        
        $logo_url = $settings['logo_url'] ?? '';
        $header_text = $settings['header_text'] ?? get_bloginfo('name');
        $footer_text = $settings['footer_text'] ?? '© ' . date('Y') . ' ' . get_bloginfo('name') . '. All rights reserved.';
        
        $html = '<!DOCTYPE html>';
        $html .= '<html>';
        $html .= '<head>';
        $html .= '<meta charset="UTF-8">';
        $html .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        $html .= '<title>' . esc_html($subject) . '</title>';
        $html .= '</head>';
        $html .= '<body style="margin: 0; padding: 20px; background-color: #f4f4f4; font-family: Arial, sans-serif;">';
        
        $html .= '<div class="bcf-email-container" style="max-width: ' . $width . 'px; margin: 0 auto; background-color: ' . $background_color . '; color: ' . $text_color . '; border-radius: ' . $border_radius . 'px; ' . $box_shadow . '; overflow: hidden;">';
        
        // Header
        $html .= '<div class="bcf-email-header" style="background-color: ' . $header_bg . '; padding: 20px; text-align: center;">';
        if (!empty($logo_url)) {
            $html .= '<img src="' . esc_url($logo_url) . '" alt="Logo" style="max-height: 60px; max-width: 200px;">';
        } else {
            $html .= '<h1 style="margin: 0; color: ' . $header_text_color . '; font-size: 24px; font-weight: bold;">' . esc_html($header_text) . '</h1>';
        }
        $html .= '</div>';
        
        // Content
        $html .= '<div class="bcf-email-content" style="padding: 30px; color: ' . $text_color . '; line-height: 1.6;">';
        $html .= $content;
        $html .= '</div>';
        
        // Footer
        $html .= '<div class="bcf-email-footer" style="background-color: ' . $footer_bg . '; padding: 20px; text-align: center; color: ' . $footer_text_color . ';">';
        $html .= '<div style="margin: 0; font-size: 14px;">' . wp_kses_post($footer_text) . '</div>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</body>';
        $html .= '</html>';
        
        return $html;
    }
    
    /**
     * Get default HTML template (static version)
     */
    private static function get_default_html_template_static() {
        $template_file = plugin_dir_path(__FILE__) . '../templates/default-email-template.html';
        
        if (file_exists($template_file)) {
            return file_get_contents($template_file);
        }
        return '';
    }
    
    /**
     * Get default HTML template
     */
    private function get_default_html_template() {
        $template_file = plugin_dir_path(__FILE__) . '../templates/default-email-template.html';
        
        if (file_exists($template_file)) {
            return file_get_contents($template_file);
        }
    }
    
    /**
     * Get allowed HTML tags for custom template
     */
    private function get_allowed_html_tags() {
        return array(
            'html' => array(),
            'head' => array(),
            'body' => array(),
            'div' => array(
                'style' => array(),
                'class' => array(),
                'id' => array()
            ),
            'img' => array(
                'src' => array(),
                'alt' => array(),
                'style' => array(),
                'width' => array(),
                'height' => array()
            ),
            'h1' => array('style' => array()),
            'h2' => array('style' => array()),
            'h3' => array('style' => array()),
            'h4' => array('style' => array()),
            'h5' => array('style' => array()),
            'h6' => array('style' => array()),
            'p' => array('style' => array()),
            'span' => array('style' => array()),
            'a' => array(
                'href' => array(),
                'style' => array(),
                'target' => array()
            ),
            'br' => array(),
            'hr' => array('style' => array()),
            'table' => array('style' => array(), 'width' => array(), 'cellpadding' => array(), 'cellspacing' => array()),
            'tr' => array('style' => array()),
            'td' => array('style' => array(), 'width' => array(), 'height' => array()),
            'th' => array('style' => array()),
            'ul' => array('style' => array()),
            'ol' => array('style' => array()),
            'li' => array('style' => array()),
            'strong' => array('style' => array()),
            'em' => array('style' => array()),
            'b' => array('style' => array()),
            'i' => array('style' => array()),
            'u' => array('style' => array()),
            'center' => array('style' => array()),
            'font' => array('color' => array(), 'size' => array(), 'face' => array()),
            'meta' => array('charset' => array(), 'name' => array(), 'content' => array()),
            'title' => array(),
            'link' => array('rel' => array(), 'href' => array()),
            'style' => array('type' => array()),
            'script' => array('type' => array(), 'src' => array())
        );
    }
} 