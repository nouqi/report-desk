// Admin Panel JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Initialize admin functionalities
    initAdminTableSearch();
    initAdminTableSort();
    initBulkActions();
    initDataExport();
    initUserManagement();
    initReportManagement();
});

// Table search functionality
function initAdminTableSearch() {
    const searchInputs = document.querySelectorAll('.search-input');
    
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const tableId = this.getAttribute('data-table') || this.closest('.admin-table-container').querySelector('table').id;
            const table = document.getElementById(tableId);
            
            if (!table) return;
            
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    });
}

// Table sorting functionality
function initAdminTableSort() {
    const sortableHeaders = document.querySelectorAll('th[data-sortable]');
    
    sortableHeaders.forEach(header => {
        header.style.cursor = 'pointer';
        header.addEventListener('click', function() {
            const table = this.closest('table');
            const columnIndex = Array.from(this.parentNode.children).indexOf(this);
            const isNumeric = this.getAttribute('data-sort-type') === 'numeric';
            const isAsc = this.classList.contains('sort-asc');
            
            // Reset other headers
            table.querySelectorAll('th').forEach(h => {
                h.classList.remove('sort-asc', 'sort-desc');
            });
            
            // Toggle sort direction
            this.classList.toggle('sort-asc', !isAsc);
            this.classList.toggle('sort-desc', isAsc);
            
            sortTable(table, columnIndex, !isAsc, isNumeric);
        });
    });
}

function sortTable(table, columnIndex, ascending = true, isNumeric = false) {
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        const aVal = a.children[columnIndex].textContent.trim();
        const bVal = b.children[columnIndex].textContent.trim();
        
        if (isNumeric) {
            const aNum = parseFloat(aVal.replace(/[^0-9.-]+/g, ''));
            const bNum = parseFloat(bVal.replace(/[^0-9.-]+/g, ''));
            return ascending ? aNum - bNum : bNum - aNum;
        } else {
            return ascending ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
        }
    });
    
    // Reappend rows in sorted order
    rows.forEach(row => tbody.appendChild(row));
}

// Bulk actions functionality
function initBulkActions() {
    const bulkActionForms = document.querySelectorAll('.bulk-action-form');
    
    bulkActionForms.forEach(form => {
        const selectAllCheckbox = form.querySelector('.select-all');
        const itemCheckboxes = form.querySelectorAll('.select-item');
        const actionSelect = form.querySelector('.bulk-action-select');
        const applyButton = form.querySelector('.apply-bulk-action');
        
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                itemCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                updateBulkActionButton();
            });
        }
        
        itemCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                updateSelectAllCheckbox();
                updateBulkActionButton();
            });
        });
        
        function updateSelectAllCheckbox() {
            if (selectAllCheckbox) {
                const allChecked = Array.from(itemCheckboxes).every(cb => cb.checked);
                const someChecked = Array.from(itemCheckboxes).some(cb => cb.checked);
                
                selectAllCheckbox.checked = allChecked;
                selectAllCheckbox.indeterminate = someChecked && !allChecked;
            }
        }
        
        function updateBulkActionButton() {
            const selectedCount = Array.from(itemCheckboxes).filter(cb => cb.checked).length;
            if (applyButton) {
                applyButton.disabled = selectedCount === 0;
                applyButton.textContent = `Apply to ${selectedCount} items`;
            }
        }
        
        if (applyButton) {
            applyButton.addEventListener('click', function(e) {
                const selectedItems = Array.from(itemCheckboxes)
                    .filter(cb => cb.checked)
                    .map(cb => cb.value);
                
                if (selectedItems.length === 0) {
                    e.preventDefault();
                    alert('Please select at least one item');
                    return;
                }
                
                const action = actionSelect.value;
                if (!action) {
                    e.preventDefault();
                    alert('Please select an action');
                    return;
                }
                
                if (confirm(`Are you sure you want to ${action} ${selectedItems.length} item(s)?`)) {
                    // Add selected items to form
                    const itemsInput = document.createElement('input');
                    itemsInput.type = 'hidden';
                    itemsInput.name = 'selected_items';
                    itemsInput.value = JSON.stringify(selectedItems);
                    form.appendChild(itemsInput);
                    
                    form.submit();
                }
            });
        }
    });
}

// Data export functionality
function initDataExport() {
    const exportButtons = document.querySelectorAll('.export-btn');
    
    exportButtons.forEach(button => {
        button.addEventListener('click', function() {
            const format = this.getAttribute('data-format') || 'csv';
            const tableId = this.getAttribute('data-table');
            const table = document.getElementById(tableId);
            
            if (table) {
                exportTable(table, format);
            }
        });
    });
}

