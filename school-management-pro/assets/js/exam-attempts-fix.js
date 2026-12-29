/**
 * Exam Attempts Table Fix
 * This script automatically applies fixes to tables containing exam attempts or status information
 */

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
