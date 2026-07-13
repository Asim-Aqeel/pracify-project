/**
 * Pracify - Main JavaScript File
 */

$(document).ready(function() {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Initialize popovers
    $('[data-bs-toggle="popover"]').popover();
    
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        $('.alert:not(.alert-permanent)').fadeOut('slow');
    }, 5000);
    
    // Password strength indicator
    $('input[type="password"]').on('keyup', function() {
        var password = $(this).val();
        var strength = 0;
        
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/)) strength++;
        if (password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;
        
        var strengthText = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'][strength];
        var strengthClass = ['danger', 'warning', 'info', 'primary', 'success'][strength];
        
        $('#password-strength').removeClass().addClass('badge bg-' + strengthClass).text(strengthText);
    });
    
    // Form validation
    $('form').on('submit', function(e) {
        var form = $(this);
        var requiredFields = form.find('[required]');
        var isValid = true;
        
        requiredFields.each(function() {
            if ($(this).val().trim() === '') {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            showToast('Please fill all required fields', 'danger');
        }
    });
    
    // Image preview for file uploads
    $('input[type="file"]').on('change', function(e) {
        var input = $(this);
        var previewId = input.data('preview');
        
        if (previewId) {
            var file = e.target.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#' + previewId).attr('src', e.target.result).show();
                }
                reader.readAsDataURL(file);
            }
        }
    });
    
    // Character counter for textareas
    $('textarea[maxlength]').each(function() {
        var maxLength = $(this).attr('maxlength');
        var counter = $('<small class="text-muted float-end"><span class="char-count">0</span>/' + maxLength + '</small>');
        $(this).after(counter);
        
        $(this).on('keyup', function() {
            var length = $(this).val().length;
            $(this).next('.char-count').text(length);
            
            if (length > maxLength) {
                $(this).next().addClass('text-danger');
            } else {
                $(this).next().removeClass('text-danger');
            }
        });
    });
    
    // Load more functionality
    $('.load-more-btn').on('click', function() {
        var btn = $(this);
        var url = btn.data('url');
        var container = btn.data('container');
        var page = btn.data('page') || 2;
        
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Loading...');
        
        $.ajax({
            url: url,
            method: 'GET',
            data: { page: page },
            success: function(response) {
                if (response.trim()) {
                    $(container).append(response);
                    btn.data('page', page + 1);
                    btn.prop('disabled', false).html('Load More');
                } else {
                    btn.remove();
                }
            },
            error: function() {
                btn.prop('disabled', false).html('Load More');
                showToast('Error loading more content', 'danger');
            }
        });
    });
    
    // Mark notifications as read
    $('.notification-item').on('click', function() {
        var notificationId = $(this).data('id');
        
        if (notificationId) {
            $.ajax({
                url: 'ajax/mark-notification-read.php',
                method: 'POST',
                data: { notification_id: notificationId }
            });
        }
    });
    
    // Toggle password visibility
    $('.toggle-password').on('click', function() {
        var input = $(this).parent().find('input');
        var icon = $(this).find('i');
        
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });
    
    // Copy to clipboard
    $('.copy-to-clipboard').on('click', function() {
        var text = $(this).data('text');
        navigator.clipboard.writeText(text).then(function() {
            showToast('Copied to clipboard!', 'success');
        });
    });
    
    // Rating stars
    $('.rating-stars i').on('mouseenter', function() {
        var rating = $(this).data('rating');
        $(this).parent().find('i').each(function(index) {
            if (index < rating) {
                $(this).addClass('text-warning').removeClass('text-muted');
            } else {
                $(this).removeClass('text-warning').addClass('text-muted');
            }
        });
    });
    
    $('.rating-stars').on('mouseleave', function() {
        $(this).find('i').each(function() {
            if ($(this).hasClass('selected')) {
                $(this).addClass('text-warning').removeClass('text-muted');
            } else {
                $(this).removeClass('text-warning').addClass('text-muted');
            }
        });
    });
    
    $('.rating-stars i').on('click', function() {
        var rating = $(this).data('rating');
        $(this).parent().data('rating', rating);
        $(this).parent().find('i').removeClass('selected');
        $(this).parent().find('i').each(function(index) {
            if (index < rating) {
                $(this).addClass('selected text-warning').removeClass('text-muted');
            } else {
                $(this).removeClass('selected text-warning').addClass('text-muted');
            }
        });
    });
    
    // Initialize counts
    updateNotificationCount();
    updateMessageCount();
    
    // Auto-update every 30 seconds
    setInterval(function() {
        updateNotificationCount();
        updateMessageCount();
    }, 30000);
});