function exportTable(table, format) {
    const rows = table.querySelectorAll('tr');
    let data = [];
    
    rows.forEach(row => {
        const rowData = [];
        const cells = row.querySelectorAll('th, td');
        
        cells.forEach(cell => {
            // Skip action buttons and checkboxes
            if (!cell.closest('.action-buttons') && 
                !cell.querySelector('input[type="checkbox"]') &&
                !cell.querySelector('select')) {
                rowData.push(cell.textContent.trim());
            }
        });
        
        if (rowData.length > 0) {
            data.push(rowData);
        }
    });
    
    if (format === 'csv') {
        const csvContent = data.map(row => row.join(',')).join('\n');
        downloadFile(csvContent, 'data.csv', 'text/csv');
    } else if (format === 'json') {
        const headers = data[0];
        const jsonData = data.slice(1).map(row => {
            const obj = {};
            headers.forEach((header, index) => {
                obj[header] = row[index];
            });
            return obj;
        });
        downloadFile(JSON.stringify(jsonData, null, 2), 'data.json', 'application/json');
    }
}

function downloadFile(content, filename, contentType) {
    const blob = new Blob([content], { type: contentType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

// User management functionality
function initUserManagement() {
    const userTables = document.querySelectorAll('#usersTable');
    
    userTables.forEach(table => {
        const roleFilter = document.getElementById('roleFilter');
        if (roleFilter) {
            roleFilter.addEventListener('change', function() {
                filterUsersByRole(this.value);
            });
        }
    });
}

function filterUsersByRole(role) {
    const rows = document.querySelectorAll('#usersTable tbody tr');
    
    rows.forEach(row => {
        const roleCell = row.querySelector('.role-select') || row.querySelector('.role-badge');
        const userRole = roleCell ? 
            (roleCell.classList.contains('role-select') ? 
             roleCell.value : 
             roleCell.textContent.toLowerCase().replace(' (you)', '').trim()) : 
            '';
        
        if (role === '' || userRole === role) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Report management functionality
function initReportManagement() {
    // Status change confirmation
    const statusSelects = document.querySelectorAll('.status-select');
    
    statusSelects.forEach(select => {
        select.addEventListener('change', function() {
            const newStatus = this.value;
            const reportId = this.closest('form').querySelector('input[name="report_id"]').value;
            
            if (confirm(`Change status of report #${reportId} to ${newStatus}?`)) {
                this.closest('form').submit();
            } else {
                this.value = this.getAttribute('data-original-value');
            }
        });
        
        // Store original value
        select.setAttribute('data-original-value', select.value);
    });
    
    // Quick status update buttons
    const quickStatusButtons = document.querySelectorAll('.quick-status-btn');
    
    quickStatusButtons.forEach(button => {
        button.addEventListener('click', function() {
            const reportId = this.getAttribute('data-report-id');
            const status = this.getAttribute('data-status');
            
            if (confirm(`Mark report #${reportId} as ${status}?`)) {
                updateReportStatus(reportId, status);
            }
        });
    });
}

function updateReportStatus(reportId, status) {
    fetch(`../api/update-status.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `report_id=${reportId}&status=${status}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update UI
            const statusBadge = document.querySelector(`[data-report-id="${reportId}"] .status-badge`);
            if (statusBadge) {
                statusBadge.className = `status-badge status-${status}`;
                statusBadge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
            }
            
            // Show success message
            showNotification('Status updated successfully', 'success');
        } else {
            showNotification('Failed to update status', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred', 'error');
    });
}

// Notification system
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem 1.5rem;
        border-radius: 4px;
        color: white;
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    
    if (type === 'success') {
        notification.style.background = '#38a169';
    } else if (type === 'error') {
        notification.style.background = '#e53e3e';
    } else if (type === 'warning') {
        notification.style.background = '#d69e2e';
    } else {
        notification.style.background = '#3182ce';
    }
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

// Confirmation dialogs
function confirmAction(message) {
    return confirm(message);
}

// Initialize filters
function initFilters() {
    const filterButtons = document.querySelectorAll('.filter-btn');
    
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            const filterType = this.getAttribute('data-filter');
            const filterValue = this.getAttribute('data-value');
            
            // Remove active class from all buttons in group
            const buttonGroup = this.closest('.filter-group');
            buttonGroup.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Add active class to clicked button
            this.classList.add('active');
            
            // Apply filter
            applyFilter(filterType, filterValue);
        });
    });
}

function applyFilter(filterType, filterValue) {
    // Implement filter logic based on your application
    console.log(`Applying filter: ${filterType} = ${filterValue}`);
}

// Initialize when DOM is loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

// Add CSS for animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .notification {
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    th.sort-asc::after {
        content: ' ↑';
    }
    
    th.sort-desc::after {
        content: ' ↓';
    }
`;
document.head.appendChild(style);