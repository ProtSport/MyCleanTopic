<?php
/**
 * Messages manager class
 * Centralized management of all plugin messages and localization
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Messages {
    
    /**
     * Get default messages structure
     */
    public static function get_default_messages() {
        return array(
            'success' => array(
                'label' => __('Success Message', 'b-contact-form'),
                'default' => __('Message sent successfully!', 'b-contact-form'),
                'description' => __('Message shown after successful form submission', 'b-contact-form')
            ),
            'error' => array(
                'label' => __('Error Message', 'b-contact-form'),
                'default' => __('Error sending message. Please try again.', 'b-contact-form'),
                'description' => __('Message shown when form submission fails', 'b-contact-form')
            ),
            'validation_errors' => array(
                'label' => __('Validation Errors', 'b-contact-form'),
                'default' => __('One or more fields contain invalid data. Please check them and try again.', 'b-contact-form'),
                'description' => __('Header message shown when form has validation errors', 'b-contact-form')
            ),
            'required' => array(
                'label' => __('Required Field Error', 'b-contact-form'),
                'default' => __('This field is required', 'b-contact-form'),
                'description' => __('Message shown when a required field is empty', 'b-contact-form')
            ),
            'email_invalid' => array(
                'label' => __('Invalid Email Error', 'b-contact-form'),
                'default' => __('Please enter a valid email address', 'b-contact-form'),
                'description' => __('Message shown when email format is incorrect', 'b-contact-form')
            ),
            'phone_invalid' => array(
                'label' => __('Invalid Phone Number', 'b-contact-form'),
                'default' => __('Please enter a valid phone number', 'b-contact-form'),
                'description' => __('Message shown when phone number format is incorrect', 'b-contact-form')
            ),
            'number_invalid' => array(
                'label' => __('Invalid Number', 'b-contact-form'),
                'default' => __('Please enter a valid number', 'b-contact-form'),
                'description' => __('Message shown when number format is incorrect', 'b-contact-form')
            )
        );
    }
    
    /**
     * Get default messages for activation (simple key => value array)
     */
    public static function get_default_messages_simple() {
        $messages = self::get_default_messages();
        $simple = array();
        
        foreach ($messages as $key => $data) {
            $simple[$key] = $data['default'];
        }
        
        return $simple;
    }
    
    /**
     * Get localized messages with custom overrides
     */
    public static function get_localized_messages($form_id = null) {
        $default_messages = self::get_default_messages_simple();
        
        if ($form_id !== null) {
            // Get form-specific messages
            $form_messages = self::get_form_messages($form_id);
            return array_merge($default_messages, $form_messages);
        } else {
            // Return only default messages if no form_id provided
            return $default_messages;
        }
    }
    
    /**
     * Get messages for a specific form
     */
    public static function get_form_messages($form_id) {
        $form_id = intval($form_id);
        if ($form_id <= 0) {
            return array();
        }
        
        global $wpdb;
        
        // Get messages from the form record
        $form = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT form_messages FROM {$wpdb->prefix}bcf_forms WHERE id = %d",
                $form_id
            ),
            ARRAY_A
        );
        
        if ($form && !empty($form['form_messages'])) {
            $messages = json_decode($form['form_messages'], true);
            if (is_array($messages)) {
                return $messages;
            }
        }
        
        // If form exists but has no messages, initialize them automatically
        if ($form && empty($form['form_messages'])) {
            self::init_form_messages($form_id);
            
            // Get the newly initialized messages
            $form = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT form_messages FROM {$wpdb->prefix}bcf_forms WHERE id = %d",
                    $form_id
                ),
                ARRAY_A
            );
            
            if ($form && !empty($form['form_messages'])) {
                $messages = json_decode($form['form_messages'], true);
                if (is_array($messages)) {
                    return $messages;
                }
            }
        }
        
        return array();
    }
    
    /**
     * Save custom messages for a specific form
     */
    public static function save_form_messages($form_id, $messages) {
        $form_id = intval($form_id);
        if ($form_id <= 0) {
            return false;
        }
        
        global $wpdb;
        
        // Sanitize messages
        $sanitized_messages = array();
        foreach ($messages as $key => $message) {
            $sanitized_messages[sanitize_key($key)] = sanitize_text_field($message);
        }
        
        // Update the form record with the messages
        $result = $wpdb->update(
            $wpdb->prefix . 'bcf_forms',
            array(
                'form_messages' => json_encode($sanitized_messages)
            ),
            array('id' => $form_id),
            array('%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Delete messages for a specific form
     */
    public static function delete_form_messages($form_id) {
        $form_id = intval($form_id);
        if ($form_id <= 0) {
            return false;
        }
        
        global $wpdb;
        
        // Clear messages in the form record
        $result = $wpdb->update(
            $wpdb->prefix . 'bcf_forms',
            array(
                'form_messages' => null
            ),
            array('id' => $form_id),
            array('%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Get list of forms that have custom messages
     */
    public static function get_forms_with_custom_messages() {
        global $wpdb;
        
        // Get forms that have custom messages
        $form_ids = $wpdb->get_col(
            "SELECT id FROM {$wpdb->prefix}bcf_forms 
             WHERE form_messages IS NOT NULL AND form_messages != ''"
        );
        
        return array_map('intval', $form_ids);
    }
    
    /**
     * Initialize default messages for a specific form
     */
    public static function init_form_messages($form_id) {
        $form_id = intval($form_id);
        if ($form_id <= 0) {
            return false;
        }
        
        global $wpdb;
        
        // Check if form already has custom messages
        $form = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT form_messages FROM {$wpdb->prefix}bcf_forms WHERE id = %d",
                $form_id
            ),
            ARRAY_A
        );
        
        if ($form && empty($form['form_messages'])) {
            // Form exists but has no custom messages, initialize with defaults
            $default_messages = self::get_default_messages_simple();
            self::save_form_messages($form_id, $default_messages);
        }
        
        return true;
    }
}