/**
 * Educare Role Manager Admin JavaScript
 * 
 * @package EducareRoleManager
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // Initialize when document is ready
    $(document).ready(function() {
        EducareRoleManager.init();
    });

    /**
     * Main Educare Role Manager object
     */
    window.EducareRoleManager = {

        /**
         * Initialize the admin interface
         */
        init: function() {
            this.bindEvents();
            this.initTooltips();
            this.initSelectAll();
            this.initSearch();
            this.loadingStates();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Role creation form
            $('#create-role-form').on('submit', this.handleRoleCreation);
            
            // Role update form
            $('#update-role-form').on('submit', this.handleRoleUpdate);
            
            // Role deletion
            $('.delete-role').on('click', this.handleRoleDeletion);
            
            // Capability checkboxes
            $('.capability-checkboxes input[type="checkbox"]').on('change', this.handleCapabilityChange);
            
            // User search
            $('#user-search').on('input', this.debounce(this.handleUserSearch, 300));
            
            // Bulk actions
            $('#bulk-action-form').on('submit', this.handleBulkAction);
            
            // Select all checkboxes
            $('#cb-select-all-1').on('change', this.handleSelectAll);
            $('.check-column input[type="checkbox"]').on('change', this.updateSelectAllState);
            
            // AJAX capability updates
            $('.update-capabilities-ajax').on('click', this.handleAjaxCapabilityUpdate);
            
            // Role cloning
            $('.clone-role').on('click', this.handleRoleCloning);
            
            // Import/Export
            $('#export-roles').on('click', this.handleExportRoles);
            $('#import-roles').on('change', this.handleImportRoles);
        },

        /**
         * Handle role creation
         */
        handleRoleCreation: function(e) {
            e.preventDefault();
            
            const form = $(this);
            const submitButton = form.find('input[type="submit"]');
            const originalText = submitButton.val();
            
            // Validate form
            if (!EducareRoleManager.validateRoleForm(form)) {
                return false;
            }
            
            // Show loading state
            submitButton.val(educareRoleManager.strings.saving).prop('disabled', true);
            form.addClass('educare-loading');
            
            // Submit via AJAX
            $.ajax({
                url: educareRoleManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'educare_create_role',
                    nonce: educareRoleManager.nonce,
                    role_key: form.find('input[name="role_key"]').val(),
                    display_name: form.find('input[name="display_name"]').val(),
                    capabilities: form.find('input[name="capabilities[]"]:checked').map(function() {
                        return this.value;
                    }).get()
                },
                success: function(response) {
                    if (response.success) {
                        EducareRoleManager.showNotice(response.data.message, 'success');
                        form[0].reset();
                        // Reload page or update UI
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        EducareRoleManager.showNotice(response.data || educareRoleManager.strings.error, 'error');
                    }
                },
                error: function() {
                    EducareRoleManager.showNotice(educareRoleManager.strings.error, 'error');
                },
                complete: function() {
                    submitButton.val(originalText).prop('disabled', false);
                    form.removeClass('educare-loading');
                }
            });
            
            return false;
        },

        /**
         * Handle role updates
         */
        handleRoleUpdate: function(e) {
            e.preventDefault();
            
            const form = $(this);
            const roleKey = form.find('input[name="role_key"]').val();
            
            EducareRoleManager.updateRoleCapabilities(roleKey, form);
        },

        /**
         * Handle role deletion
         */
        handleRoleDeletion: function(e) {
            if (!confirm(educareRoleManager.strings.confirm_delete)) {
                e.preventDefault();
                return false;
            }
        },

        /**
         * Handle capability changes
         */
        handleCapabilityChange: function() {
            const checkbox = $(this);
            const group = checkbox.closest('.capability-group');
            
            // Update group header if all capabilities in group are selected
            EducareRoleManager.updateGroupSelectState(group);
            
            // Auto-save if enabled
            if (checkbox.data('auto-save')) {
                EducareRoleManager.autoSaveCapabilities(checkbox);
            }
        },

        /**
         * Update role capabilities via AJAX
         */
        updateRoleCapabilities: function(roleKey, form) {
            const capabilities = form.find('input[name="capabilities[]"]:checked').map(function() {
                return this.value;
            }).get();
            
            $.ajax({
                url: educareRoleManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'educare_update_role_capabilities',
                    nonce: educareRoleManager.nonce,
                    role_key: roleKey,
                    capabilities: capabilities
                },
                success: function(response) {
                    if (response.success) {
                        EducareRoleManager.showNotice(response.data, 'success');
                        EducareRoleManager.highlightUpdatedRole(roleKey);
                    } else {
                        EducareRoleManager.showNotice(response.data || educareRoleManager.strings.error, 'error');
                    }
                },
                error: function() {
                    EducareRoleManager.showNotice(educareRoleManager.strings.error, 'error');
                }
            });
        },

        /**
         * Handle user search
         */
        handleUserSearch: function() {
            const searchTerm = $(this).val();
            const minLength = 3;
            
            if (searchTerm.length >= minLength) {
                EducareRoleManager.searchUsers(searchTerm);
            } else if (searchTerm.length === 0) {
                EducareRoleManager.resetUserTable();
            }
        },

        /**
         * Search users via AJAX
         */
        searchUsers: function(searchTerm) {
            $.ajax({
                url: educareRoleManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'educare_search_users',
                    nonce: educareRoleManager.nonce,
                    search: searchTerm
                },
                success: function(response) {
                    if (response.success) {
                        EducareRoleManager.updateUserTable(response.data);
                    }
                }
            });
        },

        /**
         * Update user table with search results
         */
        updateUserTable: function(users) {
            const tbody = $('.users tbody');
            tbody.empty();
            
            if (users.length === 0) {
                tbody.append('<tr><td colspan="5">No users found</td></tr>');
                return;
            }
            
            users.forEach(function(user) {
                const educareRole = user.educare_role || 'No Educare Role';
                const row = `
                    <tr>
                        <th class="check-column">
                            <input type="checkbox" name="user_ids[]" value="${user.id}">
                        </th>
                        <td>
                            <strong>${user.display_name}</strong><br>
                            <small>${user.email}</small>
                        </td>
                        <td>${user.roles.join(', ')}</td>
                        <td>${educareRole}</td>
                        <td>
                            <a href="user-edit.php?user_id=${user.id}" class="button button-small">Edit User</a>
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });
        },

        /**
         * Reset user table to original state
         */
        resetUserTable: function() {
            location.reload(); // Simple approach - reload the page
        },

        /**
         * Handle bulk actions
         */
        handleBulkAction: function(e) {
            const form = $(this);
            const selectedUsers = form.find('input[name="user_ids[]"]:checked');
            const action = form.find('select[name="role_key"]').val();
            
            if (selectedUsers.length === 0) {
                e.preventDefault();
                alert('Please select at least one user.');
                return false;
            }
            
            if (!action) {
                e.preventDefault();
                alert('Please select a role to assign.');
                return false;
            }
            
            return confirm(`Assign selected role to ${selectedUsers.length} users?`);
        },

        /**
         * Handle select all functionality
         */
        handleSelectAll: function() {
            const isChecked = $(this).prop('checked');
            $('.check-column input[type="checkbox"]').prop('checked', isChecked);
        },

        /**
         * Update select all state based on individual checkboxes
         */
        updateSelectAllState: function() {
            const allCheckboxes = $('.check-column input[type="checkbox"]').not('#cb-select-all-1');
            const checkedCheckboxes = allCheckboxes.filter(':checked');
            const selectAllCheckbox = $('#cb-select-all-1');
            
            if (checkedCheckboxes.length === 0) {
                selectAllCheckbox.prop('checked', false).prop('indeterminate', false);
            } else if (checkedCheckboxes.length === allCheckboxes.length) {
                selectAllCheckbox.prop('checked', true).prop('indeterminate', false);
            } else {
                selectAllCheckbox.prop('checked', false).prop('indeterminate', true);
            }
        },

        /**
         * Handle AJAX capability updates
         */
        handleAjaxCapabilityUpdate: function(e) {
            e.preventDefault();
            
            const button = $(this);
            const roleKey = button.data('role');
            const form = button.closest('form');
            
            button.text(educareRoleManager.strings.saving).prop('disabled', true);
            
            EducareRoleManager.updateRoleCapabilities(roleKey, form);
            
            setTimeout(function() {
                button.text(educareRoleManager.strings.saved).removeClass('button-primary').addClass('button-secondary');
                setTimeout(function() {
                    button.text('Update Capabilities').addClass('button-primary').removeClass('button-secondary').prop('disabled', false);
                }, 2000);
            }, 1000);
        },

        /**
         * Handle role cloning
         */
        handleRoleCloning: function(e) {
            e.preventDefault();
            
            const sourceRole = $(this).data('role');
            const newRoleName = prompt('Enter name for the cloned role:');
            
            if (!newRoleName) {
                return;
            }
            
            const newRoleKey = newRoleName.toLowerCase().replace(/[^a-z0-9]/g, '_');
            
            // Clone role via AJAX or form submission
            EducareRoleManager.cloneRole(sourceRole, newRoleKey, newRoleName);
        },

        /**
         * Clone role via AJAX
         */
        cloneRole: function(sourceRole, newRoleKey, newRoleName) {
            $.ajax({
                url: educareRoleManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'educare_clone_role',
                    nonce: educareRoleManager.nonce,
                    source_role: sourceRole,
                    new_role_key: newRoleKey,
                    new_role_name: newRoleName
                },
                success: function(response) {
                    if (response.success) {
                        EducareRoleManager.showNotice(`Role "${newRoleName}" created successfully!`, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        EducareRoleManager.showNotice(response.data || educareRoleManager.strings.error, 'error');
                    }
                },
                error: function() {
                    EducareRoleManager.showNotice(educareRoleManager.strings.error, 'error');
                }
            });
        },

        /**
         * Handle export roles
         */
        handleExportRoles: function(e) {
            e.preventDefault();
            
            // Create download link
            const link = document.createElement('a');
            link.href = educareRoleManager.ajaxUrl + '?action=educare_export_roles&nonce=' + educareRoleManager.nonce;
            link.download = 'educare-roles-' + new Date().toISOString().split('T')[0] + '.json';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        },

        /**
         * Handle import roles
         */
        handleImportRoles: function(e) {
            const file = e.target.files[0];
            if (!file) return;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const data = JSON.parse(e.target.result);
                    EducareRoleManager.importRoles(data);
                } catch (error) {
                    EducareRoleManager.showNotice('Invalid JSON file.', 'error');
                }
            };
            reader.readAsText(file);
        },

        /**
         * Import roles via AJAX
         */
        importRoles: function(data) {
            $.ajax({
                url: educareRoleManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'educare_import_roles',
                    nonce: educareRoleManager.nonce,
                    import_data: JSON.stringify(data)
                },
                success: function(response) {
                    if (response.success) {
                        EducareRoleManager.showNotice('Roles imported successfully!', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else {
                        EducareRoleManager.showNotice(response.data || educareRoleManager.strings.error, 'error');
                    }
                },
                error: function() {
                    EducareRoleManager.showNotice(educareRoleManager.strings.error, 'error');
                }
            });
        },

        /**
         * Validate role form
         */
        validateRoleForm: function(form) {
            const roleKey = form.find('input[name="role_key"]').val().trim();
            const displayName = form.find('input[name="display_name"]').val().trim();
            
            if (!roleKey) {
                EducareRoleManager.showNotice('Role key is required.', 'error');
                return false;
            }
            
            if (!displayName) {
                EducareRoleManager.showNotice('Display name is required.', 'error');
                return false;
            }
            
            if (!/^[a-z0-9_]+$/.test(roleKey)) {
                EducareRoleManager.showNotice('Role key can only contain lowercase letters, numbers, and underscores.', 'error');
                return false;
            }
            
            return true;
        },

        /**
         * Show admin notice
         */
        showNotice: function(message, type) {
            type = type || 'info';
            
            const notice = $(`
                <div class="notice notice-${type} is-dismissible educare-notice">
                    <p>${message}</p>
                    <button type="button" class="notice-dismiss">
                        <span class="screen-reader-text">Dismiss this notice.</span>
                    </button>
                </div>
            `);
            
            // Remove existing notices
            $('.educare-notice').remove();
            
            // Add new notice
            $('.wrap h1').after(notice);
            
            // Auto-dismiss after 5 seconds
            setTimeout(function() {
                notice.fadeOut(function() {
                    notice.remove();
                });
            }, 5000);
            
            // Handle dismiss button
            notice.find('.notice-dismiss').on('click', function() {
                notice.fadeOut(function() {
                    notice.remove();
                });
            });
        },

        /**
         * Highlight updated role
         */
        highlightUpdatedRole: function(roleKey) {
            const row = $(`.roles-list tr[data-role="${roleKey}"]`);
            if (row.length) {
                row.addClass('role-updated');
                setTimeout(function() {
                    row.removeClass('role-updated');
                }, 2000);
            }
        },

        /**
         * Update group select state
         */
        updateGroupSelectState: function(group) {
            const checkboxes = group.find('input[type="checkbox"]');
            const checkedBoxes = checkboxes.filter(':checked');
            const groupHeader = group.find('h5');
            
            if (checkedBoxes.length === 0) {
                groupHeader.removeClass('partial-select full-select');
            } else if (checkedBoxes.length === checkboxes.length) {
                groupHeader.removeClass('partial-select').addClass('full-select');
            } else {
                groupHeader.removeClass('full-select').addClass('partial-select');
            }
        },

        /**
         * Auto-save capabilities
         */
        autoSaveCapabilities: function(checkbox) {
            const roleKey = checkbox.data('role');
            if (!roleKey) return;
            
            const form = checkbox.closest('form');
            
            // Debounce auto-save
            clearTimeout(this.autoSaveTimeout);
            this.autoSaveTimeout = setTimeout(function() {
                EducareRoleManager.updateRoleCapabilities(roleKey, form);
            }, 1000);
        },

        /**
         * Initialize tooltips
         */
        initTooltips: function() {
            // Add tooltips to capability items
            $('.capability-item strong').each(function() {
                const $this = $(this);
                const description = $this.next('p').text();
                if (description) {
                    $this.addClass('educare-tooltip').attr('data-tooltip', description);
                }
            });
        },

        /**
         * Initialize select all for capability groups
         */
        initSelectAll: function() {
            $('.capability-group h5').each(function() {
                const $this = $(this);
                const group = $this.closest('.capability-group');
                const checkboxes = group.find('input[type="checkbox"]');
                
                // Add click handler to group header
                $this.css('cursor', 'pointer').on('click', function(e) {
                    e.preventDefault();
                    const allChecked = checkboxes.filter(':checked').length === checkboxes.length;
                    checkboxes.prop('checked', !allChecked).trigger('change');
                });
            });
        },

        /**
         * Initialize search functionality
         */
        initSearch: function() {
            // Add search box if it doesn't exist
            if ($('#user-search').length === 0 && $('.users').length > 0) {
                const searchBox = `
                    <div class="search-box">
                        <input type="search" id="user-search" placeholder="Search users..." class="regular-text">
                    </div>
                `;
                $('.users').before(searchBox);
                $('#user-search').on('input', this.debounce(this.handleUserSearch, 300));
            }
        },

        /**
         * Initialize loading states
         */
        loadingStates: function() {
            // Add loading overlay for AJAX operations
            $(document).on('ajaxStart', function() {
                $('body').addClass('educare-ajax-loading');
            }).on('ajaxStop', function() {
                $('body').removeClass('educare-ajax-loading');
            });
        },

        /**
         * Debounce utility function
         */
        debounce: function(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func.apply(this, args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        /**
         * Initialize toggle switches for capabilities
         */
        initToggleSwitches: function() {
            // Handle capability toggle switches
            $('.capability-checkbox').on('change', function() {
                const checkbox = $(this);
                const capability = checkbox.data('capability');
                const roleKey = checkbox.data('role');
                const statusIndicator = checkbox.closest('.capability-toggle-item').find('.status-indicator');
                
                // Update status indicator immediately
                if (checkbox.prop('checked')) {
                    statusIndicator.removeClass('inactive').addClass('active').text(educareRoleManager.strings.enabled || 'Enabled');
                } else {
                    statusIndicator.removeClass('active').addClass('inactive').text(educareRoleManager.strings.disabled || 'Disabled');
                }
                
                // Auto-save capability toggle if role is being edited
                if (roleKey && capability) {
                    EducareRoleManager.toggleCapabilityAjax(roleKey, capability);
                }
            });
            
            // Group toggle functionality
            $('.group-toggle').on('click', function() {
                const group = $(this).closest('.capability-group');
                const toggles = group.find('.capability-toggles');
                
                group.toggleClass('collapsed');
                
                if (group.hasClass('collapsed')) {
                    toggles.slideUp(300);
                } else {
                    toggles.slideDown(300);
                }
            });
        },

        /**
         * Initialize capability control buttons
         */
        initCapabilityControls: function() {
            // Select all capabilities
            $('.select-all-capabilities').on('click', function() {
                $('.capability-checkbox').prop('checked', true).trigger('change');
                EducareRoleManager.showNotice(educareRoleManager.strings.all_selected || 'All capabilities selected', 'info');
            });
            
            // Deselect all capabilities
            $('.deselect-all-capabilities').on('click', function() {
                $('.capability-checkbox').prop('checked', false).trigger('change');
                EducareRoleManager.showNotice(educareRoleManager.strings.all_deselected || 'All capabilities deselected', 'info');
            });
            
            // Toggle create capabilities
            $('.toggle-create-caps').on('click', function() {
                EducareRoleManager.toggleCapabilityGroup('create');
            });
            
            // Toggle edit capabilities
            $('.toggle-edit-caps').on('click', function() {
                EducareRoleManager.toggleCapabilityGroup('edit');
            });
            
            // Toggle delete capabilities
            $('.toggle-delete-caps').on('click', function() {
                EducareRoleManager.toggleCapabilityGroup('delete');
            });
        },

        /**
         * Toggle capability via AJAX
         */
        toggleCapabilityAjax: function(roleKey, capability) {
            $.ajax({
                url: educareRoleManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'educare_toggle_capability',
                    nonce: educareRoleManager.nonce,
                    role_key: roleKey,
                    capability: capability
                },
                success: function(response) {
                    if (response.success) {
                        // Update UI based on toggle result
                        const result = response.data;
                        const message = result.action === 'added' 
                            ? educareRoleManager.strings.capability_added || 'Capability added'
                            : educareRoleManager.strings.capability_removed || 'Capability removed';
                        
                        // Show subtle notification
                        EducareRoleManager.showNotice(message, 'success', 2000);
                    } else {
                        EducareRoleManager.showNotice(response.data || educareRoleManager.strings.error, 'error');
                        // Revert checkbox state on error
                        const checkbox = $(`.capability-checkbox[data-capability="${capability}"][data-role="${roleKey}"]`);
                        checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
                    }
                },
                error: function() {
                    EducareRoleManager.showNotice(educareRoleManager.strings.error, 'error');
                    // Revert checkbox state on error
                    const checkbox = $(`.capability-checkbox[data-capability="${capability}"][data-role="${roleKey}"]`);
                    checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
                }
            });
        },

        /**
         * Toggle capability group (create, edit, delete)
         */
        toggleCapabilityGroup: function(type) {
            const checkboxes = $(`.capability-checkbox[data-capability*="${type}"]`);
            const checkedCount = checkboxes.filter(':checked').length;
            const totalCount = checkboxes.length;
            
            // If more than half are checked, uncheck all; otherwise check all
            const shouldCheck = checkedCount < totalCount / 2;
            
            checkboxes.prop('checked', shouldCheck).trigger('change');
            
            const message = shouldCheck 
                ? (educareRoleManager.strings.group_enabled || `${type} capabilities enabled`).replace('%s', type)
                : (educareRoleManager.strings.group_disabled || `${type} capabilities disabled`).replace('%s', type);
            
            EducareRoleManager.showNotice(message, 'info');
        },

        /**
         * Bulk toggle capabilities via AJAX
         */
        bulkToggleCapabilities: function(roleKey, capabilitiesToAdd, capabilitiesToRemove) {
            $.ajax({
                url: educareRoleManager.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'educare_bulk_toggle_capabilities',
                    nonce: educareRoleManager.nonce,
                    role_key: roleKey,
                    capabilities_to_add: capabilitiesToAdd,
                    capabilities_to_remove: capabilitiesToRemove
                },
                success: function(response) {
                    if (response.success) {
                        const result = response.data;
                        let message = '';
                        
                        if (result.added && result.added.length > 0) {
                            message += (educareRoleManager.strings.capabilities_added || '%d capabilities added').replace('%d', result.added.length);
                        }
                        
                        if (result.removed && result.removed.length > 0) {
                            if (message) message += ', ';
                            message += (educareRoleManager.strings.capabilities_removed || '%d capabilities removed').replace('%d', result.removed.length);
                        }
                        
                        EducareRoleManager.showNotice(message, 'success');
                    } else {
                        EducareRoleManager.showNotice(response.data || educareRoleManager.strings.error, 'error');
                    }
                },
                error: function() {
                    EducareRoleManager.showNotice(educareRoleManager.strings.error, 'error');
                }
            });
        },

        /**
         * Enhanced notice display with auto-dismiss
         */
        showNotice: function(message, type, duration) {
            type = type || 'info';
            duration = duration || 4000;
            
            // Remove existing notices
            $('.educare-notice').remove();
            
            // Create notice
            const notice = $(`
                <div class="educare-notice notice notice-${type} is-dismissible">
                    <p>${message}</p>
                    <button type="button" class="notice-dismiss">
                        <span class="screen-reader-text">Dismiss this notice.</span>
                    </button>
                </div>
            `);
            
            // Add to page
            $('.wrap h1').after(notice);
            
            // Auto-dismiss
            setTimeout(function() {
                notice.fadeOut(function() {
                    notice.remove();
                });
            }, duration);
            
            // Manual dismiss
            notice.find('.notice-dismiss').on('click', function() {
                notice.fadeOut(function() {
                    notice.remove();
                });
            });
        }
    };

    // Initialize enhanced features when document is ready
    $(document).ready(function() {
        // Initialize toggle switches if they exist
        if ($('.capability-checkbox').length > 0) {
            EducareRoleManager.initToggleSwitches();
        }
        
        // Initialize capability controls if they exist
        if ($('.capability-controls').length > 0) {
            EducareRoleManager.initCapabilityControls();
        }
        
        // Add keyboard shortcuts
        $(document).on('keydown', function(e) {
            // Ctrl/Cmd + A to select all capabilities
            if ((e.ctrlKey || e.metaKey) && e.key === 'a' && $('.capability-checkbox').length > 0) {
                e.preventDefault();
                $('.select-all-capabilities').trigger('click');
            }
            
            // Escape to collapse all groups
            if (e.key === 'Escape') {
                $('.capability-group').addClass('collapsed');
                $('.capability-toggles').slideUp(300);
            }
        });
        
        // Auto-save form data
        let formSaveTimeout;
        $('form input, form select').on('change', function() {
            clearTimeout(formSaveTimeout);
            formSaveTimeout = setTimeout(function() {
                // Auto-save logic could go here if needed
            }, 2000);
        });
    });

})(jQuery); 