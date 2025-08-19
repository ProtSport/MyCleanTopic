jQuery(document).ready(function($) {
    
    // Modal functionality
    var modal = $('#edit-ip-modal');
    var closeBtn = $('.bcf-modal-close');
    var cancelBtn = $('.bcf-modal-cancel');
    
    // Open modal when edit button is clicked
    $(document).on('click', '.edit-ip-btn', function() {
        var id = $(this).data('id');
        var description = $(this).data('description');
        
        $('#edit_ip_id').val(id);
        $('#edit_description').val(description);
        modal.show();
    });
    
    // Close modal when X is clicked
    closeBtn.click(function() {
        modal.hide();
    });
    
    // Close modal when Cancel button is clicked
    cancelBtn.click(function() {
        modal.hide();
    });
    
    // Close modal when clicking outside of it
    $(window).click(function(event) {
        if (event.target == modal[0]) {
            modal.hide();
        }
    });
    
    // Close modal on escape key
    $(document).keyup(function(e) {
        if (e.key === "Escape") {
            modal.hide();
        }
    });
    
    // IP address validation
    $('#ip_address').on('input', function() {
        var ip = $(this).val();
        var isValid = validateIPAddress(ip);
        
        if (ip && !isValid) {
            $(this).addClass('error');
            if (!$(this).next('.ip-error').length) {
                $(this).after('<span class="ip-error" style="color: #d63638; font-size: 12px; display: block; margin-top: 5px;">' + 
                    'Please enter a valid IP address (e.g., 192.168.1.1 or 2001:db8::1)' + '</span>');
            }
        } else {
            $(this).removeClass('error');
            $(this).next('.ip-error').remove();
        }
    });
    
    // Form submission validation
    $('form').on('submit', function() {
        var ipInput = $('#ip_address');
        var ip = ipInput.val();
        
        if (ip && !validateIPAddress(ip)) {
            ipInput.focus();
            return false;
        }
    });
    
    // IP address validation function
    function validateIPAddress(ip) {
        // IPv4 regex
        var ipv4Regex = /^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/;
        
        // IPv6 regex (simplified)
        var ipv6Regex = /^(?:[0-9a-fA-F]{1,4}:){7}[0-9a-fA-F]{1,4}$|^::1$|^::$/;
        
        return ipv4Regex.test(ip) || ipv6Regex.test(ip);
    }
    
    // Auto-resize textarea
    $('textarea').on('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
    
    // Confirm deletion
    $('.button-link-delete').on('click', function(e) {
        if (!confirm('Are you sure you want to remove this IP from blacklist?')) {
            e.preventDefault();
            return false;
        }
    });
    
    // Success message auto-hide
    setTimeout(function() {
        $('.notice-success').fadeOut('slow');
    }, 5000);
    
    // Error message auto-hide
    setTimeout(function() {
        $('.notice-error').fadeOut('slow');
    }, 8000);
    
    // Add loading state to submit buttons
    $('form').on('submit', function() {
        var submitBtn = $(this).find('input[type="submit"], button[type="submit"]');
        submitBtn.prop('disabled', true);
        submitBtn.val('Processing...');
    });
    
    // Tooltip for description field
    $('#description').attr('title', 'Enter a reason for blocking this IP address (e.g., spam, bot, suspicious activity)');
    
    // Keyboard shortcuts
    $(document).keydown(function(e) {
        // Ctrl/Cmd + Enter to submit form
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 13) {
            var activeForm = $('form:has(:focus)');
            if (activeForm.length) {
                activeForm.submit();
            }
        }
    });
    
    // Search functionality (if needed in future)
    $('#ip-search').on('input', function() {
        var searchTerm = $(this).val().toLowerCase();
        $('.bcf-blacklist-table tbody tr').each(function() {
            var ipAddress = $(this).find('td:first').text().toLowerCase();
            var description = $(this).find('td:nth-child(2)').text().toLowerCase();
            
            if (ipAddress.includes(searchTerm) || description.includes(searchTerm)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
    
    // Bulk actions (if needed in future)
    $('#select-all').on('change', function() {
        $('.ip-checkbox').prop('checked', $(this).prop('checked'));
    });
    
    // Responsive table handling
    function handleResponsiveTable() {
        if ($(window).width() < 782) {
            $('.bcf-blacklist-table').addClass('responsive');
        } else {
            $('.bcf-blacklist-table').removeClass('responsive');
        }
    }
    
    $(window).on('resize', handleResponsiveTable);
    handleResponsiveTable();
    
    // Accessibility improvements
    $('.edit-ip-btn').attr('aria-label', 'Edit IP description');
    $('.button-link-delete').attr('aria-label', 'Remove IP from blacklist');
    closeBtn.attr('aria-label', 'Close modal');
    
    // Focus management for modal
    modal.on('shown', function() {
        $('#edit_description').focus();
    });
    
    // Prevent form submission on Enter in textarea
    $('textarea').on('keydown', function(e) {
        if (e.keyCode === 13 && e.ctrlKey) {
            $(this).closest('form').submit();
        }
    });
    
    // AJAX Export functionality
    $('#bcf-export-blacklist').on('click', function() {
        var $button = $(this);
        var originalText = $button.text();
        
        // Show loading state
        $button.prop('disabled', true);
        $button.text(bcf_ajax.exporting_text);
        
        // Make AJAX request
        $.ajax({
            url: bcf_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'bcf_export_blacklist',
                nonce: bcf_ajax.nonce
            },
            success: function(response) {
                console.log('BCF Export: AJAX response received:', response);
                
                if (response.success) {
                    // Create and download file
                    var csvContent = response.data.csv_content;
                    var filename = response.data.filename;
                    
                    // Create blob and download
                    var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                    var link = document.createElement('a');
                    
                    if (link.download !== undefined) {
                        var url = URL.createObjectURL(blob);
                        link.setAttribute('href', url);
                        link.setAttribute('download', filename);
                        link.style.visibility = 'hidden';
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                    } else {
                        window.open('data:text/csv;charset=utf-8,' + encodeURIComponent(csvContent));
                    }
                    
                    // Show success message
                    showNotice('success', bcf_ajax.export_success);
                } else {
                    showNotice('error', response.data || bcf_ajax.export_error);
                }
            },
            error: function(xhr, status, error) {
                showNotice('error', bcf_ajax.export_error);
            },
            complete: function() {
                // Restore button state
                $button.prop('disabled', false);
                $button.text(originalText);
            }
        });
    });
    
    // Helper function to show notices
    function showNotice(type, message) {
        var noticeClass = type === 'success' ? 'notice-success' : 'notice-error';
        var notice = $('<div class="notice ' + noticeClass + '"><p>' + message + '</p></div>');
        
        // Insert notice at the top of the page
        $('.wrap h1').after(notice);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            notice.fadeOut('slow', function() {
                $(this).remove();
            });
        }, 5000);
    }
    
});
