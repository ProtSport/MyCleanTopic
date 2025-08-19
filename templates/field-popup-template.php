<?php
/**
 * Field Configuration Popup Template
 * 
 * @package B-Contact-Form
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div id="bcf-field-popup" class="bcf-popup-overlay">
    <div class="bcf-popup-content">
        <div class="bcf-popup-body">
            <div class="bcf-field-config-form">

                <div class="bcf-field-group bcf-field-group-required">
                    <label>
                        <input type="checkbox" id="bcf-field-required" name="field_required">
                        <?php _e('Required Field', 'b-contact-form'); ?>
                    </label>
                </div>

                <div class="bcf-field-group">
                    <label for="bcf-field-label"><?php _e('Field Label', 'b-contact-form'); ?> <br><span class="bcf-description">(<?php _e('Label that will be displayed above the field', 'b-contact-form'); ?>)</span></label>
                    <input type="text" id="bcf-field-label" name="field_label" class="bcf-field-class">
                </div>
                
                <div class="bcf-field-group">
                    <label for="bcf-field-name"><?php _e('Field Name', 'b-contact-form'); ?>* <br><span class="bcf-description">(<?php _e('Name of the field that will be used in the form', 'b-contact-form'); ?>)</span></label>
                    <input type="text" id="bcf-field-name" name="field_name" class="bcf-field-class" required>
                </div>
                
                <div class="bcf-field-group">
                    <label for="bcf-field-placeholder"><?php _e('Placeholder', 'b-contact-form'); ?> <br><span class="bcf-description">(<?php _e('Placeholder text that will be displayed in the field', 'b-contact-form'); ?>)</span></label>
                    <input type="text" id="bcf-field-placeholder" name="field_placeholder" class="bcf-field-class">
                </div>
                
                <div class="bcf-field-group">
                    <label for="bcf-field-classes"><?php _e('CSS Classes', 'b-contact-form'); ?> <br><span class="bcf-description">(<?php _e('CSS classes that will be applied to the field', 'b-contact-form'); ?>)</span></label>
                    <input type="text" id="bcf-field-classes" name="field_classes" class="bcf-field-class" placeholder="class1 class2">
                </div>
                
                <div class="bcf-field-group" id="bcf-field-options-group" style="display: none;">
                    <label><?php _e('Options', 'b-contact-form'); ?></label>
                    <div id="bcf-field-options-list">
                        <div class="bcf-option-item">
                            <input type="text" name="field_options[]" class="bcf-field-class" placeholder="<?php _e('Option text', 'b-contact-form'); ?>">
                            <button type="button" class="bcf-remove-option button button-small">&times;</button>
                        </div>
                    </div>
                    <button type="button" id="bcf-add-option" class="button button-small"><?php _e('Add Option', 'b-contact-form'); ?></button>
                </div>
            </div>
        </div>
        <div class="bcf-popup-footer">
            <button type="button" id="bcf-save-field-config" class="button button-primary"><?php _e('Insert Field', 'b-contact-form'); ?></button>
            <button type="button" id="bcf-cancel-field-config" class="button"><?php _e('Cancel', 'b-contact-form'); ?></button>
        </div>
    </div>
</div> 