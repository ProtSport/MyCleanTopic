/**
 * BCF Admin JavaScript
 * Handles the admin interface functionality with popup field configuration
 */

jQuery(document).ready(function($) {
    
    var currentCursorPosition = 0;
    var currentFieldType = '';
    
    $('.bcf-add-field').on('click', function() {
        currentFieldType = $(this).data('type');
        var textarea = $('#bcf-form-structure');

        currentCursorPosition = textarea[0].selectionStart;
        $('#current-cursor-position').val(currentCursorPosition);
        $('#current-field-type').val(currentFieldType);

        showFieldConfigPopup(currentFieldType);
    });
    
    // Show field configuration popup
    function showFieldConfigPopup(fieldType) {
        $.post( bcf_admin.ajax_url, {
            action : 'bcf_edit_field_form',
            'ajax' : 1,
            nonce: bcf_admin.nonce
        } )
        .done( function( response ) {
            $('.popup-body').html(response.data.template);
            var optionsGroup = $('#bcf-field-options-group');
            if (['select', 'radio', 'checkbox'].includes(fieldType)) {
                optionsGroup.show();
                addOptionField();
            } else {
                optionsGroup.hide();
            }

            if (fieldType === 'submit') {
                $('#bcf-field-label').closest('.bcf-field-group').hide();
                $('#bcf-field-name').closest('.bcf-field-group').hide();
                $('#bcf-field-placeholder').closest('.bcf-field-group').show();
                $('#bcf-field-placeholder').attr('placeholder', 'Button text (e.g., Send, Submit)');
                $('label[for="bcf-field-placeholder"]').html('Button Text <br><span class="bcf-description">(Text that will be displayed on the button)</span>');
                $('#bcf-field-required').closest('.bcf-field-group').hide();
            } else if (fieldType === 'divider') {
                $('#bcf-field-label').closest('.bcf-field-group').hide();
                $('#bcf-field-name').closest('.bcf-field-group').hide();
                $('#bcf-field-placeholder').closest('.bcf-field-group').hide();
                $('#bcf-field-required').closest('.bcf-field-group').hide();
            } else {
                $('#bcf-field-label').closest('.bcf-field-group').show();
                $('#bcf-field-name').closest('.bcf-field-group').show();
                $('#bcf-field-placeholder').closest('.bcf-field-group').show();
                $('#bcf-field-placeholder').attr('placeholder', 'Placeholder text that will be displayed in the field');
                $('label[for="bcf-field-placeholder"]').html('Placeholder <br><span class="bcf-description">(Placeholder text that will be displayed in the field)</span>');
                $('#bcf-field-required').closest('.bcf-field-group').show();
            }
            $('#popupOverlay').show();
            $('#popupWindow').show();
        } )
        .fail( function( response ) {
        } );
    }
    
    
    function addOptionField() {
        var optionsList = $('#bcf-field-options-list');
        var optionItem = $('<div class="bcf-option-item">' +
            '<input type="text" name="field_options[]" class="regular-text" placeholder="Option text">' +
            '<button type="button" class="bcf-remove-option button button-small">&times;</button>' +
            '</div>');
        optionsList.append(optionItem);
    }
    
    $(document).on('click', '#bcf-add-option', function() {
        addOptionField();
    });

    $(document).on('click', '.bcf-remove-option', function() {
        var optionsList = $('#bcf-field-options-list');
        if (optionsList.children().length > 1) {
            $(this).closest('.bcf-option-item').remove();
        }
    });
    
    $(document).on('click', '#bcf-save-field-config', function() {
        if (currentFieldType !== 'submit' && currentFieldType !== 'divider' && $('#bcf-field-name').val() == '') {
            $('#bcf-field-name').css('border', '1px solid red');
            return;
        }
        var fieldData = {
            type: currentFieldType,
            label: currentFieldType === 'submit' ? 'Send' : $('#bcf-field-label').val(),
            name: currentFieldType === 'submit' ? 'submit-button' : $('#bcf-field-name').val(),
            placeholder: $('#bcf-field-placeholder').val(),
            required: $('#bcf-field-required').is(':checked'),
            classes: $('#bcf-field-classes').val(),
            options: []
        };
        
        
        // Get options for select/radio/checkbox
        if (['select', 'radio', 'checkbox'].includes(currentFieldType)) {
            $('input[name="field_options[]"]').each(function() {
                var option = $(this).val().trim();
                if (option) {
                    fieldData.options.push(option);
                }
            });
        }
        
        var fieldCode = generateFieldCode(fieldData);
        insertFieldCode(fieldCode);
        
        $('#popupOverlay').hide();
        $('#popupWindow').hide();
    });
    
    // Generate field code based on configuration
    function generateFieldCode(fieldData) {
        var code = '';
        var fieldName = ' '+fieldData.name;
        var required = fieldData.required ? '*' : '';
        var classes = fieldData.classes ? ' class:' + fieldData.classes : '';
        var placeholder = fieldData.placeholder ? ' placeholder:' + fieldData.placeholder : '';
        
        // Add label if provided
        if (fieldData.label) {
            code += '<label>' + fieldData.label;
            if (fieldData.required) {
                code += ' <span class="required">*</span> ';
            }
            code += '</label>\n';
        }
        
        // Generate field code based on type
        switch (fieldData.type) {
            case 'text':
                code += '[text' + required + fieldName + classes + placeholder + ']';
                break;
            case 'textarea':
                code += '[textarea' + required + fieldName + classes + placeholder + ']';
                break;
            case 'email':
                code += '[email' + required + fieldName + classes + placeholder + ']';
                break;
            case 'tel':
                code += '[tel' + required + fieldName + classes + placeholder + ']';
                break;
            case 'number':
                code += '[number' + required + fieldName + classes + placeholder + ']';
                break;
            case 'date':
                code += '[date' + required + fieldName + classes + placeholder + ']';
                break;
            case 'select':
                code += '[select' + required + ' ' + fieldName + classes;
                if (fieldData.options.length > 0) {
                    fieldData.options.forEach(function(option) {
                        code += ' "' + option + '"';
                    });
                }
                code += ']';
                break;
            case 'radio':
                code += '[radio' + required + ' ' + fieldName + classes;
                if (fieldData.options.length > 0) {
                    fieldData.options.forEach(function(option) {
                        code += ' "' + option + '"';
                    });
                }
                code += ']';
                break;
            case 'checkbox':
                code += '[checkbox' + required + ' ' + fieldName + classes;
                if (fieldData.options.length > 0) {
                    fieldData.options.forEach(function(option) {
                        code += ' "' + option + '"';
                    });
                }
                code += ']';
                break;
            case 'submit':
                var buttonText = fieldData.placeholder || 'Send';
                code = '[submit' + classes + ' "' + buttonText + '"]';
                break;
            case 'divider':
                code = '\n<hr' + classes + '>\n';
                break;
        }
        
        return code;
    }
    
    // Insert field code at cursor position
    function insertFieldCode(fieldCode) {
        var textarea = $('#bcf-form-structure');
        var currentValue = textarea.val();
        var cursorPos = parseInt($('#current-cursor-position').val());
        
        var textBefore = currentValue.substring(0, cursorPos);
        var textAfter = currentValue.substring(cursorPos);
        
        var newValue = textBefore + fieldCode + textAfter;
        textarea.val(newValue);
        
        var newCursorPos = cursorPos + fieldCode.length;
        textarea[0].setSelectionRange(newCursorPos, newCursorPos);
        textarea.focus();
        textarea.trigger('change');
    }
    
    // Handle popup close
    $('.bcf-popup-close, #bcf-cancel-field-config').on('click', function() {
        $('#bcf-field-popup').hide();
    });
    
    // Close popup when clicking outside
    $('#bcf-field-popup').on('click', function(e) {
        if (e.target === this) {
            $(this).hide();
        }
    });

    $(document).on('click', '.popup-close', function(e) {
        e.preventDefault();
        $('#popupOverlay').hide();
        $('#popupWindow').hide();
    });
    

    

    function showMessage(message, type) {
        var messageClass = type === 'success' ? 'notice-success' : 'notice-error';
        var notice = $('<div class="notice ' + messageClass + ' is-dismissible"><p>' + message + '</p></div>');
        
        $('.wrap h1').after(notice);
        
        // Auto dismiss after 3 seconds
        setTimeout(function() {
            notice.fadeOut();
        }, 3000);
    }

    

    $('#bcf-save-form').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var originalText = $button.text();
        $button.prop('disabled', true).text('Saving...');

        // Get current active tab
        var currentActiveTab = $('.bcf-button-tab.active').data('tab') || 'form';
        console.log(currentActiveTab);
        
        var formData = {
            action: 'bcf_save_form',
            form_id: $('#bcf-form-id').val() || 0,
            name: $('#form-name').val() || $('#form-title').val(),
            title: $('#form-title').val(),
            form_structure: $('#bcf-form-structure').val(),
            email_template: $('#email-template').val(),
            recipient_email: $('#recipient-email').val(),
            sender_email: $('#sender-email').val(),
            cc_recipients: $('#cc-recipients').val(),
            subject_line: $('#subject-line').val(),
            additional_headers: $('#additional-headers').val(),
            redirect_url: $('#redirect-url').val(),
            action_type: $('#action-type').val() || 'popup',
            popup_title: $('#popup-title').val() || '',
            popup_message: $('#popup-message').val() || '',
            active_tab: currentActiveTab,
            nonce: bcf_admin.nonce
        };
        
        // Collect messages data
        var messages = {};
        $('input[name^="messages["]').each(function() {
            var name = $(this).attr('name');
            var key = name.match(/messages\[([^\]]+)\]/)[1];
            messages[key] = $(this).val();
        });
        formData.messages = messages;
        
        if (!formData.title) {
            showMessage(bcf_admin.messages.form_title_required || 'Form title is required!', 'error');
            $button.prop('disabled', false).text(originalText);
            return;
        }
 
        if (!formData.form_structure) {
            showMessage(bcf_admin.messages.form_structure_required || 'Form structure cannot be empty!', 'error');
            $button.prop('disabled', false).text(originalText);
            return;
        }
        
        // Send AJAX request
        $.ajax({
            url: bcf_admin.ajax_url,
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                console.log(response);
                if (response.success) {
                    showMessage('Form saved successfully!', 'success');
                    
                    var formId = response.data && response.data.form_id ? response.data.form_id : null;
                    $button.text('Saved!');
                    
                    // Use redirect URL from server if provided, otherwise build one
                    var editUrl = response.data && response.data.redirect_url ? 
                        response.data.redirect_url : 
                        window.location.href.split('?')[0] + '?page=bcf-edit-form&form_id=' + formId + '&active-tab=' + currentActiveTab;
                    
                    window.location.href = editUrl;
                        
                } else {
                    // Handle validation errors with array of errors
                    if (response.data && response.data.errors && Array.isArray(response.data.errors)) {
                        var errorList = '<strong>' + response.data.message + '</strong><ul>';
                        response.data.errors.forEach(function(error) {
                            errorList += '<li>' + error + '</li>';
                        });
                        errorList += '</ul>';
                        showMessage(errorList, 'error');
                    } else {
                        var errorMessage = response.data || 'Unknown error occurred';
                        showMessage('Error saving form: ' + errorMessage, 'error');
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                showMessage('Network error occurred. Please try again.', 'error');
            },
            complete: function() {
                $button.prop('disabled', false);
                if ($button.text() !== 'Saved!') {
                    $button.text(originalText);
                }
            }
        });
    });
    


    
    // Copy shortcode functionality
    $(document).on('click', '.bcf-copy-shortcode', function(e) {
        e.preventDefault();
    
        const $btn = $(this);
        const text = $btn.data('shortcode');
        const original = $btn.text();
    
        navigator.clipboard?.writeText(text).then(() => {
            $btn.text('Copied!');
            setTimeout(() => $btn.text(original), 2000);
        }).catch(() => {
            $btn.text('Failed!');
            setTimeout(() => $btn.text(original), 2000);
        });
    });

    
    // Delete form functionality
    $(document).on('click', '.bcf-delete-form', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var formId = $button.data('form-id');
        var $formRow = $button.closest('.bcf-form-row');
        var formTitle = $formRow.find('h3').text();
        var originalText = $button.text();
        
        $button.prop('disabled', true).text('Deleting...');

        $.ajax({
            url: bcf_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'bcf_delete_form',
                form_id: formId,
                nonce: bcf_admin.nonce
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showMessage('Form "' + formTitle + '" deleted successfully!', 'success');
                    
                    $formRow.fadeOut(400, function() {
                        $(this).remove();
                        location.reload();
                    });
                    
                } else {
                    var errorMessage = response.data || 'Unknown error occurred';
                    showMessage('Error deleting form: ' + errorMessage, 'error');
                    $button.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                showMessage('Network error occurred. Please try again.', 'error');
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Duplicate form functionality
    $(document).on('click', '.bcf-duplicate-form', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var formId = $button.data('form-id');
        var $formRow = $button.closest('.bcf-form-row');
        var formTitle = $formRow.find('h3').text();
        var originalText = $button.text();
        
        $button.prop('disabled', true).text('Duplicating...');

        $.ajax({
            url: bcf_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'bcf_duplicate_form',
                form_id: formId,
                nonce: bcf_admin.nonce
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showMessage('Form "' + formTitle + '" duplicated successfully!', 'success');
                    
                    setTimeout(function() {
                        if (response.data && response.data.redirect_url) {
                            window.location.href = response.data.redirect_url;
                        } else {
                            location.reload();
                        }
                    }, 1000);
                } else {
                    var errorMessage = response.data || 'Unknown error occurred';
                    showMessage('Error duplicating form: ' + errorMessage, 'error');
                    $button.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                showMessage('Network error occurred. Please try again.', 'error');
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Click for copy tag
    $(document).on('click', '.bcf-mail-tag', function(e) {
        e.preventDefault();
        
        
    });
    
   
    
    // HTML Editor functionality
    var currentEditor = null;
    var lastSelection = null;
    
    // Initialize HTML editor
    function initializeHtmlEditor() {
        var $editor = $('#email-template-editor');
        var $textarea = $('#email-template');
        
        if ($editor.length) {
            $editor.on('input keyup paste', function() {
                var content = $editor.html();
                $textarea.val(content);
            });
        
            $editor.on('mouseup keyup', function() {
                saveSelection();
            });
            
            $editor.on('focus', function() {
                currentEditor = this;
            });
        }
    }
    
    // Save current selection
    function saveSelection() {
        if (window.getSelection) {
            var sel = window.getSelection();
            if (sel.getRangeAt && sel.rangeCount) {
                lastSelection = sel.getRangeAt(0);
            }
        }
    }
    
    // Restore selection
    function restoreSelection() {
        if (lastSelection) {
            if (window.getSelection) {
                var sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(lastSelection);
            }
        }
    }
    
    // Insert content at cursor in HTML editor
    function insertIntoEditor(content) {
        if (!currentEditor) return;
        
        restoreSelection();
        
        if (window.getSelection) {
            var sel = window.getSelection();
            if (sel.getRangeAt && sel.rangeCount) {
                var range = sel.getRangeAt(0);
                range.deleteContents();
                
                var temp = document.createElement('div');
                temp.innerHTML = content;
                while (temp.firstChild) {
                    range.insertNode(temp.firstChild);
                }
                range.collapse(false);
                sel.removeAllRanges();
                sel.addRange(range);
                
                // Trigger input event to sync with textarea
                $(currentEditor).trigger('input');
            }
        }
        currentEditor.focus();
    }
    
    // HTML Editor toolbar functionality
    $(document).on('click', '.bcf-format-btn', function(e) {
        e.preventDefault();
        
        var command = $(this).data('command');
        var value = $(this).data('value') || null;
        
        if (currentEditor) {
            currentEditor.focus();
            
            try {
                document.execCommand(command, false, value);
                
                // Update button state
                updateToolbarButtons();
                
                // Sync with textarea
                $('#email-template').val($('#email-template-editor').html());
                
            } catch (e) {
                console.error('Format command failed:', e);
            }
        }
    });
    
    // Update toolbar button states
    function updateToolbarButtons() {
        $('.bcf-format-btn').removeClass('active');
        
        var commands = ['bold', 'italic', 'underline'];
        commands.forEach(function(cmd) {
            if (document.queryCommandState(cmd)) {
                $('.bcf-format-btn[data-command="' + cmd + '"]').addClass('active');
            }
        });
    }
    
    // Variable insertion panel functionality
    $(document).on('click', '.bcf-insert-variable, .bcf-insert-variable-btn', function(e) {
        e.preventDefault();
        
        var target = $(this).data('target');
        if (target) {
            if (target === 'email-template-editor') {
                currentEditor = document.getElementById(target);
            } else {
                var $field = $('#' + target);
                if ($field.length) {
                    $field.focus();
                }
            }
        }
        
        showVariablePanel();
    });
    
    // Show variable insertion panel
    function showVariablePanel() {
        // Create overlay
        if (!$('.bcf-panel-overlay').length) {
            $('body').append('<div class="bcf-panel-overlay"></div>');
        }
        
        $('.bcf-panel-overlay').show();
        $('.bcf-variable-panel').show();
        
        // Update form variables in case form structure changed
        updateFormVariables();
    }
    
    // Hide variable insertion panel
    function hideVariablePanel() {
        $('.bcf-panel-overlay').hide();
        $('.bcf-variable-panel').hide();
    }
    
    // Close panel events
    $(document).on('click', '.bcf-close-panel, .bcf-panel-overlay', function(e) {
        e.preventDefault();
        hideVariablePanel();
    });
    
    // Prevent panel close when clicking inside
    $(document).on('click', '.bcf-variable-panel', function(e) {
        e.stopPropagation();
    });
    
    // Variable insertion
    $(document).on('click', '.bcf-variable-item', function(e) {
        e.preventDefault();
        
        var variable = $(this).data('variable');
        insertVariable(variable);
        hideVariablePanel();
    });
    
    // Template insertion
    $(document).on('click', '.bcf-template-item', function(e) {
        e.preventDefault();
        
        var template = $(this).data('template');
        insertVariable(template);
        hideVariablePanel();
    });
    
    // Insert variable into appropriate field
    function insertVariable(content) {
        if (currentEditor && currentEditor.id === 'email-template-editor') {
            // Insert into HTML editor
            insertIntoEditor(content);
        } else {
            // Insert into regular input/textarea
            var $activeField = $('.bcf-variable-field:focus');
            
            if ($activeField.length === 0) {
                $activeField = $('.bcf-variable-field').last();
                $activeField.focus();
            }
            
            if ($activeField.length > 0) {
                insertTagIntoField($activeField[0], content);
            }
        }
    }
    
    // Update form variables when form structure changes
    function updateFormVariables() {
        var formStructure = $('#form-structure').val() || $('textarea[name="form_structure"]').val();
        if (!formStructure) return;

        var matches = formStructure.match(/\[(?:text|email|tel|number|textarea|select|radio|checkbox|date)\*?\s+([a-zA-Z0-9_-]+)/g);
        var tags = [];
        
        if (matches) {
            matches.forEach(function(match) {
                var tag = match.replace(/\[(?:text|email|tel|number|textarea|select|radio|checkbox|date)\*?\s+/, '');
                tags.push(tag);
            });
            tags = [...new Set(tags)].sort();
        }
        
        // Update form variables list
        var $formVariables = $('#bcf-form-variables');
        if ($formVariables.length) {
            $formVariables.empty();
            
            if (tags.length > 0) {
                tags.forEach(function(tag) {
                    var $button = $('<button type="button" class="bcf-variable-item" data-variable="[' + tag + ']">' +
                        '<code>[' + tag + ']</code>' +
                        '</button>');
                    $formVariables.append($button);
                });
            } else {
                $formVariables.append('<p class="bcf-no-variables">No form fields available</p>');
            }
        }
    }
    


    // Initialize HTML editor when document is ready
    $(document).ready(function() {
        initializeHtmlEditor();
        
        // Update toolbar on selection change
        $(document).on('selectionchange', function() {
            if (currentEditor && document.activeElement === currentEditor) {
                updateToolbarButtons();
            }
        });
        
        // Email Manager functionality
        initializeEmailManager();
        
        // Mail tag click handler for copying
        $(document).on('click', '.bcf-mail-tag', function() {
            var $tag = $(this);
            var $code = $tag.find('code');
            var tagContent = $code.text();
            
            // Copy to clipboard
            if (navigator.clipboard && window.isSecureContext) {
                // Modern clipboard API
                navigator.clipboard.writeText(tagContent).then(function() {
                    showCopyNotification($tag, 'Copied!');
                }).catch(function() {
                    fallbackCopyTextToClipboard(tagContent, $tag);
                });
            } else {
                // Fallback for older browsers
                fallbackCopyTextToClipboard(tagContent, $tag);
            }
        });
    });
    
    // Fallback copy function for older browsers
    function fallbackCopyTextToClipboard(text, $element) {
        var textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.top = "0";
        textArea.style.left = "0";
        textArea.style.position = "fixed";
        textArea.style.opacity = "0";
        
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        
        try {
            var successful = document.execCommand('copy');
            if (successful) {
                showCopyNotification($element, 'Copied!');
            } else {
                showCopyNotification($element, 'Failed to copy', 'error');
            }
        } catch (err) {
            showCopyNotification($element, 'Failed to copy', 'error');
        }
        
        document.body.removeChild(textArea);
    }
    
    // Show copy notification
    function showCopyNotification($element, message, type) {
        // Remove existing notifications
        $('.bcf-copy-notification').remove();
        
        // Create notification
        var $notification = $('<div class="bcf-copy-notification">' + message + '</div>');
        $notification.addClass(type === 'error' ? 'bcf-copy-error' : 'bcf-copy-success');
        
        // Position notification near the clicked element
        var elementPos = $element.offset();
        $notification.css({
            position: 'absolute',
            top: elementPos.top - 30,
            left: elementPos.left,
            zIndex: 9999,
            padding: '5px 10px',
            borderRadius: '4px',
            fontSize: '12px',
            fontWeight: 'bold',
            color: '#fff',
            backgroundColor: type === 'error' ? '#dc3545' : '#2271b1',
            boxShadow: '0 2px 4px rgba(0,0,0,0.2)'
        });
        
        // Add to body
        $('body').append($notification);
        
        // Auto remove after 2 seconds
        setTimeout(function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        }, 2000);
    }

    // Email Manager Modal Functions
    function initializeEmailManager() {
        // View details click handler
        $(document).on('click', '.view-details', function(e) {
            e.preventDefault();
            var submissionId = $(this).data('submission-id');
            loadSubmissionDetails(submissionId);
        });
        
        // Close modal handlers
        $(document).on('click', '.modal-close, .modal-overlay', function() {
            $('#submission-details-modal').hide();
        });
    }
    
    // Load submission details via AJAX
    function loadSubmissionDetails(submissionId) {
        $('#submission-details-content').html(bcf_admin.messages.loading);
        $('#submission-details-modal').show();
        console.log(bcf_admin.nonce);
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'bcf_get_submission_details',
                submission_id: submissionId,
                nonce: (typeof bcfAdmin !== 'undefined' && bcfAdmin.emailManagerNonce) || bcf_admin.nonce || ''
            },
            success: function(response) {
                if (response.success) {
                    $('#submission-details-content').html(response.data);
                } else {
                    $('#submission-details-content').html('<p>' + (bcf_admin.messages.error) + '</p>');
                }
            },
            error: function() {
                $('#submission-details-content').html('<p>' + (bcf_admin.messages.error) + '</p>');
            }
        });
    }

    // Action Type Selection Handler
    $(document).on('change', '#action-type', function() {
        var selectedAction = $(this).val();
        
        // Hide all settings sections first
        $('.bcf-popup-settings, .bcf-redirect-settings').hide();
        
        // Show the appropriate settings section based on selection
        if (selectedAction === 'popup') {
            $('.bcf-popup-settings').show();
        } else if (selectedAction === 'redirect') {
            $('.bcf-redirect-settings').show();
        }
    });

    // Initialize action type visibility on page load
    $(document).ready(function() {
        var currentActionType = $('#action-type').val();
        if (currentActionType) {
            $('#action-type').trigger('change');
        }
        
        // Initialize tab functionality
        initializeTabs();
    });
    
    // Tab functionality
    function initializeTabs() {
        // Get active tab from URL or default to first tab
        var urlParams = new URLSearchParams(window.location.search);
        var activeTab = urlParams.get('active-tab') || 'form';
        
        // Show the active tab
        showTab(activeTab);
        
        // Add click handlers to tabs
        $('.bcf-button-tab').on('click', function() {
            var tabName = $(this).data('tab');
            showTab(tabName);
            updateUrl(tabName);
        });
    }
    
    // Show specific tab
    function showTab(tabName) {
        // Hide all content tabs
        $('.bcf-content-tab').removeClass('active');
        
        // Remove active class from all button tabs
        $('.bcf-button-tab').removeClass('active');
        
        // Show the selected content tab
        $('.bcf-content-tab[data-tab="' + tabName + '"]').addClass('active');
        
        // Add active class to the selected button tab
        $('.bcf-button-tab[data-tab="' + tabName + '"]').addClass('active');
    }
    
    // Update URL with active tab parameter
    function updateUrl(tabName) {
        var url = new URL(window.location);
        url.searchParams.set('active-tab', tabName);
        
        // Update URL without reloading the page
        window.history.replaceState({}, '', url);
    }

    // Resend email functionality
    $(document).on('click', '.resend-email', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var submissionId = $button.data('submission-id');
        var originalText = $button.text();
        
        $button.prop('disabled', true).text('Sending...');
        
        $.ajax({
            url: bcf_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'bcf_resend_email',
                submission_id: submissionId,
                nonce: bcf_admin.nonce
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showMessage(response.data.message, 'success');
                    // Reload page to update status
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showMessage('Error resending email: ' + response.data, 'error');
                    $button.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                showMessage('Network error occurred. Please try again.', 'error');
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Copy shortcode functionality

    // Email Manager Filter Functionality
    // $(document).ready(function() {
    //     // Initialize filter functionality
    //     initializeEmailManagerFilters();
    // });
    
    // function initializeEmailManagerFilters() {
    //     // Auto-submit form when filters change
    //     // $('.bcf-filter-form select, .bcf-filter-form input[type="date"]').on('change', function() {
    //     //     // Only auto-submit if form is selected
    //     //     if ($('#form-selector').val()) {
    //     //         $('.bcf-filter-form').submit();
    //     //     }
    //     // });
        
    //     // Highlight active filters
    //     highlightActiveFilters();
        
    //     // Add filter status indicators
    //     addFilterStatusIndicators();
    // }
    
    // function highlightActiveFilters() {
    //     // Check if any filters are active
    //     var hasActiveFilters = false;
        
    //     if ($('#status-filter').val()) {
    //         hasActiveFilters = true;
    //     }
        
    //     if ($('#date-from').val() || $('#date-to').val()) {
    //         hasActiveFilters = true;
    //     }
        
    //     // Show/hide clear filters button
    //     if (hasActiveFilters) {
    //         $('.bcf-clear-filters').show();
    //     } else {
    //         $('.bcf-clear-filters').hide();
    //     }
    // }
    
    // function addFilterStatusIndicators() {
    //     // Add filter count indicator
    //     var activeFilterCount = 0;
        
    //     if ($('#status-filter').val()) activeFilterCount++;
    //     if ($('#date-from').val()) activeFilterCount++;
    //     if ($('#date-to').val()) activeFilterCount++;

    // }
    
    // Date range validation
    $('#date-from, #date-to').on('change', function() {
        var dateFrom = $('#date-from').val();
        var dateTo = $('#date-to').val();
        
        if (dateFrom && dateTo && dateFrom > dateTo) {
            alert('Start date cannot be after end date');
            $(this).val('');
            return false;
        }
    });
    


});