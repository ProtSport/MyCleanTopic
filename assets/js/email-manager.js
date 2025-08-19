/**
 * Email Manager JavaScript
 * Handles email settings and test email functionality
 */

jQuery(document).ready(function($) {
    
    // Tab switching functionality
    $(".bcf-tab-button").on("click", function() {
        var tabName = $(this).data("tab");
        
        // Remove active class from all tabs and content
        $(".bcf-tab-button").removeClass("active");
        $(".bcf-tab-content").removeClass("active");
        
        // Add active class to clicked tab and corresponding content
        $(this).addClass("active");
        $(".bcf-tab-content[data-tab='" + tabName + "']").addClass("active");
    });
    
    // Priority method change handler
    $("#priority_method").on("change", function() {
        var priorityMethod = $(this).val();
        
        // Update hidden email method field based on priority method
        if (priorityMethod === "smtp-wpmail") {
            $("#email_method").val("wp_mail");
        } else if (priorityMethod === "centralized-server") {
            $("#email_method").val("centralized");
        }
    });
    
    // Initialize tab state on page load
    $(document).ready(function() {
        var priorityMethod = $("#priority_method").val();
        var emailMethod = $("#email_method").val();
        
        // Set tab based on priority method
        if (priorityMethod === "centralized-server") {
            // Show centralized server tab
            $(".bcf-tab-button[data-tab='centralized-server']").addClass("active");
            $(".bcf-tab-content[data-tab='centralized-server']").addClass("active");
            $(".bcf-tab-button[data-tab='smtp-wpmail']").removeClass("active");
            $(".bcf-tab-content[data-tab='smtp-wpmail']").removeClass("active");
        } else {
            // Show SMTP/wp_mail tab by default
            $(".bcf-tab-button[data-tab='smtp-wpmail']").addClass("active");
            $(".bcf-tab-content[data-tab='smtp-wpmail']").addClass("active");
            $(".bcf-tab-button[data-tab='centralized-server']").removeClass("active");
            $(".bcf-tab-content[data-tab='centralized-server']").removeClass("active");
        }
    });
    
    // Email settings form submission
    $("#bcf-email-settings-form").on("submit", function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submit = $form.find("#submit");
        var $spinner = $form.find(".spinner");
        
        $submit.prop("disabled", true);
        $spinner.addClass("is-active");
        
        var formData = new FormData(this);
        formData.append("action", "bcf_save_email_settings");
        formData.append("nonce", bcf_admin.nonce);
        
        $.ajax({
            url: bcf_admin.ajax_url,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                console.log(response);
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    var errorMessage = response.data.message || "Error saving email settings 2";
                    
                    // Handle validation errors
                    if (response.data.errors && response.data.errors.length > 0) {
                        errorMessage = response.data.message + '<br><ul>';
                        response.data.errors.forEach(function(error) {
                            errorMessage += '<li>' + error + '</li>';
                        });
                        errorMessage += '</ul>';
                    }
                    
                    showNotification(errorMessage, 'error');
                }
            },
            error: function() {
                showNotification("Error saving email settings 3", 'error');
            },
            complete: function() {
                $submit.prop("disabled", false);
                $spinner.removeClass("is-active");
            }
        });
    });
    
    // Test email form submission
    $("#bcf-test-email-form").on("submit", function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submit = $form.find("#send_test_email");
        var $spinner = $form.find(".spinner");
        var $result = $("#test_email_result");
        
        $submit.prop("disabled", true);
        $spinner.addClass("is-active");
        $result.hide();
        
        var formData = new FormData(this);
        formData.append("action", "bcf_send_test_email");
        formData.append("nonce", bcf_admin.nonce);
        
        $.ajax({
            url: bcf_admin.ajax_url,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $result.html('<div class="notice notice-success"><p>' + response.data.message + '</p></div>');
                } else {
                    $result.html('<div class="notice notice-error"><p>' + (response.data.message || "Error sending test email") + '</p></div>');
                }
                $result.show();
            },
            error: function() {
                $result.html('<div class="notice notice-error"><p>Error sending test email</p></div>');
                $result.show();
            },
            complete: function() {
                $submit.prop("disabled", false);
                $spinner.removeClass("is-active");
            }
        });
    });
    
    /**
     * Show notification message
     */
    function showNotification(message, type) {
        var $notification = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        
        // Remove existing notifications
        $('.bcf-notification').remove();
        
        // Add new notification after submit button
        $notification.addClass('bcf-notification');
        $('.bcf-email-settings .submit').after($notification);
        
        // Auto dismiss after 5 seconds
        setTimeout(function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
        
        // Make dismissible
        $notification.find('.notice-dismiss').on("click", function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        });
    }
    
});
