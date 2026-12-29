<?php
/**
 * HTH Login Settings Verification
 * 
 * This script helps verify that the HTH Login settings are being saved and applied correctly.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class HTH_Login_Debug {
    
    public static function verify_settings() {
        $options = get_option('hth_login_options', array());
        
        echo '<div style="background: #f9f9f9; padding: 20px; margin: 20px 0; border: 1px solid #ddd;">';
        echo '<h3>HTH Login Settings Verification</h3>';
        
        if (empty($options)) {
            echo '<p style="color: red;">❌ No settings found. Plugin may not be activated properly.</p>';
            return;
        }
        
        echo '<p style="color: green;">✅ Settings found in database.</p>';
        
        // Check color settings
        $colors = array(
            'primary_color' => 'Primary Color',
            'secondary_color' => 'Secondary Color',
            'accent_color' => 'Accent Color'
        );
        
        echo '<h4>Color Settings:</h4>';
        foreach ($colors as $key => $label) {
            $value = isset($options[$key]) ? $options[$key] : 'Not set';
            $color = $value !== 'Not set' ? $value : '#cccccc';
            echo '<p>';
            echo '<span style="display: inline-block; width: 20px; height: 20px; background-color: ' . $color . '; border: 1px solid #000; margin-right: 10px;"></span>';
            echo '<strong>' . $label . ':</strong> ' . $value;
            echo '</p>';
        }
        
        // Show CSS variables that would be generated
        echo '<h4>Generated CSS Variables:</h4>';
        $css_vars = array(
            '--primary-purple: ' . (isset($options['primary_color']) ? $options['primary_color'] : '#6D1B72'),
            '--secondary-purple: ' . (isset($options['secondary_color']) ? $options['secondary_color'] : '#36136D'),
            '--accent-pink: ' . (isset($options['accent_color']) ? $options['accent_color'] : '#CF7088')
        );
        
        echo '<pre style="background: #f0f0f0; padding: 10px; border: 1px solid #ccc;">';
        foreach ($css_vars as $var) {
            echo $var . ";\n";
        }
        echo '</pre>';
        
        echo '<p><em>Last checked: ' . date('Y-m-d H:i:s') . '</em></p>';
        echo '</div>';
    }
}
?>

<script>
// Add this to your admin footer to run the verification
document.addEventListener('DOMContentLoaded', function() {
    if (window.location.href.indexOf('page=hth-login-settings') > -1) {
        console.log('HTH Login Settings Page Loaded');
        console.log('Current URL:', window.location.href);
    }
});
</script>
