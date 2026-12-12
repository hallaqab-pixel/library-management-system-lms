/**
 * Pure Vanilla JavaScript helpers for LMS (No external libraries).
 */
function confirmAction(message) {
    return window.confirm(message || 'Are you sure you want to proceed?');
}

// Automatically fade out success flash banners after 5 seconds
document.addEventListener('DOMContentLoaded', function () {
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(function () {
            successAlert.style.transition = 'opacity 0.5s ease';
            successAlert.style.opacity = '0';
            setTimeout(function () {
                successAlert.remove();
            }, 500);
        }, 5000);
    }
});
