/**
 * Pracify - Dashboard JavaScript
 */

$(document).ready(function() {
    // Dashboard sidebar toggle
    $('#sidebarToggle').on('click', function() {
        $('.dashboard-sidebar').toggleClass('active');
        $('.dashboard-main').toggleClass('sidebar-collapsed');
        
        // Store preference in localStorage
        var isCollapsed = $('.dashboard-sidebar').hasClass('active');
        localStorage.setItem('sidebarCollapsed', isCollapsed);
    });
    
    // Restore sidebar state
    var sidebarCollapsed = localStorage.getItem('sidebarCollapsed');
    if (sidebarCollapsed === 'true') {
        $('.dashboard-sidebar').addClass('active');
        $('.dashboard-main').addClass('sidebar-collapsed');
    }
    
    // Close sidebar when clicking outside on mobile
    $(document).on('click', function(event) {
        if ($(window).width() < 992) {
            if (!$(event.target).closest('.dashboard-sidebar').length && 
                !$(event.target).closest('#sidebarToggle').length &&
                $('.dashboard-sidebar').hasClass('active')) {
                $('.dashboard-sidebar').removeClass('active');
            }
        }
    });
    
    // Load dashboard stats
    loadDashboardStats();
    
    // Load recent activity
    loadRecentActivity();
    
    // Load notifications
    loadDashboardNotifications();
    
    // Load messages
    loadRecentMessages();
    
    // Auto-refresh dashboard data every 60 seconds
    setInterval(function() {
        loadDashboardStats();
        loadRecentActivity();
        loadDashboardNotifications();
    }, 60000);
    
    // Quick stats update
    $('.refresh-stats').on('click', function() {
        loadDashboardStats();
        showToast('Stats updated!', 'success');
    });
    
    // Chart initialization
    initializeCharts();
    
    // Task completion
    $('.complete-task').on('click', function() {
        var taskId = $(this).data('task-id');
        var taskElement = $(this).closest('.task-item');
        
        $.ajax({
            url: 'ajax/complete-task.php',
            method: 'POST',
            data: { task_id: taskId },
            success: function(response) {
                if (response.success) {
                    taskElement.addClass('completed').fadeOut(500, function() {
                        $(this).remove();
                        updateTaskCount();
                    });
                }
            }
        });
    });
    
    // Mark all notifications as read
    $('#mark-all-read').on('click', function() {
        $.ajax({
            url: 'ajax/mark-all-notifications-read.php',
            method: 'POST',
            success: function() {
                $('.notification-item').removeClass('unread');
                updateNotificationCount();
                showToast('All notifications marked as read', 'success');
            }
        });
    });
    
    // Quick action buttons
    $('.quick-action').on('click', function() {
        var action = $(this).data('action');
        var url = $(this).data('url');
        
        if (url) {
            window.location.href = url;
        } else {
            performQuickAction(action);
        }
    });
    
    // Search in dashboard
    $('#dashboard-search').on('keyup', function() {
        var query = $(this).val();
        if (query.length >= 2) {
            searchDashboard(query);
        }
    });
    
    // Filter dashboard data
    $('.dashboard-filter').on('change', function() {
        var filter = $(this).val();
        var type = $(this).data('type');
        
        filterDashboardData(type, filter);
    });
    
    // Export dashboard data
    $('.export-data').on('click', function() {
        var format = $(this).data('format');
        var type = $(this).data('type');
        
        exportDashboardData(type, format);
    });
});

// Load dashboard statistics
function loadDashboardStats() {
    $.ajax({
        url: 'ajax/dashboard-stats.php',
        method: 'GET',
        success: function(response) {
            if (response.success) {
                // Update stats cards
                for (var key in response.stats) {
                    if ($('#' + key + '-stat').length) {
                        $('#' + key + '-stat').text(response.stats[key]);
                    }
                }
                
                // Update progress bars
                if (response.progress) {
                    for (var key in response.progress) {
                        var progressBar = $('#' + key + '-progress');
                        if (progressBar.length) {
                            progressBar.css('width', response.progress[key] + '%');
                            progressBar.text(response.progress[key] + '%');
                        }
                    }
                }
            }
        }
    });
}

