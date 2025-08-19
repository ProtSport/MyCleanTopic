<?php
/**
 * Admin renderer class
 * Responsible for rendering HTML components and UI elements
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Admin_Renderer {
    
    /**
     * Render individual form card/row
     */
    public function render_form_card($form) {
        $edit_url = admin_url('admin.php?page=bcf-edit-form&form_id=' . $form['id']);
        $shortcode = '[bcf_form id="' . $form['id'] . '"]';
        
        echo '<div class="bcf-form-card bcf-form-row">';
        
        // Form title
        echo '<div class="bcf-form-title">';
        echo '<h3>' . esc_html($form['title'] ?? '') . '</h3>';
        echo '</div>';
        
        // Shortcode
        echo '<div class="bcf-form-shortcode">';
        echo '<code>' . esc_html($shortcode) . '</code>';
        echo '</div>';
        
        // Creation date
        echo '<div class="bcf-form-date">';
        echo '<span>' . date('Y-m-d H:i', strtotime($form['created_at'] ?? 'now')) . '</span>';
        echo '</div>';
        
        // Action buttons
        echo '<div class="bcf-form-actions">';
        $this->render_form_action_buttons($form['id'], $edit_url, $shortcode);
        echo '</div>';
        
        echo '</div>';
    }
    
    /**
     * Render action buttons for form card
     */
    private function render_form_action_buttons($form_id, $edit_url, $shortcode) {
        // Edit button
        echo '<a href="' . esc_url($edit_url) . '" class="button button-primary">';
        echo __('Edit', 'b-contact-form');
        echo '</a>';
        
        // Copy shortcode button
        echo '<button class="button bcf-copy-shortcode" data-shortcode="' . esc_attr($shortcode) . '">';
        echo __('Copy Shortcode', 'b-contact-form');
        echo '</button>';
        
        // Duplicate form button
        echo '<button class="button bcf-duplicate-form" data-form-id="' . esc_attr($form_id) . '">';
        echo __('Duplicate Form', 'b-contact-form');
        echo '</button>';
        
        // Delete button
        echo '<button class="button button-secondary bcf-delete-form" data-form-id="' . esc_attr($form_id) . '">';
        echo __('Delete', 'b-contact-form');
        echo '</button>';
    }
    
    /**
     * Render pagination component
     */
    public function render_pagination($current_page, $total_pages, $total_forms) {
        $base_url = admin_url('admin.php?page=b-contact-form');
        
        echo '<div class="bcf-pagination-wrapper">';
        
        // Pagination info
        echo '<div class="bcf-pagination-info">';
        echo sprintf(__('Showing %d forms total', 'b-contact-form'), $total_forms);
        echo '</div>';
        
        if ($total_pages > 1) {
            echo '<div class="bcf-pagination">';
            
            $this->render_pagination_previous($current_page, $base_url);
            $this->render_pagination_numbers($current_page, $total_pages, $base_url);
            $this->render_pagination_next($current_page, $total_pages, $base_url);
            
            echo '</div>';
        }
        
        echo '</div>';
    }
    
    /**
     * Render previous button in pagination
     */
    private function render_pagination_previous($current_page, $base_url) {
        if ($current_page > 1) {
            $prev_url = add_query_arg('paged', $current_page - 1, $base_url);
            echo '<a href="' . esc_url($prev_url) . '" class="bcf-pagination-btn bcf-prev">';
            echo __('‹ Previous', 'b-contact-form');
            echo '</a>';
        }
    }
    
    /**
     * Render page numbers in pagination
     */
    private function render_pagination_numbers($current_page, $total_pages, $base_url) {
        $start_page = max(1, $current_page - 2);
        $end_page = min($total_pages, $current_page + 2);
        
        // Show first page if not in range
        if ($start_page > 1) {
            echo '<a href="' . esc_url($base_url) . '" class="bcf-pagination-btn">1</a>';
            if ($start_page > 2) {
                echo '<span class="bcf-pagination-dots">...</span>';
            }
        }
        
        // Show page numbers in range
        for ($i = $start_page; $i <= $end_page; $i++) {
            if ($i == $current_page) {
                echo '<span class="bcf-pagination-btn bcf-current">' . $i . '</span>';
            } else {
                $url = ($i == 1) ? $base_url : add_query_arg('paged', $i, $base_url);
                echo '<a href="' . esc_url($url) . '" class="bcf-pagination-btn">' . $i . '</a>';
            }
        }
        
        // Show last page if not in range
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) {
                echo '<span class="bcf-pagination-dots">...</span>';
            }
            $last_url = add_query_arg('paged', $total_pages, $base_url);
            echo '<a href="' . esc_url($last_url) . '" class="bcf-pagination-btn">' . $total_pages . '</a>';
        }
    }
    
    /**
     * Render next button in pagination
     */
    private function render_pagination_next($current_page, $total_pages, $base_url) {
        if ($current_page < $total_pages) {
            $next_url = add_query_arg('paged', $current_page + 1, $base_url);
            echo '<a href="' . esc_url($next_url) . '" class="bcf-pagination-btn bcf-next">';
            echo __('Next ›', 'b-contact-form');
            echo '</a>';
        }
    }
    
    /**
     * Render notice/message
     */
    public function render_notice($message, $type = 'info', $is_dismissible = true) {
        $dismissible_class = $is_dismissible ? ' is-dismissible' : '';
        echo '<div class="notice notice-' . esc_attr($type) . $dismissible_class . '">';
        echo '<p>' . esc_html($message) . '</p>';
        echo '</div>';
    }
}