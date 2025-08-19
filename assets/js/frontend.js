/**
 * BCF Frontend JavaScript - Optimized Validation
 * Handles form submission and user interactions
 */

jQuery(document).ready(function($) {
    
    // Handle form submission
    $(document).on('submit', '.bcf-form', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var formId = $form.data('form-id');
        var $submitBtn = $form.find('.bcf-submit-btn');
        var $messages = $form.siblings('.bcf-form-messages');
        
        // Trigger bcf_submit event
        var submitEvent = new CustomEvent('bcf_submit', {
            detail: {
                contactFormId: formId,
                formElement: $form[0],
                formData: $form.serializeArray()
            }
        });
        document.dispatchEvent(submitEvent);

        // Validate form and get detailed field errors
        $form.find('.bcf-field').removeClass('bcf-error');
        $form.find('.bcf-field-error').remove();

        var validationResult = validateFormDetailed($form);
        if (validationResult.hasErrors) {
            displayValidationErrors($form, validationResult.fieldErrors);
            return;
        }

        console.log('Form validated');
        
        $submitBtn.prop('disabled', true).text('Sending...');
        $messages.empty();
        console.log(bcf_ajax.nonce);
        $.ajax({
            url: bcf_ajax.ajax_url,
            type: 'POST',
            data: $form.serialize() + '&action=bcf_submit_form&bcf_nonce=' + bcf_ajax.nonce,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    console.log('AJAX Success Response:', response);
                    // Trigger bcf_mailsent event
                    var mailSentEvent = new CustomEvent('bcf_mailsent', {
                        detail: {
                            contactFormId: formId,
                            formElement: $form[0],
                            response: response.data,
                            formData: $form.serializeArray()
                        }
                    });
                    document.dispatchEvent(mailSentEvent);
                    
                    // Show success message
                    $messages.html('<div class="bcf-message bcf-success">' + response.data.message + '</div>');
                    
                    // Handle redirect or popup
                    if (response.data.action_type === 'redirect' && response.data.redirect_url) {
                        setTimeout(function() {
                            window.location.href = response.data.redirect_url;
                        }, 1500);
                    } else if (response.data.action_type === 'popup') {
                        showThankYouPopup(
                            response.data.popup_title,
                            response.data.popup_message
                        );
                    } else {
                        showMessage($messages, response.data.message, 'success');
                    }
                    
                    // Reset form
                    $form[0].reset();
                    
                } else {
                    // Trigger bcf_mailfailed event
                    var mailFailedEvent = new CustomEvent('bcf_mailfailed', {
                        detail: {
                            contactFormId: formId,
                            formElement: $form[0],
                            error: response.data,
                            formData: $form.serializeArray()
                        }
                    });
                    document.dispatchEvent(mailFailedEvent);
                    showMessage($messages, response.data, 'error');
                }
            },
            error: function(xhr, status, error) {
                // Trigger bcf_mailfailed event
                var mailFailedEvent = new CustomEvent('bcf_mailfailed', {
                    detail: {
                        contactFormId: formId,
                        formElement: $form[0],
                        error: 'Network error: ' + error,
                        formData: $form.serializeArray()
                    }
                });
                document.dispatchEvent(mailFailedEvent);
                showMessage($messages, 'Error submitting form. Please try again.', 'error');
            },
            complete: function() {
                $submitBtn.prop('disabled', false).text('Submit');
            }
        });
    });
    
    // Show popup function
    function showThankYouPopup(title, message) {
        $('#bcf-thank-you-popup').remove();
        
        // Create popup HTML
        var popupHtml = '<div id="bcf-thank-you-popup" class="bcf-popup-overlay">' +
                        '<div class="bcf-popup-content">' +
                        '<div class="bcf-popup-header">' +
                        '<h3>' + title + '</h3>' +
                        '<button type="button" class="bcf-popup-close">&times;</button>' +
                        '</div>' +
                        '<div class="bcf-popup-body">' +
                        '<p>' + message + '</p>' +
                        '</div>' +
                        '<div class="bcf-popup-footer">' +
                        '<button type="button" class="bcf-popup-ok">OK</button>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
        
        $('body').append(popupHtml);
        $('#bcf-thank-you-popup').fadeIn(300);
        
        // Close popup handlers
        $(document).on('click', '#bcf-thank-you-popup .bcf-popup-close, #bcf-thank-you-popup .bcf-popup-ok', function(e) {
            closeThankYouPopup();
        });
        
        // Close on overlay click
        $(document).on('click', '#bcf-thank-you-popup', function(e) {
            if (e.target === this) {
                closeThankYouPopup();
            }
        });
        
        // Close on Escape key
        $(document).on('keydown.bcf-popup', function(e) {
            if (e.keyCode === 27) {
                closeThankYouPopup();
            }
        });
    }

    function closeThankYouPopup() {
        $('#bcf-thank-you-popup').fadeOut(300, function() {
            $(this).remove();
        });
        $(document).off('keydown.bcf-popup');
    }
    
    // Trigger bcf_ready event when page is loaded
    $(window).on('load', function() {
        var readyEvent = new CustomEvent('bcf_ready', {
            detail: {
                forms: $('.bcf-form').map(function() {
                    return {
                        id: $(this).data('form-id'),
                        element: this
                    };
                }).get()
            }
        });
        document.dispatchEvent(readyEvent);
    });

    function showMessage($container, message, type) {
        var messageClass = 'bcf-error';
        if (type === 'success') {
            messageClass = 'bcf-success';
        } else if (type === 'info') {
            messageClass = 'bcf-info';
        }
        
        var $message = $('<div class="bcf-message ' + messageClass + '">' + message + '</div>');
        
        $container.empty().append($message);
    }
    
    // Trigger bcf_invalid event for validation errors
    $(document).on('bcf_invalid', function(e, formId, errors) {
        var invalidEvent = new CustomEvent('bcf_invalid', {
            detail: {
                contactFormId: formId,
                errors: errors
            }
        });
        document.dispatchEvent(invalidEvent);
    });
    
    // Trigger bcf_spam event for spam detection
    $(document).on('bcf_spam', function(e, formId) {
        var spamEvent = new CustomEvent('bcf_spam', {
            detail: {
                contactFormId: formId
            }
        });
        document.dispatchEvent(spamEvent);
    });

    // Validate entire form and return detailed results
    function validateFormDetailed($form) {
        var fieldErrors = {};
        var hasErrors = false;
        
        $form.find('.bcf-field').each(function() {
            var $field = $(this);
            var fieldName = $field.attr('name') || 'field_' + $field.index();
            var errors = validateField($field);
            
            if (errors.length > 0) {
                fieldErrors[fieldName] = {
                    field: $field,
                    errors: errors
                };
                hasErrors = true;
            }
        });
        
        return {
            hasErrors: hasErrors,
            fieldErrors: fieldErrors
        };
    }


    
    
    // Validate individual field
    function validateField($field) {
        var errors = [];
        var value = $field.val();
        var fieldType = $field.attr('type') || $field.prop('tagName').toLowerCase();
        var isRequired = $field.hasClass('bcf-required') || $field.prop('required');
        var messages = bcf_ajax.messages;
        
        if (isRequired) {
            if (fieldType === 'checkbox' || fieldType === 'radio') {
                var $group = $field.closest('.bcf-radio-group, .bcf-checkbox-group');
                var hasChecked = $group.find('input:checked').length > 0;
                
                if (!hasChecked) {
                    errors.push(messages.required);
                }
            } else if (!value || value.trim() === '') {
                errors.push(messages.required);
            }
        }
        
        // Email validation
        if (fieldType === 'email' && value) {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                errors.push(messages.email_invalid);
            }
        }
        
        // Phone validation
        if (fieldType === 'tel' && value) {
            var phoneRegex = /^[\+]?[0-9\s\-\(\)]{10,}$/;
            if (!phoneRegex.test(value.replace(/\s/g, ''))) {
                errors.push(messages.phone_invalid);
            }
        }
        
        if (fieldType === 'number' && value) {
            if (isNaN(value)) {
                errors.push(messages.number_invalid);
            }
        }
        
        return errors;
    }
    
    
    // Display validation errors using pre-validated field data
    function displayValidationErrors($form, fieldErrors) {
        var $messagesContainer = $form.closest('.bcf-form-container').find('.bcf-form-messages');
        var processedGroups = [];
        var messages = bcf_ajax.messages;
        
        // Process each field with errors
        Object.keys(fieldErrors).forEach(function(fieldName) {
            var fieldData = fieldErrors[fieldName];
            var $field = fieldData.field;
            var errors = fieldData.errors;
            var fieldType = $field.attr('type') || $field.prop('tagName').toLowerCase();
            
            // Handle radio and checkbox groups separately
            if (fieldType === 'radio' || fieldType === 'checkbox') {
                var $group = $field.closest('.bcf-radio-group, .bcf-checkbox-group');
                var groupId = $group.attr('class') + '_' + $field.attr('name');
                
                if (processedGroups.indexOf(groupId) === -1) {
                    processedGroups.push(groupId);
                    $group.find('input').addClass('bcf-error');
                    $group.after('<span class="bcf-field-error">' + errors[0] + '</span>');
                }
            } else {
                $field.addClass('bcf-error');
                $field.after('<span class="bcf-field-error">' + errors[0] + '</span>');
            }
        });
        
        // Show general error message
        showMessage($messagesContainer, messages.validation_errors, 'error');
        
        // Scroll to first error
        var $firstError = $form.find('.bcf-field.bcf-error').first();
        if ($firstError.length) {
            $('html, body').animate({
                scrollTop: $firstError.offset().top - 100
            }, 500);
        }
    }

    $('.bcf-form').attr('novalidate', 'novalidate');
    $('.bcf-field.bcf-required').attr('aria-required', 'true');
});