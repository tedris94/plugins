<?php
defined('ABSPATH') || die();

// Add inline CSS for immediate effect
?>
<style>
/* Fix for text wrapping in status columns */
.wlsm-table th,
.wlsm-table td {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Specific fix for status columns */
.wlsm-table .status-column,
.wlsm-table th:contains("Status"),
.wlsm-table td:contains("In Progress"),
.wlsm-table td:contains("Completed"),
.wlsm-table td:contains("Pending") {
    white-space: nowrap !important;
    min-width: 100px;
    text-align: center;
}

/* Ensure status text doesn't wrap */
.wlsm-table td[data-status] {
    white-space: nowrap !important;
    min-width: 100px;
    text-align: center;
}

/* Fix for exam attempts table specifically */
.exam-attempts-table th,
.exam-attempts-table td {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.exam-attempts-table .status-column {
    white-space: nowrap !important;
    min-width: 120px;
    text-align: center;
}

/* General fix for any table with status information */
table th:last-child,
table td:last-child {
    white-space: nowrap;
    min-width: 100px;
}

/* Fix for tables with "In Progress" text specifically */
table td:contains("In Progress"),
table td:contains("Completed"),
table td:contains("Pending"),
table td:contains("Failed") {
    white-space: nowrap !important;
    min-width: 100px;
    text-align: center;
}

/* Status badges */
.status-badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: 500;
    white-space: nowrap;
}

.status-badge.in-progress {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.status-badge.completed {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-badge.pending {
    background-color: #cce5ff;
    color: #004085;
    border: 1px solid #b3d7ff;
}

.status-badge.failed {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Responsive table handling */
@media (max-width: 768px) {
    .wlsm-table th,
    .wlsm-table td {
        white-space: normal;
        font-size: 0.85rem;
    }
    
    .wlsm-table .status-column,
    .wlsm-table td[data-status] {
        white-space: nowrap !important;
        min-width: 80px;
        font-size: 0.8rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Find all tables that might contain exam attempts or status information
    const tables = document.querySelectorAll('table');
    
    tables.forEach(function(table) {
        // Check if table contains status-related text
        const tableText = table.textContent.toLowerCase();
        const hasStatusInfo = tableText.includes('in progress') || 
                             tableText.includes('completed') || 
                             tableText.includes('pending') || 
                             tableText.includes('failed') ||
                             tableText.includes('status');
        
        if (hasStatusInfo) {
            // Add exam-attempts-table class
            table.classList.add('exam-attempts-table');
            
            // Find status columns and add appropriate classes
            const rows = table.querySelectorAll('tr');
            rows.forEach(function(row, rowIndex) {
                const cells = row.querySelectorAll('td, th');
                cells.forEach(function(cell, cellIndex) {
                    const cellText = cell.textContent.toLowerCase().trim();
                    
                    // Check if this is a status column
                    if (cellText.includes('in progress') || 
                        cellText.includes('completed') || 
                        cellText.includes('pending') || 
                        cellText.includes('failed') ||
                        cellText.includes('status')) {
                        
                        cell.classList.add('status-column');
                        
                        // Add status badge classes
                        if (cellText.includes('in progress')) {
                            cell.innerHTML = '<span class="status-badge in-progress">In Progress</span>';
                        } else if (cellText.includes('completed')) {
                            cell.innerHTML = '<span class="status-badge completed">Completed</span>';
                        } else if (cellText.includes('pending')) {
                            cell.innerHTML = '<span class="status-badge pending">Pending</span>';
                        } else if (cellText.includes('failed')) {
                            cell.innerHTML = '<span class="status-badge failed">Failed</span>';
                        }
                    }
                });
            });
        }
    });
    
    // Also check for tables with specific data attributes
    const examTables = document.querySelectorAll('table[data-type="exam-attempts"], .recent-exam-attempts table');
    examTables.forEach(function(table) {
        table.classList.add('exam-attempts-table');
    });
});
</script>
<?php
