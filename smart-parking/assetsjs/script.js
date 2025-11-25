document.addEventListener('DOMContentLoaded', function() {
    // Auto-update the page every 30 seconds
    setTimeout(function() {
        window.location.reload();
    }, 30000);
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});