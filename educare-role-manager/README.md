# Educare Role Manager

Advanced role and capability management system for the Educare plugin. Provides comprehensive control over user permissions and access management specifically designed for educational institutions.

## Description

Educare Role Manager extends the Educare plugin with powerful role and capability management features. It allows administrators to create custom roles, assign specific capabilities, and manage user permissions with fine-grained control.

## Features

### 🎯 Core Features
- **Custom Role Creation**: Create unlimited custom roles tailored to your educational institution
- **Granular Capability Management**: Assign specific capabilities to roles with precise control
- **User Role Assignment**: Easily assign Educare roles to users with bulk operations support
- **Role Hierarchy**: Understand and manage role relationships and permission levels
- **Import/Export**: Backup and restore role configurations across installations

### 🛠️ Management Interface
- **Intuitive Dashboard**: Clean, user-friendly interface for role management
- **Real-time Updates**: AJAX-powered interface for seamless user experience
- **Bulk Operations**: Efficiently manage multiple users and roles simultaneously
- **Search & Filter**: Quickly find users and roles with advanced search functionality
- **Visual Indicators**: Clear status indicators and progress feedback

### 🔒 Security Features
- **Permission Validation**: Prevents privilege escalation and unauthorized access
- **Activity Logging**: Comprehensive logging of all role and capability changes
- **Rate Limiting**: Protection against abuse and automated attacks
- **Secure AJAX**: Nonce-protected AJAX operations with capability checks
- **Data Sanitization**: All inputs properly sanitized and validated

### 📊 Analytics & Reporting
- **Usage Statistics**: Monitor role usage and user distribution
- **Capability Matrix**: Visual overview of role-capability relationships
- **Activity Logs**: Track all role management operations
- **Performance Metrics**: Monitor system performance and efficiency

## Installation

1. **Download**: Download the plugin from the releases page
2. **Upload**: Upload the `educare-role-manager` folder to `/wp-content/plugins/`
3. **Activate**: Activate the plugin through the 'Plugins' menu in WordPress
4. **Configure**: Access the role manager through the WordPress admin menu

### Requirements
- WordPress 5.0 or higher
- PHP 7.4 or higher
- Educare plugin (must be installed and activated)
- MySQL 5.6 or higher

## Usage

### Getting Started

1. **Access the Plugin**: Navigate to `Role Manager` in your WordPress admin menu
2. **Review Default Roles**: Examine the pre-configured Educare roles
3. **Create Custom Roles**: Add new roles specific to your institution's needs
4. **Assign Capabilities**: Configure what each role can and cannot do
5. **Assign User Roles**: Apply roles to your users

### Default Roles

The plugin comes with pre-configured roles suitable for most educational institutions:

#### Educare Administrator
- **Purpose**: Full system administration
- **Capabilities**: Complete access to all Educare features
- **Use Case**: IT administrators, system managers

#### Educare Teacher
- **Purpose**: Classroom and student management
- **Capabilities**: Grade management, attendance, student communication
- **Use Case**: Teaching staff, instructors

#### Educare Student
- **Purpose**: Access to own academic information
- **Capabilities**: View grades, attendance, assignments
- **Use Case**: Enrolled students

#### Educare Parent
- **Purpose**: Monitor child's academic progress
- **Capabilities**: View child's grades, attendance, communication with teachers
- **Use Case**: Parents and guardians

#### Educare Staff
- **Purpose**: Administrative support functions
- **Capabilities**: Limited administrative access, reporting
- **Use Case**: Administrative staff, counselors

### Creating Custom Roles

1. Navigate to `Role Manager > Roles`
2. Click "Add New Role"
3. Enter role details:
   - **Role Key**: Unique identifier (alphanumeric and underscores only)
   - **Display Name**: Human-readable name
   - **Capabilities**: Select appropriate permissions
4. Save the role

### Managing Capabilities

Capabilities are organized into logical groups:

- **Core Management**: Basic system access and dashboard
- **User Management**: Control over different user types
- **Academic Management**: Classes, subjects, grades, attendance
- **Content Management**: Create, edit, delete educational content
- **Reports & Analytics**: Access to reporting features
- **Communication**: Messaging and notification capabilities

### User Role Assignment

#### Individual Assignment
1. Go to `Role Manager > User Roles`
2. Find the user you want to modify
3. Click "Edit User"
4. Select the appropriate Educare role
5. Save changes

#### Bulk Assignment
1. Go to `Role Manager > User Roles`
2. Select multiple users using checkboxes
3. Choose the role from the bulk actions dropdown
4. Click "Assign Role"

## API Reference

### Functions

