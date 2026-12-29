=== HTH (Hyperion Tech Hub Login) ===
Contributors: hyperiontechhub
Tags: login, form, bootstrap, modern, responsive, custom, authentication, user, security
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A beautiful, modern Bootstrap 5 WordPress login form plugin with customizable brand colors, responsive design, and advanced features.

== Description ==

HTH (Hyperion Tech Hub Login) is a premium-quality WordPress login form plugin that transforms your standard WordPress login into a beautiful, modern, and highly customizable experience.

= Key Features =

* **Modern Bootstrap 5 Design** - Latest Bootstrap framework with custom styling
* **Customizable Brand Colors** - Easy color customization through admin panel
* **Responsive Design** - Mobile-first approach that works on all devices
* **WordPress Integration** - Seamless integration with WordPress authentication
* **Shortcode Support** - Easy to use shortcode `[hth_login_form]`
* **Admin Settings Panel** - Comprehensive configuration options
* **AJAX Login** - Smooth, modern login experience without page reloads
* **Security Features** - WordPress nonces, input sanitization, and validation
* **Accessibility** - ARIA labels, keyboard navigation, and screen reader support
* **Custom CSS Support** - Add your own custom styles
* **Animation Controls** - Enable/disable animations for performance
* **Logo Customization** - Use Bootstrap icons or custom logo images

= Perfect For =

* Business websites requiring branded login forms
* Membership sites with custom login experiences
* Developers building custom WordPress solutions
* Anyone wanting to replace the default WordPress login
* Sites requiring responsive, mobile-friendly login forms

= Easy to Use =

Simply add the shortcode `[hth_login_form]` to any page or post, and you'll have a beautiful login form that matches your brand colors and design preferences.

= Highly Customizable =

* Change colors to match your brand
* Customize form titles and text
* Add your company logo
* Control which form elements to show
* Add custom CSS for advanced styling
* Configure redirect URLs after login

= Security First =

* WordPress nonces for CSRF protection
* Input sanitization and validation
* WordPress core authentication system
* Secure session management
* Safe redirect handling

= Accessibility Ready =

* ARIA labels for screen readers
* Full keyboard navigation support
* Focus management and indicators
* High contrast mode support
* Reduced motion preferences respected

== Installation ==

### Method 1: WordPress Admin (Recommended)
1. Download the plugin ZIP file
2. Go to **WordPress Admin → Plugins → Add New**
3. Click **Upload Plugin** and select the ZIP file
4. Click **Install Now** and then **Activate**

### Method 2: Manual Installation
1. Extract the plugin files
2. Upload the `hth-login` folder to `/wp-content/plugins/`
3. Go to **WordPress Admin → Plugins**
4. Find "HTH (Hyperion Tech Hub Login)" and click **Activate**

== Frequently Asked Questions ==

= How do I display the login form? =

Use the shortcode `[hth_login_form]` on any page or post where you want the login form to appear.

= Can I customize the colors? =

Yes! Go to **Settings → HTH Login** in your WordPress admin to customize the primary, secondary, and accent colors.

= Is the form mobile-friendly? =

Absolutely! The plugin is built with a mobile-first approach and works perfectly on all devices.

= Can I add my company logo? =

Yes! In the admin settings, you can choose between a Bootstrap icon or upload your custom logo.

= Is it secure? =

Yes! The plugin uses WordPress core authentication, includes nonces for CSRF protection, and properly sanitizes all inputs.

= Can I disable animations? =

Yes! You can enable/disable animations in the advanced settings for better performance on slower devices.

= Does it work with my theme? =

Yes! The plugin is designed to work with any WordPress theme and includes CSS that won't conflict with your existing styles.

= Can I customize the form text? =

Yes! You can change the form title, subtitle, and other text elements through the admin settings.

= Is it accessible? =

Yes! The plugin includes full accessibility support with ARIA labels, keyboard navigation, and screen reader compatibility.

= Can I add custom CSS? =

Yes! There's a custom CSS field in the advanced settings where you can add your own styles.

== Screenshots ==

1. Beautiful login form with custom brand colors
2. Admin settings panel for easy customization
3. Responsive design on mobile devices
4. Color picker for brand customization
5. Shortcode generator in the editor

== Changelog ==

= 1.1.1 =
* Before the first login attempt, fetch a fresh nonce via AJAX so cached login pages (and stale hidden fields) no longer cause “session expired” on every try.
* Parse login AJAX as JSON explicitly; slightly more reliable error handling.
* Stop running login nonces through sanitize_text_field(); trim only.
* Send nocache headers on login and nonce-refresh AJAX; raise nonce-refresh rate limit for shared IPs (e.g. schools).

= 1.1.0 =
* Fix scripts not loading when the shortcode is rendered outside raw post content (Elementor, widgets, templates), which broke AJAX and produced confusing errors.
* Enforce WordPress nonce verification before login; return a fresh nonce so the script can retry automatically when the page or token is stale (common with full-page caching).
* Remove incorrect custom nonce hashing that did not match WordPress core.
* Validate post-login redirects with wp_validate_redirect / wp_safe_redirect to prevent open redirects.
* Rate-limit unauthenticated nonce refresh to reduce abuse.
* Harden options sanitization for PHP 8+ (isset on all fields).
* Bump tested WordPress version.

= 1.0.0 =
* Initial release
* Bootstrap 5 integration
* Customizable brand colors
* Responsive design
* Admin settings panel
* Shortcode support
* AJAX login functionality
* Security features
* Accessibility support

== Upgrade Notice ==

= 1.1.0 =
Security and reliability update: safer redirects, correct nonce handling, assets load whenever the login form is displayed, and compatibility with page builders and caching.

= 1.0.0 =
Initial release of HTH Login plugin with full Bootstrap 5 support and comprehensive customization options.

== Developer Notes ==

The plugin provides several hooks and filters for developers:

* `hth_login_form_options` - Modify form options before rendering
* `hth_login_redirect_url` - Customize login redirect URL
* Template override support
* Custom CSS and JavaScript hooks

For more developer information, check the plugin's README.md file.


