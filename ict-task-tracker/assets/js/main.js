// Main JavaScript for the application

document.addEventListener('DOMContentLoaded', function() {
    // Notification bell click handler
    const notificationBell = document.querySelector('.notification');
    if (notificationBell) {
        notificationBell.addEventListener('click', function() {
            // In a real application, this would fetch and display notifications
            alert('Notifications would be displayed here');
        });
    }
    
    // Mark notifications as read
    const markReadForm = document.querySelector('form[action*="mark_notifications_read"]');
    if (markReadForm) {
        markReadForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            fetch(this.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(new FormData(this))
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        });
    }
    
    // Update task status
    const statusForms = document.querySelectorAll('form[action*="update_task_status"]');
    statusForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            fetch(this.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(new FormData(this))
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        });
    });
    
    // Filter forms - prevent default and handle with fetch
    const filterForms = document.querySelectorAll('.filters form');
    filterForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const params = new URLSearchParams(new FormData(this));
            window.location.search = params.toString();
        });
    });
    
    // Initialize any charts if they exist
    if (typeof Chart !== 'undefined') {
        initializeCharts();
    }
});

function initializeCharts() {
    // This function would initialize any charts on the page
    // The actual chart initialization is done inline in the PHP files where needed
}

// Function to handle status modal
function openStatusModal(taskId, currentStatus) {
    document.getElementById('modal_task_id').value = taskId;
    document.getElementById('modal_status').value = currentStatus;
    document.getElementById('statusModal').style.display = 'block';
}

function closeStatusModal() {
    document.getElementById('statusModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('statusModal');
    if (event.target == modal) {
        closeStatusModal();
    }
};