#### Role Management
```php
// Get all Educare roles
$roles = get_educare_roles();

// Check if user has specific capability
if (educare_user_can($user_id, 'manage_students')) {
    // User can manage students
}

// Assign role to user
set_user_educare_role($user_id, 'educare_teacher');

// Get user's Educare role
$role = get_user_educare_role($user_id);
```

#### Capability Checking
```php
// Check if current user can perform action
if (educare_current_user_can('view_reports')) {
    // Show reports interface
}

// Check if user can perform specific action
if (educare_user_can_perform_action($user_id, 'grade_assignments')) {
    // Allow grading interface
}
```

#### Role Hierarchy
```php
// Check if user can manage another user's role
if (educare_user_can_manage_user_role($manager_id, $target_user_id)) {
    // Allow role modification
}
```

### Hooks

#### Actions
```php
// Fired when a role is created
do_action('educare_role_created', $role_key, $display_name, $capabilities);

// Fired when a role is updated
do_action('educare_role_updated', $role_key, $display_name, $capabilities);

// Fired when a role is assigned to a user
do_action('educare_role_assigned', $user_id, $role_key);
```

#### Filters
```php
// Modify available capabilities
apply_filters('educare_available_capabilities', $capabilities);

// Modify capability groups
apply_filters('educare_capability_groups', $groups);

// Enable/disable logging
apply_filters('educare_role_manager_enable_logging', true);
```

## Configuration

### Settings

Access settings through `Role Manager > Settings`:

- **Remove Roles on Uninstall**: Choose whether to delete custom roles when uninstalling
- **Debug Mode**: Enable detailed logging for troubleshooting
- **Rate Limiting**: Configure security thresholds
- **Auto-save**: Enable automatic saving of capability changes

### Advanced Configuration

#### Custom Capabilities
```php
// Add custom capability
$capability_handler = new Educare_Capability_Handler();
$capability_handler->create_custom_capability(
    'custom_capability_key',
    'Custom Capability Name',
    'custom_group'
);
```

#### Role Validation
```php
// Custom role validation
add_filter('educare_validate_role_creation', function($errors, $role_key, $display_name) {
    // Add custom validation logic
    return $errors;
}, 10, 3);
```

## Troubleshooting

### Common Issues

#### Plugin Activation Error
**Problem**: Error during activation
**Solution**: 
1. Ensure Educare plugin is installed and activated
2. Check PHP version (7.4+ required)
3. Verify WordPress version (5.0+ required)

#### Capabilities Not Working
**Problem**: Users don't have expected permissions
**Solution**:
1. Clear any caching plugins
2. Check if user has been assigned the correct Educare role
3. Verify role has the required capabilities
4. Check for conflicting plugins

#### Performance Issues
**Problem**: Slow loading of role management pages
**Solution**:
1. Enable object caching
2. Optimize database queries
3. Consider reducing the number of users displayed per page

### Debug Mode

Enable debug mode in settings to get detailed logs:

1. Go to `Role Manager > Settings`
2. Enable "Debug Mode"
3. Check error logs for detailed information
4. Review activity logs in the plugin dashboard

### Support

For support and bug reports:

1. Check the documentation thoroughly
2. Search existing issues in the repository
3. Create a detailed bug report with:
   - WordPress version
   - PHP version
   - Plugin version
   - Error messages
   - Steps to reproduce

## Security

### Best Practices

1. **Regular Updates**: Keep the plugin updated to the latest version
2. **Minimum Privileges**: Assign users the minimum required capabilities
3. **Regular Audits**: Periodically review user roles and capabilities
4. **Backup Configurations**: Export role configurations regularly
5. **Monitor Logs**: Review activity logs for suspicious activities

### Security Features

- **Input Validation**: All inputs are sanitized and validated
- **Capability Checks**: Every operation verifies user permissions
- **Nonce Protection**: AJAX operations use WordPress nonces
- **Rate Limiting**: Protection against brute force attacks
- **Activity Logging**: Comprehensive audit trail

## Contributing

We welcome contributions! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests for new functionality
5. Submit a pull request

### Development Setup

1. Clone the repository
2. Install dependencies: `composer install`
3. Set up a local WordPress environment
4. Install Educare plugin
5. Activate Educare Role Manager

### Coding Standards

- Follow WordPress coding standards
- Use PHP 7.4+ features appropriately
- Document all functions and classes
- Write unit tests for new features
- Ensure security best practices

## Changelog

### Version 1.0.0
- Initial release
- Core role and capability management
- User role assignment interface
- Security features and logging
- Import/export functionality
- Comprehensive documentation

## License

This plugin is licensed under the GPL v2 or later.

```
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

## Credits

Developed by [FixBD](https://fixbd.com) for the Educare ecosystem.

Special thanks to the WordPress and Educare communities for their support and contributions.

---

**Note**: This plugin requires the Educare plugin to function. Ensure Educare is installed and activated before using this role manager. 