// Show toast notification
function showToast(message, type = 'info') {
    var toast = $('<div class="toast align-items-center text-white bg-' + type + ' border-0" role="alert">' +
        '<div class="d-flex">' +
        '<div class="toast-body">' + message + '</div>' +
        '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>' +
        '</div>' +
        '</div>');
    
    $('.toast-container').append(toast);
    var bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    toast.on('hidden.bs.toast', function() {
        $(this).remove();
    });
}

// Update notification count
function updateNotificationCount() {
    $.ajax({
        url: 'ajax/get-notification-count.php',
        method: 'GET',
        success: function(count) {
            $('.notification-count').text(count > 0 ? count : '');
            $('.notification-count-badge').text(count);
        }
    });
}

// Update message count
function updateMessageCount() {
    $.ajax({
        url: 'ajax/get-message-count.php',
        method: 'GET',
        success: function(count) {
            $('.message-count').text(count > 0 ? count : '');
            $('.message-count-badge').text(count);
        }
    });
}

// Confirm action
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Toggle sidebar on mobile
function toggleSidebar() {
    $('.dashboard-sidebar').toggleClass('active');
}

// Search functionality
function performSearch(query, type) {
    $.ajax({
        url: 'ajax/search.php',
        method: 'GET',
        data: { q: query, type: type },
        success: function(response) {
            $('#search-results').html(response);
        }
    });
}

// Load more comments
function loadComments(postId, page) {
    $.ajax({
        url: 'ajax/load-comments.php',
        method: 'GET',
        data: { post_id: postId, page: page },
        success: function(response) {
            $('#comments-container-' + postId).append(response);
        }
    });
}

// Like/unlike post
function toggleLike(postId) {
    $.ajax({
        url: 'ajax/toggle-like.php',
        method: 'POST',
        data: { post_id: postId },
        success: function(response) {
            if (response.success) {
                $('#like-count-' + postId).text(response.likes_count);
                $('#like-btn-' + postId).toggleClass('text-danger');
            }
        }
    });
}

// Share post
function sharePost(postId) {
    $.ajax({
        url: 'ajax/share-post.php',
        method: 'POST',
        data: { post_id: postId },
        success: function(response) {
            if (response.success) {
                showToast('Post shared successfully!', 'success');
                $('#share-count-' + postId).text(response.shares_count);
            }
        }
    });
}

// Send connection request
function sendConnectionRequest(userId) {
    $.ajax({
        url: 'ajax/send-connection-request.php',
        method: 'POST',
        data: { user_id: userId },
        success: function(response) {
            if (response.success) {
                showToast('Connection request sent!', 'success');
                $('#connection-btn-' + userId).prop('disabled', true).text('Request Sent');
            }
        }
    });
}

// Update profile picture
function updateProfilePicture(input) {
    var formData = new FormData();
    formData.append('profile_picture', input.files[0]);
    
    $.ajax({
        url: 'ajax/update-profile-picture.php',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            if (response.success) {
                $('.profile-picture').attr('src', response.new_url);
                showToast('Profile picture updated!', 'success');
            } else {
                showToast(response.message, 'danger');
            }
        }
    });
}