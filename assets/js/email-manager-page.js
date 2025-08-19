/**
 * Email Manager Page JavaScript
 * Handles modal functionality for viewing submission details and logs
 */

jQuery(document).ready(function($) {
    
    // View submission details
    $(document).on('click', '.view-details', function(e) {
        e.preventDefault();
        
        var submissionId = $(this).data('submission-id');
        var modal = $('#submission-details-modal');
        var content = $('#submission-details-content');
        
        content.html('Loading...');
        modal.show();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'bcf_get_submission_details',
                submission_id: submissionId,
                nonce: bcfAdmin.emailManagerNonce
            },
            success: function(response) {
                if (response.success) {
                    content.html(response.data);
                } else {
                    content.html('<p class="error">' + (response.data || 'Error loading details') + '</p>');
                }
            },
            error: function() {
                content.html('<p class="error">Error loading details</p>');
            }
        });
    });
    
    // View submission logs
    $(document).on('click', '.view-logs', function(e) {
        e.preventDefault();
        
        var submissionId = $(this).data('submission-id');
        var modal = $('#submission-logs-modal');
        var content = $('#submission-logs-content');
        
        content.html('Loading...');
        modal.show();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'bcf_get_submission_logs',
                submission_id: submissionId,
                nonce: bcfAdmin.emailManagerNonce
            },
            success: function(response) {
                if (response.success) {
                    content.html(response.data);
                } else {
                    content.html('<p class="error">' + (response.data || 'Error loading logs') + '</p>');
                }
            },
            error: function() {
                content.html('<p class="error">Error loading logs</p>');
            }
        });
    });
    
    // Resend email
    $(document).on('click', '.resend-email', function(e) {
        e.preventDefault();
        
        if (!confirm('Are you sure you want to resend this email?')) {
            return;
        }
        
        var button = $(this);
        var submissionId = button.data('submission-id');
        var originalText = button.text();
        
        button.prop('disabled', true).text('Sending...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'bcf_resend_email',
                submission_id: submissionId,
                nonce: bcfAdmin.emailManagerNonce
            },
            success: function(response) {
                if (response.success) {
                    alert('Email resent successfully!');
                    location.reload(); // Reload to update status
                } else {
                    alert('Error: ' + (response.data || 'Failed to resend email'));
                }
            },
            error: function() {
                alert('Error: Failed to resend email');
            },
            complete: function() {
                button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Close modal
    $(document).on('click', '.modal-close, .modal-overlay', function() {
        $('.modal-content').parent().hide();
    });
    
    // Close modal on escape key
    $(document).keyup(function(e) {
        if (e.key === "Escape") {
            $('.modal-content').parent().hide();
        }
    });
    
    // Form selector change
    $('#form-selector').on('change', function() {
        if ($(this).val()) {
            $(this).closest('form').submit();
        }
    });
    
});
