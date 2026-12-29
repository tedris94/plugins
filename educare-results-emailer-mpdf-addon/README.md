# Educare Results Emailer - mPDF Addon

Enhanced PDF generation with mPDF for better Arabic and RTL support. This addon integrates seamlessly with the Educare Results Emailer plugin without affecting the current LTR implementation.

## Features

- **Enhanced Arabic Support**: Better rendering of Arabic text and characters
- **RTL Layout Support**: Proper Right-to-Left text direction handling
- **Intelligent Template Switching**: Automatically uses mPDF for Arabic/RTL templates
- **Fallback Protection**: Maintains dompdf for LTR templates
- **Configurable Settings**: Customize font families, sizes, and template selection
- **Testing Tools**: Built-in testing and verification tools
- **PDF Management**: View, filter, download, and delete generated PDF files directly from settings page
  - Filter PDFs by year or filename text
  - Download individual PDFs
  - Delete individual or bulk PDFs
  - Real-time filtering and status updates

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- Educare Results Emailer plugin (active)
- mPDF library (installed via Composer)

## Installation

### 1. Install mPDF Library

Install mPDF via Composer in your WordPress root directory:

```bash
composer require mpdf/mpdf
```

### 2. Install the Addon Plugin

1. Upload the `educare-results-emailer-mpdf-addon` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'Educare Results Emailer' → 'mPDF Settings' to configure

### 3. Verify Installation

After activation, check the mPDF status in the settings page. It should show "Available" if mPDF is properly installed.

## Configuration

### Basic Settings

- **Enable mPDF**: Turn mPDF functionality on/off
- **Auto-Switch to mPDF**: Automatically use mPDF for Arabic/RTL templates
- **RTL Templates**: Select which templates should use mPDF

### Advanced Settings

- **Font Family**: Choose from DejaVu fonts (best Arabic support)
- **Font Size**: Set default font size (8-24)

### Template Priority

The system uses intelligent template selection:

1. **mPDF** - For Arabic and RTL templates (best quality)
2. **dompdf** - For LTR templates (fallback)

## Usage

### Automatic Usage

When enabled, the addon automatically detects Arabic/RTL templates and switches to mPDF for better rendering.

### Manual Testing

Use the built-in testing tools to verify mPDF functionality:

1. **Test Configuration**: Verify mPDF setup and settings
2. **Generate Test PDF**: Create a sample PDF to test functionality

### Template Integration

The addon works with existing templates:

- **Arabic RTL Template** (`educare_arabic_rtl_template`): Automatically uses mPDF for RTL support
- **Custom Template** (`educare_custom_template`): Can be configured to use mPDF
- **Modern Template** (`educare_modern_template`): Can be configured to use mPDF
- **Default Results Card** (`educare_default_results_card`): Uses dompdf (unless configured otherwise)

## Benefits

### For Arabic/RTL Templates

- ✅ Proper RTL text direction
- ✅ Better Arabic character rendering
- ✅ Improved table layout in RTL
- ✅ Enhanced font support
- ✅ Better overall PDF quality

### For LTR Templates

- ✅ No changes to existing functionality
- ✅ Maintains current dompdf implementation
- ✅ Preserves all existing features
- ✅ Zero impact on performance

## Troubleshooting

### Common Issues

#### mPDF Not Available
```
Error: mPDF library is not available
```
**Solution**: Install mPDF via Composer: `composer require mpdf/mpdf`

#### Template Not Switching
```
Template still using dompdf instead of mPDF
```
**Solution**: Check template selection in mPDF settings and verify the template is in the RTL templates list

#### PDF Generation Fails
```
mPDF Error: [specific error message]
```
**Solution**: Check error logs and verify mPDF installation

### Debug Mode

Enable WordPress debug mode to see detailed error messages:

```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## File Structure

```
educare-results-emailer-mpdf-addon/
├── educare-results-emailer-mpdf-addon.php  # Main plugin file
├── admin/
│   └── admin-page.php                      # Settings page
├── README.md                               # This file
└── languages/                              # Translation files (if any)
```

## Technical Details

### Integration Points

- **Hooks**: Uses WordPress action/filter hooks for seamless integration
- **Templates**: Automatically detects and switches templates
- **Settings**: Integrates with WordPress settings API
- **AJAX**: Provides testing and verification endpoints

### PDF Generation Flow

1. **Template Detection**: Identifies current template type
2. **Method Selection**: Chooses mPDF or dompdf based on template
3. **PDF Creation**: Generates PDF using selected method
4. **Quality Assurance**: Ensures proper output and file creation

### Performance Considerations

- **Lazy Loading**: Only loads mPDF when needed
- **Fallback Protection**: Gracefully falls back to dompdf if mPDF fails
- **Memory Management**: Efficient memory usage for large PDFs
- **Caching**: Leverages existing WordPress caching mechanisms

## Support

### Documentation

- This README file
- WordPress admin interface help text
- Inline code comments

### Error Reporting

Report issues with:
- WordPress version
- PHP version
- Plugin versions
- Error messages
- Steps to reproduce

### Community

- WordPress.org plugin support
- GitHub issues (if applicable)
- Educare community forums

## Changelog

### Version 1.0.0
- Initial release
- mPDF integration for Arabic/RTL templates
- Automatic template switching
- Configurable settings
- Testing tools
- Comprehensive documentation

## License

This plugin is licensed under the GPL v2 or later.

## Credits

- **mPDF Library**: https://mpdf.github.io/
- **Educare Results Emailer**: Base plugin integration
- **WordPress**: Platform and framework

---

**Note**: This addon is designed to enhance existing functionality without breaking current implementations. All LTR templates will continue to work exactly as before.