// Load recent activity
function loadRecentActivity() {
    $.ajax({
        url: 'ajax/recent-activity.php',
        method: 'GET',
        success: function(response) {
            $('#recent-activity').html(response);
        }
    });
}

// Load dashboard notifications
function loadDashboardNotifications() {
    $.ajax({
        url: 'ajax/dashboard-notifications.php',
        method: 'GET',
        success: function(response) {
            $('#dashboard-notifications').html(response);
            updateNotificationCount();
        }
    });
}

// Load recent messages
function loadRecentMessages() {
    $.ajax({
        url: 'ajax/recent-messages.php',
        method: 'GET',
        success: function(response) {
            $('#recent-messages').html(response);
            updateMessageCount();
        }
    });
}

// Initialize charts
function initializeCharts() {
    // Revenue chart
    $.ajax({
        url: 'ajax/chart-data.php?type=revenue',
        method: 'GET',
        success: function(data) {
            if (data.success) {
                renderRevenueChart(data.labels, data.values);
            }
        }
    });
    
    // Enrollment chart
    $.ajax({
        url: 'ajax/chart-data.php?type=enrollments',
        method: 'GET',
        success: function(data) {
            if (data.success) {
                renderEnrollmentChart(data.labels, data.values);
            }
        }
    });
    
    // Activity chart
    $.ajax({
        url: 'ajax/chart-data.php?type=activity',
        method: 'GET',
        success: function(data) {
            if (data.success) {
                renderActivityChart(data.labels, data.values);
            }
        }
    });
}

// Render revenue chart
function renderRevenueChart(labels, values) {
    var ctx = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Revenue',
                data: values,
                borderColor: '#3498db',
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'PKR ' + value;
                        }
                    }
                }
            }
        }
    });
}

// Render enrollment chart
function renderEnrollmentChart(labels, values) {
    var ctx = document.getElementById('enrollmentChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Enrollments',
                data: values,
                backgroundColor: '#2ecc71',
                borderColor: '#27ae60',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            }
        }
    });
}

// Render activity chart
function renderActivityChart(labels, values) {
    var ctx = document.getElementById('activityChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: [
                    '#3498db',
                    '#2ecc71',
                    '#f39c12',
                    '#e74c3c',
                    '#9b59b6'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

// Perform quick action
function performQuickAction(action) {
    $.ajax({
        url: 'ajax/quick-action.php',
        method: 'POST',
        data: { action: action },
        success: function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                if (response.redirect) {
                    setTimeout(function() {
                        window.location.href = response.redirect;
                    }, 1000);
                }
            }
        }
    });
}

// Search dashboard
function searchDashboard(query) {
    $.ajax({
        url: 'ajax/dashboard-search.php',
        method: 'GET',
        data: { q: query },
        success: function(response) {
            $('#search-results').html(response).show();
        }
    });
}

// Filter dashboard data
function filterDashboardData(type, filter) {
    $.ajax({
        url: 'ajax/filter-dashboard.php',
        method: 'GET',
        data: { type: type, filter: filter },
        success: function(response) {
            $('#dashboard-content').html(response);
        }
    });
}

// Export dashboard data
function exportDashboardData(type, format) {
    window.location.href = 'ajax/export-data.php?type=' + type + '&format=' + format;
}

// Update task count
function updateTaskCount() {
    var count = $('.task-item:not(.completed)').length;
    $('#task-count').text(count);
}

// Update notification count
function updateNotificationCount() {
    var count = $('.notification-item.unread').length;
    $('.notification-count').text(count > 0 ? count : '');
}

// Update message count
function updateMessageCount() {
    $.ajax({
        url: 'ajax/get-message-count.php',
        method: 'GET',
        success: function(count) {
            $('.message-count').text(count > 0 ? count : '');
        }
    });
}

// Toggle dashboard view
function toggleDashboardView(view) {
    $('.dashboard-view').removeClass('active');
    $('#' + view + '-view').addClass('active');
    localStorage.setItem('dashboardView', view);
}

// Load saved dashboard view
var savedView = localStorage.getItem('dashboardView');
if (savedView) {
    toggleDashboardView(savedView);
}