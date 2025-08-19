<?php
/**
 * Form validation class
 * Handles all form field validation logic
 */

if (!defined('ABSPATH')) {
    exit;
}

class BCF_Validator {
    
    /**
     * Validation rules for different field types
     */
    private static $validation_rules = array(
        'text' => array(
            'min_length' => 2,
            'max_length' => 254,
            'min_error' => 'Field "%s" must be at least 2 characters long.',
            'max_error' => 'Field "%s" cannot exceed 254 characters.'
        ),
        'email' => array(
            'min_length' => 5,
            'max_length' => 254,
            'min_error' => 'Email field "%s" must be at least 5 characters long.',
            'max_error' => 'Email field "%s" cannot exceed 254 characters.'
        ),
        'tel' => array(
            'min_length' => 7,
            'max_length' => 15,
            'min_error' => 'Phone field "%s" must be at least 7 characters long.',
            'max_error' => 'Phone field "%s" cannot exceed 15 characters.'
        ),
        'textarea' => array(
            'min_length' => 3,
            'max_length' => 1000,
            'min_error' => 'Textarea field "%s" must be at least 3 characters long.',
            'max_error' => 'Textarea field "%s" cannot exceed 1000 characters.'
        ),
        'number' => array(
            'min_value' => 0,
            'max_value' => 9999999,
            'min_error' => 'Field "%s" must be 0 or greater.',
            'max_error' => 'Field "%s" cannot exceed 9,999,999.',
            'type_error' => 'Field "%s" must be a valid number.'
        )
    );
    
    /**
     * Field types that should be skipped during validation
     */
    private static $skip_validation_types = array('radio', 'checkbox', 'submit', 'date', 'select');
    
    /**
     * Validate form data against field types from form structure
     */
    public static function validate_form_data($form_data, $form_structure) {
        $errors = array();
        
        // Parse field types from form structure
        $field_types = self::parse_field_types_from_structure($form_structure);
        
        foreach ($form_data as $field_name => $field_value) {
            if (empty($field_value)) {
                continue;
            }
            
            // Get field type from parsed structure
            $field_type = isset($field_types[$field_name]) ? $field_types[$field_name] : 'text';
            
            // Skip validation for certain field types
            if (in_array($field_type, self::$skip_validation_types)) {
                continue;
            }
            
            // Validate field based on its type
            $validation_result = self::validate_single_field($field_name, $field_value, $field_type);
            if ($validation_result !== true) {
                $errors[] = $validation_result;
            }
        }
        
        return $errors;
    }
    
    /**
     * Validate a single field based on its type
     */
    private static function validate_single_field($field_name, $field_value, $field_type) {
        if (!isset(self::$validation_rules[$field_type])) {
            return true; // No validation rules for this field type
        }
        
        $rules = self::$validation_rules[$field_type];
        $length = strlen($field_value);
        
        // Validate length-based fields (text, email, tel, textarea)
        if (isset($rules['min_length']) && isset($rules['max_length'])) {
            if ($length < $rules['min_length']) {
                return sprintf(__($rules['min_error'], 'b-contact-form'), $field_name);
            }
            if ($length > $rules['max_length']) {
                return sprintf(__($rules['max_error'], 'b-contact-form'), $field_name);
            }
        }
        
        // Validate number fields
        if ($field_type === 'number') {
            if (!is_numeric($field_value)) {
                return sprintf(__($rules['type_error'], 'b-contact-form'), $field_name);
            }
            
            $number_value = floatval($field_value);
            if ($number_value < $rules['min_value']) {
                return sprintf(__($rules['min_error'], 'b-contact-form'), $field_name);
            }
            if ($number_value > $rules['max_value']) {
                return sprintf(__($rules['max_error'], 'b-contact-form'), $field_name);
            }
        }
        
        return true; // Validation passed
    }
    
    /**
     * Parse form structure to extract field types
     */
    private static function parse_field_types_from_structure($structure) {
        $field_types = array();
        $lines = explode("\n", $structure);
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            if (empty($line)) {
                continue;
            }
            
            // Check if line contains a field shortcode [field_type ...]
            if (preg_match('/\[([a-zA-Z]+)(\*?)\s+([^\]]+)\]/', $line, $matches)) {
                $field_type = $matches[1];
                $field_params = trim($matches[3]);
                $parts = explode(' ', $field_params, 2);
                $field_name = $parts[0];
                
                $field_types[$field_name] = $field_type;
            }
            // Check for labels containing fields
            else if (preg_match('/<label>(.*?)\[([a-zA-Z]+)(\*?)\s+([^\]]+)\](.*?)<\/label>/', $line, $matches)) {
                $field_type = $matches[2];
                $field_params = trim($matches[4]);
                $parts = explode(' ', $field_params, 2);
                $field_name = $parts[0];
                
                $field_types[$field_name] = $field_type;
            }
        }
        
        return $field_types;
    }
    
    /**
     * Check if honeypot field is filled (spam detection)
     */
    public static function check_honeypot($post_data) {
        return !empty($post_data['website']);
    }
    
    /**
     * Get validation rules for a specific field type
     */
    public static function get_validation_rules($field_type) {
        return isset(self::$validation_rules[$field_type]) ? self::$validation_rules[$field_type] : null;
    }
    
    /**
     * Get all validation rules
     */
    public static function get_all_validation_rules() {
        return self::$validation_rules;
    }
    
    /**
     * Get field types that should be skipped during validation
     */
    public static function get_skip_validation_types() {
        return self::$skip_validation_types;
    }
}
