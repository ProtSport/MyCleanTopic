/**
 * Email Template JavaScript
 * Handles the email template configuration functionality
 */

jQuery(document).ready(function($) {
    
    // Ace Editor instance
    var aceEditor = null;
    
    // Initialize Ace Editor
    function initAceEditor() {
        if (typeof ace !== 'undefined' && $('#ace-editor-container').length) {
            aceEditor = ace.edit('ace-editor-container');
            aceEditor.setTheme('ace/theme/chrome');
            aceEditor.session.setMode('ace/mode/html');
            aceEditor.setOptions({
                enableBasicAutocompletion: true,
                enableLiveAutocompletion: true,
                enableSnippets: true,
                fontSize: '14px',
                showPrintMargin: false,
                showGutter: true,
                highlightActiveLine: true,
                wrap: true
            });
            
            // Set initial content
            var initialContent = $('#custom_html_template').val();
            aceEditor.setValue(initialContent, -1);
            
            // Sync Ace Editor content with hidden textarea
            aceEditor.getSession().on('change', function() {
                var content = aceEditor.getValue();
                $('#custom_html_template').val(content);
                
                // Debounce the preview update for better performance
                clearTimeout(window.htmlTemplateTimeout);
                window.htmlTemplateTimeout = setTimeout(function() {
                    updatePreview();
                }, 500); // 500ms delay
            });
        }
    }
    
    // Initialize color pickers with debounced change handler
    $("input[type=color]").wpColorPicker({
        change: function(event, ui) {
            // Debounce preview update to avoid too frequent updates during dragging
            clearTimeout(window.colorPickerTimeout);
            window.colorPickerTimeout = setTimeout(function() {
                updatePreview();
            }, 300); // 300ms delay
        },
        clear: function(event, ui) {
            // Immediate update when color is cleared
            updatePreview();
        }
    });
    
    // Form submission handler
    $("#bcf-email-template-form").on("submit", function(e) {
        e.preventDefault();
        
        // Sync Ace Editor content before submission
        if (aceEditor) {
            var content = aceEditor.getValue();
            $('#custom_html_template').val(content);
        }
        
        var $form = $(this);
        var $submit = $form.find("#submit");
        var $spinner = $form.find(".spinner");
        
        $submit.prop("disabled", true);
        $spinner.addClass("is-active");
        
        var formData = new FormData(this);
        console.log(formData);
        formData.append("action", "bcf_save_email_template");
        formData.append("nonce", bcfEmailTemplate.nonce);
        $.ajax({
            url: ajaxurl,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 500);
                } else {
                    showNotification("Error saving settings", 'error');
                }
            },
            error: function() {
                showNotification("Error saving settings", 'error');
            },
            complete: function() {
                $submit.prop("disabled", false);
                $spinner.removeClass("is-active");
            }
        });
    });
    
    // Template type change handler
    $("#template_type").on("change", function() {
        var templateType = $(this).val();
        console.log("Template type changed to:", templateType);
        if (templateType === 'custom_html') {
            $(".email-template-settings").hide();
            $("#custom_html_field").show();
            
            // Initialize Ace Editor when custom HTML is selected
            setTimeout(function() {
                if (!aceEditor) {
                    initAceEditor();
                }
            }, 100);
        } else {
            $(".email-template-settings").show();
            $("#custom_html_field").hide();
        }
        // Update preview when template type changes
        updatePreview();
    });
    
    // Initialize template type visibility on page load
    $(document).ready(function() {
        var templateType = $("#template_type").val();
        console.log("Initial template type:", templateType);
        if (templateType === 'custom_html') {
            $(".email-template-settings").hide();
            $("#custom_html_field").show();
            
            // Initialize Ace Editor on page load if custom HTML is selected
            setTimeout(function() {
                initAceEditor();
            }, 100);
        } else {
            $(".email-template-settings").show();
            $("#custom_html_field").hide();
        }
        // Update preview on page load
        updatePreview();
    });
    
    // Reset HTML template button
    $("#reset_html_template").on("click", function() {
        if (confirm("Are you sure you want to reset the HTML template to default?")) {
            $.ajax({
                url: ajaxurl,
                type: "POST",
                data: {
                    action: "bcf_get_default_html_template",
                    nonce: bcfEmailTemplate.nonce
                },
                success: function(response) {
                    if (response.success) {
                        if (aceEditor) {
                            aceEditor.setValue(response.data.template, -1);
                        } else {
                            $("#custom_html_template").val(response.data.template);
                        }
                        updatePreview();
                    } else {
                        alert("Error loading default template");
                    }
                },
                error: function() {
                    alert("Error loading default template");
                }
            });
        }
    });
    
    // Live preview update for non-color inputs
    $("input:not([type=color]), select, textarea").on("change", function() {
        updatePreview();
    });
    
    // Live preview update for custom HTML template (fallback for textarea)
    $("#custom_html_template").on("input", function() {
        // Only trigger if Ace Editor is not active
        if (!aceEditor) {
            // Debounce the preview update for better performance
            clearTimeout(window.htmlTemplateTimeout);
            window.htmlTemplateTimeout = setTimeout(function() {
                updatePreview();
            }, 500); // 500ms delay
        }
    });
    
    /**
     * Update preview with current form values
     */
    function updatePreview() {
        // Sync Ace Editor content before updating preview
        if (aceEditor) {
            var content = aceEditor.getValue();
            $('#custom_html_template').val(content);
        }
        
        var formData = new FormData($("#bcf-email-template-form")[0]);
        formData.append("action", "bcf_save_email_template");
        formData.append("nonce", bcfEmailTemplate.nonce);
        
        console.log(formData);
        $.ajax({
            url: ajaxurl,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $("#bcf-email-preview").html(response.data.preview_html);
                }
            }
        });
    }
    
    /**
     * Show notification message
     */
    function showNotification(message, type) {
        var $notification = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        $('.bcf-notification').remove();
        $notification.addClass('bcf-notification');
        $('.submit').after($notification);
        
        setTimeout(function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
        
        $notification.find('.notice-dismiss').on('click', function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        });
    }
    
    /**
     * Initialize tooltips for form fields
     */
    function initTooltips() {
        $('.bcf-field-group .description').each(function() {
            var $description = $(this);
            var $field = $description.closest('.bcf-field-group').find('input, select, textarea');
            
            if ($field.length) {
                $field.attr('title', $description.text());
            }
        });
    }
    
    // Initialize tooltips
    initTooltips();
    
    // Handle window resize for Ace Editor
    $(window).on('resize', function() {
        if (aceEditor) {
            aceEditor.resize();
        }
    });
    
}); 