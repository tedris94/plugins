=== Educare Custom Template - BOS Report Card ===
Contributors: hyperiontechhub
Tags: education, school, report card, template, educare
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Professional BOS-style report card template for Educare School Management System with auto-fill, signature upload, and advanced calculations.

== Description ==

A custom template for the Educare School Management System that provides a professional BOS (Board of Secondary Education) style report card with advanced features including auto-fill previous term data, signature upload system, and automatic calculations.

= Key Features =

* **Professional BOS Report Card Design** - Clean, official-looking report card layout
* **Auto-fill Previous Terms** - JavaScript-based auto-population of 1st and 2nd term data
* **Signature Upload System** - Secure signature upload and storage
* **Auto-calculated Fields** - Automatic calculation of totals, averages, grades, and remarks
* **Cumulative Average Calculation** - Automatic calculation across all terms
* **Responsive Design** - Optimized for both screen and print (A4)
* **AJAX-powered Data Loading** - Fast, dynamic data loading without page refresh

= Recent Updates (v2.0.1) =

* ✅ Fixed fatal error on settings page
* ✅ Fixed auto-fill functionality - Previous term data now populates correctly
* ✅ Fixed cumulative average calculation - Uses correct total values
* ✅ Enhanced data structure handling - Works with actual Educare data format
* ✅ Improved performance and security

= Technical Features =

* Smart field detection for auto-calculated fields
* AJAX endpoints for dynamic data loading
* Nonce verification for security
* Cached calculations for better performance
* Support for class-prefixed subject names
* Proper term data integration

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/educare-custom-template` directory
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Configure settings in Educare → Settings → Templates
4. Select the template when viewing results

== Frequently Asked Questions ==

= Does this work with the latest Educare version? =

Yes, this template is designed to work with Educare 2.0+ and WordPress 5.0+.

= How do I enable auto-fill for previous terms? =

The auto-fill functionality is automatic. When you add/edit results, the 1st Term and 2nd Term fields will automatically populate with data from previous terms.

= Can I customize the report card design? =

Yes, you can customize the CSS files in the assets/css directory to modify the appearance.

= How do I upload signatures? =

Signatures can be uploaded through the signature upload interface in the results form. They are automatically saved and displayed on the report card.

= Does this support multiple languages? =

Currently, the template is in English, but the structure supports internationalization for future updates.

== Screenshots ==

1. Professional BOS report card design
2. Auto-fill form with previous term data
3. Signature upload interface
4. Template settings configuration

== Changelog ==

= 2.0.1 =
* Fixed fatal error on settings page
* Fixed auto-fill functionality
* Fixed cumulative average calculation
* Enhanced data structure handling

= 2.0.0 =
* Added auto-fill previous terms functionality
* Enhanced signature upload system
* Improved AJAX data loading
* Added smart field detection

= 1.0.0 =
* Initial release with BOS template
* Auto-calculated fields
* Signature upload system

== Upgrade Notice ==

= 2.0.1 =
This update fixes critical issues with auto-fill functionality and cumulative average calculations. Update recommended for all users.

== Support ==

For support and questions, please refer to the documentation or contact the development team.

== Credits ==

Developed for the Educare School Management System community. 