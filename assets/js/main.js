// Main JavaScript for frontend functionality

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    initTooltips();
    
    // Initialize form validations
    initFormValidations();
    
    // Initialize file upload preview
    initFileUpload();
    
    // Initialize status filters
    initStatusFilters();
});

// Tooltip functionality
function initTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(e) {
    const tooltipText = this.getAttribute('data-tooltip');
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = tooltipText;
    tooltip.style.position = 'absolute';
    tooltip.style.background = 'rgba(0,0,0,0.8)';
    tooltip.style.color = 'white';
    tooltip.style.padding = '5px 10px';
    tooltip.style.borderRadius = '4px';
    tooltip.style.fontSize = '12px';
    tooltip.style.zIndex = '1000';
    tooltip.style.top = (e.pageY + 10) + 'px';
    tooltip.style.left = (e.pageX + 10) + 'px';
    
    document.body.appendChild(tooltip);
    this.tooltipElement = tooltip;
}

function hideTooltip() {
    if (this.tooltipElement) {
        this.tooltipElement.remove();
        this.tooltipElement = null;
    }
}

// Form validation
function initFormValidations() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    });
}

function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    
    inputs.forEach(input => {
        // Clear previous errors
        const errorElement = input.nextElementSibling;
        if (errorElement && errorElement.classList.contains('error-message')) {
            errorElement.remove();
        }
        
        // Validate input
        if (!input.value.trim()) {
            showError(input, 'This field is required');
            isValid = false;
        } else if (input.type === 'email') {
            if (!isValidEmail(input.value)) {
                showError(input, 'Please enter a valid email address');
                isValid = false;
            }
        } else if (input.type === 'password' && input.hasAttribute('data-min-length')) {
            const minLength = parseInt(input.getAttribute('data-min-length'));
            if (input.value.length < minLength) {
                showError(input, `Password must be at least ${minLength} characters`);
                isValid = false;
            }
        }
    });
    
    // Password confirmation validation
    const password = form.querySelector('input[name="password"]');
    const confirmPassword = form.querySelector('input[name="confirm_password"]');
    
    if (password && confirmPassword) {
        if (password.value !== confirmPassword.value) {
            showError(confirmPassword, 'Passwords do not match');
            isValid = false;
        }
    }
    
    return isValid;
}

function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function showError(input, message) {
    input.style.borderColor = '#e53e3e';
    
    const errorElement = document.createElement('div');
    errorElement.className = 'error-message';
    errorElement.style.color = '#e53e3e';
    errorElement.style.fontSize = '0.875rem';
    errorElement.style.marginTop = '0.25rem';
    errorElement.textContent = message;
    
    input.parentNode.insertBefore(errorElement, input.nextSibling);
}

// File upload functionality
function initFileUpload() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    
    fileInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            const files = e.target.files;
            const previewContainer = document.getElementById('file-preview');
            
            if (!previewContainer) {
                // Create preview container if it doesn't exist
                const container = document.createElement('div');
                container.id = 'file-preview';
                container.style.marginTop = '1rem';
                this.parentNode.appendChild(container);
            }
            
            updateFilePreview(files, previewContainer || document.getElementById('file-preview'));
        });
    });
}

function updateFilePreview(files, container) {
    container.innerHTML = '';
    
    if (files.length > 0) {
        const fileList = document.createElement('div');
        fileList.className = 'file-list';
        
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            const fileItem = document.createElement('div');
            fileItem.className = 'file-item';
            fileItem.style.display = 'flex';
            fileItem.style.alignItems = 'center';
            fileItem.style.marginBottom = '0.5rem';
            fileItem.style.padding = '0.5rem';
            fileItem.style.background = '#f7fafc';
            fileItem.style.borderRadius = '4px';
            
            const icon = document.createElement('span');
            icon.style.marginRight = '0.5rem';
            icon.innerHTML = getFileIcon(file.type);
            
            const info = document.createElement('div');
            info.style.flex = '1';
            
            const name = document.createElement('div');
            name.textContent = file.name;
            name.style.fontWeight = '500';
            
            const size = document.createElement('div');
            size.textContent = formatFileSize(file.size);
            size.style.fontSize = '0.875rem';
            size.style.color = '#718096';
            
            info.appendChild(name);
            info.appendChild(size);
            
            fileItem.appendChild(icon);
            fileItem.appendChild(info);
            fileList.appendChild(fileItem);
        }
        
        container.appendChild(fileList);
    }
}

function getFileIcon(fileType) {
    if (fileType.startsWith('image/')) {
        return '📷';
    } else if (fileType === 'application/pdf') {
        return '📄';
    } else if (fileType.includes('word') || fileType.includes('document')) {
        return '📝';
    } else {
        return '📎';
    }
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Status filter functionality
function initStatusFilters() {
    const statusFilters = document.querySelectorAll('.status-filter');
    
    statusFilters.forEach(filter => {
        filter.addEventListener('change', function() {
            const status = this.value;
            const table = this.closest('table');
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const statusCell = row.querySelector('.status-badge');
                if (status === '' || (statusCell && statusCell.textContent.toLowerCase().includes(status))) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
}

// Auto-dismiss alerts
function initAutoDismissAlerts() {
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(alert => {
        if (alert.classList.contains('auto-dismiss')) {
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        }
    });
}

// Report submission confirmation
function confirmReportSubmission(form) {
    if (confirm('Are you sure you want to submit this report?')) {
        form.submit();
        return true;
    }
    return false;
}

// Toggle password visibility
function togglePasswordVisibility(inputId) {
    const input = document.getElementById(inputId);
    const toggleBtn = input.nextElementSibling;
    
    if (input.type === 'password') {
        input.type = 'text';
        toggleBtn.textContent = '👁️‍🗨️';
    } else {
        input.type = 'password';
        toggleBtn.textContent = '👁️';
    }
}

// Initialize when DOM is loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}