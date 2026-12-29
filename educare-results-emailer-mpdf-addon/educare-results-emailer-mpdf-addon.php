<?php
/**
 * Plugin Name: Educare Results Emailer - mPDF Addon
 * Plugin URI: https://hyperiontechhub.com
 * Description: Enhanced PDF generation with mPDF for better Arabic and RTL support. Includes PDF file management. Integrates seamlessly with Educare Results Emailer.
 * Version: 1.0.9
 * Author: Hyperion Tech Hub
 * Author URI: https://hyperiontechhub.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: educare-results-emailer-mpdf
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('EDUCARE_RESULTS_EMAILER_MPDF_VERSION', '1.0.9');
define('EDUCARE_RESULTS_EMAILER_MPDF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('EDUCARE_RESULTS_EMAILER_MPDF_PLUGIN_PATH', plugin_dir_path(__FILE__));

/**
 * Main plugin class
 */
class Educare_Results_Emailer_MPDF_Addon {

    /**
     * Log noisy init messages only when WP_DEBUG is enabled.
     *
     * @param string $message Message.
     */
    private static function debug_log($message) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log($message);
        }
    }

    /**
     * Trim mPDF's font catalogue so missing CJK/extension files cannot be loaded (~80MB fonts can be deleted from ttfonts/).
     *
     * @return array Merge into \Mpdf\Mpdf constructor config.
     */
    private function get_compact_font_mpdf_overrides() {
        if (!class_exists('Mpdf\\Config\\FontVariables')) {
            return [];
        }

        $defaults = (new \Mpdf\Config\FontVariables())->getDefaults();
        $keep     = [
            'dejavusanscondensed',
            'dejavusans',
            'dejavuserif',
            'dejavuserifcondensed',
            'dejavusansmono',
            'freesans',
            'xbriyaz',
            'ocrb',
        ];

        $fontdata = array_intersect_key($defaults['fontdata'], array_flip($keep));

        return [
            'fontdata'         => $fontdata,
            'sans_fonts'       => ['dejavusanscondensed', 'sans', 'sans-serif', 'cursive', 'fantasy', 'dejavusans', 'freesans', 'xbriyaz'],
            'serif_fonts'      => ['dejavuserifcondensed', 'serif', 'dejavuserif'],
            'mono_fonts'       => ['dejavusansmono', 'mono', 'monospace', 'ocrb'],
            'backupSubsFont'   => ['dejavusanscondensed', 'dejavusans', 'freesans'],
            'backupSIPFont'    => 'dejavusans',
            'useSubstitutions' => false,
        ];
    }

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('wp_ajax_educare_mpdf_generate_pdf', array($this, 'ajax_generate_mpdf'));
        add_action('wp_ajax_educare_mpdf_test', array($this, 'ajax_test_mpdf'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        self::debug_log('mPDF Addon: Initializing plugin...');

        add_action('admin_menu', array($this, 'add_admin_menu'));

        if (!$this->check_dependencies()) {
            self::debug_log('mPDF Addon: Dependencies check failed');
            add_action('admin_init', array($this, 'register_settings'));
            return;
        }

        self::debug_log('mPDF Addon: Dependencies check passed, continuing initialization...');
        
        // Load text domain
        load_plugin_textdomain('educare-results-emailer-mpdf', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Add settings
        add_action('admin_init', array($this, 'register_settings'));
        
        // Hook into educare results emailer
        add_filter('educare_pdf_generation_methods', array($this, 'add_mpdf_method'));
        add_action('educare_pdf_generation_mpdf', array($this, 'generate_mpdf_pdf'), 10, 3);

        self::debug_log('mPDF Addon: Plugin initialization completed successfully');
    }
    
    /**
     * Admin initialization
     */
    public function admin_init() {
        // Check if mPDF is available
        if (!$this->is_mpdf_available()) {
            add_action('admin_notices', array($this, 'mpdf_not_available_notice'));
        }
    }
    
    /**
     * Check plugin dependencies
     */
    private function check_dependencies() {
        // Check if Educare Results Emailer plugin is active
        if (!class_exists('Educare_Results_Emailer_Admin')) {
            self::debug_log('mPDF Addon: Educare_Results_Emailer_Admin class not found');

            if (!file_exists(WP_PLUGIN_DIR . '/educare-results-emailer/educare-results-emailer.php')) {
                self::debug_log('mPDF Addon: Educare Results Emailer plugin file not found');
                add_action('admin_notices', array($this, 'dependency_notice'));
                return false;
            }

            self::debug_log('mPDF Addon: Plugin file exists, attempting to load class...');
            require_once WP_PLUGIN_DIR . '/educare-results-emailer/educare-results-emailer.php';

            if (!class_exists('Educare_Results_Emailer_Admin')) {
                self::debug_log('mPDF Addon: Still cannot find Educare_Results_Emailer_Admin class after loading plugin file');
                add_action('admin_notices', array($this, 'dependency_notice'));
                return false;
            }
        }

        self::debug_log('mPDF Addon: Dependencies check passed');
        return true;
    }
    
    /**
     * Check if mPDF is available
     */
    private function is_mpdf_available() {
        // First, try to load Composer autoloader if not already loaded
        $this->load_composer_autoloader();
        
        // Check for both old and new mPDF class names
        $mpdf_available = class_exists('mPDF') || class_exists('Mpdf\Mpdf');
        
        if ($mpdf_available) {
            // Additional check to ensure mPDF is fully functional
            try {
                if (class_exists('Mpdf\Mpdf')) {
                    // Check if required traits are available before testing instantiation
                    if (!trait_exists('Mpdf\Strict')) {
                        self::debug_log('mPDF Addon: Mpdf\\Strict trait not available, mPDF not functional');
                        return false;
                    }

                    $upload_tmp = wp_upload_dir();
                    $temp_try   = (isset($upload_tmp['basedir']) ? $upload_tmp['basedir'] : '') . '/temp';
                    if ($temp_try && !file_exists($temp_try)) {
                        wp_mkdir_p($temp_try);
                    }
                    $temp_dir = (is_string($temp_try) && is_dir($temp_try) && @is_writable($temp_try)) ? $temp_try : sys_get_temp_dir();

                    $test_mpdf = new \Mpdf\Mpdf(array_merge(
                        [
                            'mode'     => 'utf-8',
                            'format'   => 'A4',
                            'tempDir'  => $temp_dir,
                        ],
                        $this->get_compact_font_mpdf_overrides()
                    ));
                    unset($test_mpdf);
                    return true;
                } elseif (class_exists('mPDF')) {
                    // Test old mPDF class
                    $test_mpdf = new \mPDF('utf-8', 'A4');
                    unset($test_mpdf);
                    return true;
                }
            } catch (Exception $e) {
                error_log('mPDF Addon: mPDF class exists but not functional: ' . $e->getMessage());
                return false;
            }
        }
        
        return false;
    }
    
    /**
     * Load Composer autoloader if available
     */
    private function load_composer_autoloader() {
        // Check if Composer autoloader is already loaded
        if (class_exists('Mpdf\Mpdf')) {
            return true;
        }

        $try_require = static function ( $autoloader_path ) {
            if ( ! is_string( $autoloader_path ) || $autoloader_path === '' || ! file_exists( $autoloader_path ) ) {
                return false;
            }
            require_once $autoloader_path;
            return class_exists( 'Mpdf\Mpdf' ) && trait_exists( 'Mpdf\FpdiTrait' );
        };

        // 1) This plugin's vendor (run: composer install inside educare-results-emailer-mpdf-addon)
        $plugin_autoloader = EDUCARE_RESULTS_EMAILER_MPDF_PLUGIN_PATH . 'vendor/autoload.php';
        if ( $try_require( $plugin_autoloader ) ) {
            self::debug_log( 'mPDF Addon: mPDF and FPDI loaded from plugin vendor: ' . $plugin_autoloader );
            return true;
        }

        $wordpress_root_autoloader = ABSPATH . 'vendor/autoload.php';
        if ( $try_require( $wordpress_root_autoloader ) ) {
            self::debug_log( 'mPDF Addon: mPDF and FPDI loaded from WordPress root: ' . $wordpress_root_autoloader );
            return true;
        }

        if ( class_exists( 'Composer\Autoload\ClassLoader' ) && class_exists( 'Mpdf\Mpdf' ) && trait_exists( 'Mpdf\FpdiTrait' ) ) {
            self::debug_log( 'mPDF Addon: mPDF and FPDI found via an already-loaded Composer autoloader' );
            return true;
        }

        self::debug_log( 'mPDF Addon: No suitable Composer autoloader with mPDF+FPDI found (plugin vendor: ' . $plugin_autoloader . ', WP root: ' . $wordpress_root_autoloader . ')' );
        return false;
    }
    
    /**
     * Try to load mPDF from existing autoloader
     */
    private function try_load_mpdf_from_existing_autoloader() {
        // Deprecated: use load_composer_autoloader() (plugin vendor, then WP root).
        return false;
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'educare-all-students',
            'mPDF Settings',
            'mPDF Settings',
            'manage_options',
            'educare-mpdf-settings',
            array($this, 'admin_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('educare_mpdf_settings', 'educare_mpdf_enabled');
        register_setting('educare_mpdf_settings', 'educare_mpdf_primary_for_pdfs');
        register_setting('educare_mpdf_settings', 'educare_mpdf_auto_switch');
        register_setting('educare_mpdf_settings', 'educare_mpdf_rtl_templates');
        register_setting('educare_mpdf_settings', 'educare_mpdf_font_family');
        register_setting('educare_mpdf_settings', 'educare_mpdf_font_size');
    }
    
    /**
     * Admin page
     */
    public function admin_page() {
        include EDUCARE_RESULTS_EMAILER_MPDF_PLUGIN_PATH . 'admin/admin-page.php';
    }
    
    /**
     * Add mPDF method to available PDF generation methods
     */
    public function add_mpdf_method($methods) {
        // Only add mPDF method if it's actually available and functional
        if ($this->is_mpdf_available()) {
            $methods['mpdf'] = array(
                'name' => 'mPDF',
                'description' => 'Enhanced PDF generation with better Arabic and RTL support',
                'priority' => 10
            );
            self::debug_log('mPDF Addon: mPDF method added to available PDF generation methods');
        } else {
            self::debug_log('mPDF Addon: mPDF not available, skipping method registration');
        }
        return $methods;
    }
    
    /**
     * Generate PDF using mPDF
     */
    public function generate_mpdf_pdf($student, $html, $filename) {
        // Ensure Composer autoloader is loaded
        $this->load_composer_autoloader();
        
        if (!$this->is_mpdf_available()) {
            self::debug_log('mPDF Addon: mPDF not available, falling back to dompdf');
            return array('success' => false, 'message' => 'mPDF not available, falling back to dompdf');
        }
        
        try {
            if (!class_exists('Educare_PDF_Storage')) {
                $storage_file = WP_PLUGIN_DIR . '/educare-results-emailer/includes/class-educare-pdf-storage.php';
                if (file_exists($storage_file)) {
                    require_once $storage_file;
                }
            }

            $pdf_info = class_exists('Educare_PDF_Storage')
                ? Educare_PDF_Storage::get_student_pdf_info($student, true)
                : null;

            if ($pdf_info) {
                $pdf_path = $pdf_info['path'];
                $filename = $pdf_info['filename'];
            } else {
                $upload_dir = wp_upload_dir();
                $pdf_dir = $upload_dir['basedir'] . '/educare-student-pdfs';
                if (!file_exists($pdf_dir)) {
                    wp_mkdir_p($pdf_dir);
                }
                $pdf_path = $pdf_dir . '/' . $filename;
            }
            
            // Get mPDF settings - smaller default for better fit
            $font_family = get_option('educare_mpdf_font_family', 'DejaVuSansCondensed');
            $font_size = get_option('educare_mpdf_font_size', 9);
            
            // Create temp directory for mPDF if it doesn't exist
            $temp_dir = $upload_dir['basedir'] . '/temp';
            if (!file_exists($temp_dir)) {
                wp_mkdir_p($temp_dir);
            }
            
            // Initialize mPDF with RTL support
            try {
                if (class_exists('mPDF')) {
                    $mpdf = new \mPDF('utf-8', 'A4', 0, $font_family, 15, 15, 15, 15, 9, 9, 'P');
                } else {
                    $mpdf = new \Mpdf\Mpdf(array_merge(
                        [
                            'mode'               => 'utf-8',
                            'format'             => 'A4',
                            'margin_left'        => 15,
                            'margin_right'       => 15,
                            'margin_top'         => 15,
                            'margin_bottom'      => 15,
                            'margin_header'      => 9,
                            'margin_footer'      => 9,
                            'default_font'       => $font_family,
                            'default_font_size'   => $font_size,
                            'tempDir'            => $temp_dir,
                        ],
                        $this->get_compact_font_mpdf_overrides()
                    ));
                }
            } catch (Exception $e) {
                error_log('mPDF Addon: Error initializing mPDF: ' . $e->getMessage());
                return array('success' => false, 'message' => 'mPDF initialization failed: ' . $e->getMessage());
            }
            
            // Set RTL direction for Arabic templates
            $auto_switch = get_option('educare_mpdf_auto_switch', 'yes');
            $rtl_templates = get_option('educare_mpdf_rtl_templates', array('educare_arabic_rtl_template'));
            $current_template = $this->get_current_template();
            
            // Preprocess HTML for better Arabic support
            $processed_html = $this->preprocess_html_for_arabic($html);
            $processed_html = $this->absolutize_img_src_attributes($processed_html);
            
            // Check if content contains Arabic text
            $contains_arabic = $this->contains_arabic_text($processed_html);
            
            // Only enable RTL if:
            // 1. Auto-switch is enabled AND current template is in RTL templates list
            // 2. OR current template is explicitly an Arabic/RTL template regardless of auto-switch setting
            $is_rtl_template = in_array($current_template, $rtl_templates);
            $enable_rtl = ($auto_switch === 'yes' && $is_rtl_template) || 
                         (strpos($current_template, 'arabic') !== false || strpos($current_template, 'rtl') !== false);
            
            if ($enable_rtl) {
                $mpdf->SetDirectionality('rtl');
                self::debug_log('mPDF Addon: RTL mode enabled for template: ' . $current_template .
                         ' (contains Arabic: ' . ($contains_arabic ? 'yes' : 'no') . ')');
                
                // Configure fonts for better Arabic support
                if (method_exists($mpdf, 'SetDefaultFont')) {
                    $mpdf->SetDefaultFont($font_family);
                }
                
                // Register additional Arabic fonts if available
                $this->register_arabic_fonts($mpdf);
                
                // Set RTL margins for better layout
                $mpdf->SetMargins(15, 15, 15, 15);
                
                // Enable RTL text processing
                if (method_exists($mpdf, 'SetRTL')) {
                    $mpdf->SetRTL(true);
                }
            } else {
                $mpdf->SetDirectionality('ltr');
                self::debug_log('mPDF Addon: LTR mode enabled for template: ' . $current_template .
                         ' (contains Arabic: ' . ($contains_arabic ? 'yes' : 'no') . ')');
                
                // Register Arabic fonts but keep LTR direction
                $this->register_arabic_fonts($mpdf);
            }
            
            // Set document properties
            $mpdf->SetTitle('Student Result Card - ' . $student->Name);
            $mpdf->SetAuthor('Educare Results Emailer');
            $mpdf->SetCreator('Educare Results Emailer with mPDF');
            
            // Add CSS for better rendering
            $css = $this->get_mpdf_css();
            
            // Generate parent notice HTML (only for RTL PDFs)
            $parent_notice_html = '';
            if ($enable_rtl) {
                $parent_notice_html = $this->get_parent_notice_html($student);
            }
            
            // Combine CSS, processed HTML, and parent notice
            $full_html = $css . $processed_html . $parent_notice_html;
            
            // Write HTML to PDF
            $mpdf->WriteHTML($full_html);
            
            // Output PDF to file
            $mpdf->Output($pdf_path, 'F');
            
            if (file_exists($pdf_path)) {
                $file_size = filesize($pdf_path);
                self::debug_log('mPDF PDF created successfully, size: ' . $file_size . ' bytes');
                
                return array(
                    'success' => true,
                    'file_path' => $pdf_path,
                    'filename' => $filename,
                    'file_size' => $file_size,
                    'message' => 'PDF generated successfully with mPDF (' . $file_size . ' bytes)',
                    'method' => 'mpdf'
                );
            } else {
                error_log('mPDF failed to create PDF file');
                return array('success' => false, 'message' => 'mPDF failed to create PDF file');
            }
            
        } catch (Exception $e) {
            error_log('mPDF PDF Generation Error for student ' . $student->Name . ': ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => 'mPDF Error: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Get current template being used
     */
    private function get_current_template() {
        if (function_exists('educare_check_status')) {
            return educare_check_status('results_card_template');
        }
        return '';
    }
    
    /**
     * Preprocess HTML for better Arabic support
     */
    private function preprocess_html_for_arabic($html) {
        // IMPORTANT: Do NOT remove Times New Roman - replace it with Arabic-compatible font
        // Replace Times New Roman with DejaVu Sans for Arabic support
        
        // Pattern 1: font-family: 'Times New Roman', serif !important; (with space after colon)
        $html = preg_replace('/font-family:\s+[\'"]Times New Roman[\'"],?\s*serif\s*!important;?/i', 
                            'font-family: "DejaVu Sans", "Arial Unicode MS", Arial, sans-serif !important;', $html);
        
        // Pattern 2: font-family:'Times New Roman', serif !important; (no space after colon)
        $html = preg_replace('/font-family:[\'"]Times New Roman[\'"],?\s*serif\s*!important;?/i', 
                            'font-family: "DejaVu Sans", "Arial Unicode MS", Arial, sans-serif !important;', $html);
        
        // Pattern 3: Any remaining Times New Roman without serif
        $html = preg_replace('/font-family:\s*[\'"]Times New Roman[\'"][^;]*/i', 
                            'font-family: "DejaVu Sans", "Arial Unicode MS", Arial, sans-serif', $html);
        
        // Fallback: Use str_replace for any remaining Times New Roman instances
        // This catches patterns that regex might miss
        $html = str_replace("'Times New Roman'", '"DejaVu Sans", "Arial Unicode MS", Arial', $html);
        $html = str_replace('"Times New Roman"', '"DejaVu Sans", "Arial Unicode MS", Arial', $html);
        $html = str_replace('Times New Roman', 'DejaVu Sans, Arial Unicode MS, Arial', $html);
        
        // Add Arabic text class to elements with Arabic content
        $html = preg_replace('/<td[^>]*>([^<]*[\x{0600}-\x{06FF}]+[^<]*)<\/td>/u', '<td class="arabic-text">$1</td>', $html);
        
        // Do not add dir="rtl" to every <table>; it breaks bilingual tables and duplicates attributes.
        
        // Add RTL class to main container
        if (strpos($html, 'class="') !== false) {
            $html = preg_replace('/class="([^"]*)"/', 'class="$1 rtl-layout"', $html, 1);
        } else {
            $html = str_replace('<body', '<body class="rtl-layout"', $html);
        }
        
        return $html;
    }
    
    /**
     * Resolve relative and protocol-relative img src URLs for mPDF (remote fetch requires absolute URLs).
     *
     * @param string $html Full HTML fragment.
     * @return string
     */
    private function absolutize_img_src_attributes($html) {
        if ($html === '' || !function_exists('home_url')) {
            return $html;
        }
        
        return (string) preg_replace_callback(
            '/<img\s+([^>]*?)\bsrc\s*=\s*(["\'])([^"\']+)\2([^>]*)>/is',
            function ($m) {
                $before = $m[1];
                $q      = $m[2];
                $src    = trim($m[3]);
                $after  = $m[4];
                
                if ($src === '' || preg_match('#^(https?:|data:|file:)#i', $src)) {
                    return $m[0];
                }
                
                if (strpos($src, '//') === 0) {
                    $scheme = is_ssl() ? 'https:' : 'http:';
                    $src    = $scheme . $src;
                } elseif ($src !== '' && $src[0] === '/') {
                    $src = home_url($src);
                } else {
                    $src = home_url('/' . ltrim($src, '/'));
                }
                
                return '<img ' . $before . 'src=' . $q . esc_url($src) . $q . $after . '>';
            },
            $html
        );
    }
    
    /**
     * Check if content contains Arabic text
     */
    private function contains_arabic_text($html) {
        // Remove HTML tags to check only text content
        $text_content = strip_tags($html);
        
        // Check for Arabic Unicode characters (U+0600 to U+06FF)
        return preg_match('/[\x{0600}-\x{06FF}]/u', $text_content);
    }
    
    /**
     * Register additional Arabic fonts with mPDF
     */
    private function register_arabic_fonts($mpdf) {
        try {
            // Try to register additional Arabic fonts if they exist
            if (method_exists($mpdf, 'AddFont')) {
                // Common Arabic fonts that might be available
                $arabic_fonts = array(
                    'Arial Unicode MS' => 'Arial Unicode MS',
                    'Tahoma' => 'Tahoma',
                    'Segoe UI' => 'Segoe UI',
                    'Noto Sans Arabic' => 'Noto Sans Arabic'
                );
                
                foreach ($arabic_fonts as $font_name => $font_path) {
                    try {
                        $mpdf->AddFont($font_path, '', $font_path);
                        self::debug_log('Arabic font registered: ' . $font_name);
                    } catch (Exception $e) {
                        // Font not available, continue
                    }
                }
            }
        } catch (Exception $e) {
            self::debug_log('Error registering Arabic fonts: ' . $e->getMessage());
        }
    }
    
    /**
     * Get mPDF CSS with reduced font sizes for better fit
     */
    private function get_mpdf_css() {
        // Get font size setting (use 9 as new default for better fit)
        $base_font_size = get_option('educare_mpdf_font_size', 9);
        
        return '
        <style>
        /* mPDF Optimization - Reduced font sizes for better fit */
        body { 
            font-family: "DejaVu Sans", "Arial Unicode MS", Arial, "Times New Roman", serif; 
            font-size: ' . $base_font_size . 'px;
            line-height: 1.2;
            margin: 0;
            padding: 15px;
            direction: rtl;
            text-align: right;
        }
        
        .result_body {
            max-width: 100%;
            direction: rtl;
            font-size: ' . ($base_font_size) . 'px;
        }
        
        .results-container {
            width: 100%;
            direction: rtl;
        }
        
        /* HMIS Banner styling */
        .hmis-banner {
            margin-bottom: 10px;
            text-align: center;
        }
        
        /* School address section */
        .school-address {
            direction: rtl;
            text-align: center;
            margin-bottom: 10px;
        }
        
        .school-address p {
            font-size: 11pt !important;
            margin: 5px 0;
        }
        
        /* Student Details Section - Match template styling */
        .student-details-table,
        .student-details-wrapper {
            font-size: ' . ($base_font_size + 1) . 'px !important;
            line-height: 1.3;
        }
        
        .student-details-table td,
        .student-details-table th {
            padding: 3px 5px !important;
            font-size: ' . ($base_font_size + 1) . 'px !important;
        }
        
        /* Student details small text */
        .student-details-table small {
            font-size: ' . ($base_font_size - 1) . 'px !important;
        }
        
        /* Grade Sheet Section - Even more compact */
        table.grade-sheet,
        .grade-sheet table,
        table[class*="grade"],
        table[id*="grade"] {
            font-size: ' . ($base_font_size - 2) . 'px !important;
        }
        
        table.grade-sheet td,
        table.grade-sheet th,
        .grade-sheet table td,
        .grade-sheet table th,
        table[class*="grade"] td,
        table[class*="grade"] th,
        table[id*="grade"] td,
        table[id*="grade"] th {
            padding: 1px 2px !important;
            font-size: ' . ($base_font_size - 2) . 'px !important;
            line-height: 1.0;
        }
        
        /* RTL Support — avoid forcing every descendant to rtl (breaks English comments, URLs, flex signature blocks) */
        .rtl-layout {
            direction: rtl;
            text-align: right;
        }
        
        .no_print,
        .no_print *,
        .print_button,
        .undo-button,
        #educare-undo {
            display: none !important;
            visibility: hidden !important;
            height: 0 !important;
            max-height: 0 !important;
            overflow: hidden !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
        }
        
        .remarks-legacy-dotted-comment {
            direction: ltr !important;
            text-align: left !important;
            unicode-bidi: isolate;
        }
        
        .remarks-legacy-signatures {
            direction: ltr !important;
        }
        
        .remarks-legacy-sign-sig-above {
            max-height: 48px !important;
            min-height: 0 !important;
            overflow: hidden !important;
            align-items: center !important;
            justify-content: center !important;
        }
        
        /* Student Photo Styling - Fixed sizing */
        .student-photo {
            max-width: 100px !important;
            max-height: 120px !important;
            width: auto !important;
            height: auto !important;
            object-fit: cover !important;
            border: 1px solid #ddd !important;
            border-radius: 4px !important;
            display: block !important;
            margin: 0 auto !important;
        }
        
        /* Photo placeholder styling */
        .photo-placeholder {
            width: 100px !important;
            height: 120px !important;
            border: 2px dashed #ddd !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            background: #f9f9f9 !important;
            border-radius: 4px !important;
            margin: 0 auto !important;
        }
        
        /* Arabic Text Support - Override ALL template styles */
        .student-details-table,
        .student-details-table td,
        .student-details-table th,
        .student-details-table strong,
        .student-details-table small {
            font-family: "DejaVu Sans", "Arial Unicode MS", Arial, sans-serif !important;
            direction: rtl !important;
            text-align: right !important;
        }
        
        /* Force Arabic text rendering - Comprehensive selectors */
        .arabic-text,
        td[style*="font-family"],
        td[style*="Times New Roman"],
        td[style*="DejaVu"],
        table[style*="font-family"] td,
        .student-details-wrapper td,
        .student-details-wrapper th {
            font-family: "DejaVu Sans", "Arial Unicode MS", Arial, sans-serif !important;
            direction: rtl !important;
            text-align: right !important;
        }
        
        /* Override any inline styles */
        [style*="font-family"] {
            font-family: "DejaVu Sans", "Arial Unicode MS", Arial, sans-serif !important;
        }
        
        /* Table Optimization - Reduced sizes */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            direction: rtl;
            font-size: ' . ($base_font_size - 1) . 'px;
        }
        
        td, th {
            border: 1px solid #000;
            padding: 2px 3px;
            text-align: right;
            direction: rtl;
            font-size: ' . ($base_font_size - 1) . 'px;
        }
        
        .rtl-layout td, .rtl-layout th {
            text-align: right;
        }
        
        /* Header cells with Arabic text - Compact */
        td[style*="background-color"] {
            text-align: center !important;
            font-weight: bold !important;
            padding: 2px 3px !important;
            font-size: ' . ($base_font_size - 1) . 'px !important;
        }
        
        /* Additional Arabic text improvements - Compact */
        .student-details-wrapper {
            direction: rtl;
            text-align: right;
        }
        
        /* Ensure proper spacing for Arabic text - Reduced */
        .arabic-text {
            line-height: 1.3;
            word-spacing: 1px;
            font-size: ' . ($base_font_size - 1) . 'px;
        }
        
        /* Fix table header alignment - Compact */
        .student-details-table th,
        .student-details-table td[style*="background-color"] {
            text-align: center !important;
            font-weight: bold !important;
            color: #fff !important;
            padding: 2px 3px !important;
            font-size: ' . ($base_font_size - 1) . 'px !important;
        }
        
        /* Improve readability for Arabic content - Compact */
        .rtl-layout .student-details-table td {
            padding: 2px 3px;
            font-size: ' . ($base_font_size - 1) . 'px;
            line-height: 1.2;
        }
        
        /* Specific overrides for better fit */
        .subject-row td,
        .marks-row td,
        .grade-row td {
            font-size: ' . ($base_font_size - 2) . 'px !important;
            padding: 1px 2px !important;
            line-height: 1.0;
        }
        
        /* Banner images - proper sizing */
        .hmis-banner img {
            max-width: 100% !important;
            height: auto !important;
            display: block !important;
            margin: 0 auto !important;
        }
        
        /* Signature images - proper sizing */
        .signature-image {
            max-width: 60px !important;
            max-height: 40px !important;
            width: auto !important;
            height: auto !important;
            object-fit: contain !important;
        }
        
        .remarks-legacy-signature-img {
            max-width: 96px !important;
            max-height: 42px !important;
            width: auto !important;
            height: auto !important;
            object-fit: contain !important;
            display: block !important;
            margin: 0 auto !important;
        }
        
        /* Ensure all images respect their containers */
        img {
            max-width: 100% !important;
            height: auto !important;
        }
        
        /* Override for specific sized images */
        td img:not(.signature-image):not(.student-photo) {
            max-width: 100% !important;
            height: auto !important;
        }
        
        /* Parent Login Notice Styling */
        .parent-notice {
            margin-top: 20px !important;
            padding: 15px !important;
            background-color: #f8f9fa !important;
            border: 2px solid #6D1B72 !important;
            border-radius: 8px !important;
            page-break-inside: avoid !important;
        }
        
        .parent-notice h3 {
            color: #6D1B72 !important;
            margin: 0 0 15px 0 !important;
            font-size: 16px !important;
            font-weight: bold !important;
            text-align: center !important;
        }
        
        .parent-notice hr {
            border: none !important;
            border-top: 1px solid #ddd !important;
            margin: 15px 0 !important;
        }
        
        .parent-notice p {
            margin: 10px 0 !important;
            font-size: 14px !important;
            line-height: 1.8 !important;
            color: #333 !important;
            text-align: center !important;
        }
        
        .parent-notice a {
            display: inline-block !important;
            padding: 12px 30px !important;
            background-color: #6D1B72 !important;
            color: #fff !important;
            text-decoration: none !important;
            border-radius: 5px !important;
            font-weight: bold !important;
            font-size: 14px !important;
            text-align: center !important;
        }
        
        .parent-notice table {
            border: none !important;
        }
        
        .parent-notice td {
            border: none !important;
            padding: 10px !important;
        }
        
        /* Page break before grading sections */
        div[style*="page-break-before: always"] {
            page-break-before: always !important;
        }
        
        /* Print Optimization */
        @media print {
            body { margin: 0; padding: 10px; }
            .no-print { display: none; }
        }
        </style>';
    }
    
    /**
     * Get parent notice HTML for RTL PDFs
     * 
     * @return string HTML content for parent notice
     */
    private function get_parent_notice_html($student = null) {
        $login_url = function_exists('home_url') ? home_url('/') : site_url('/');
        $school_charges = '';
        
        if ($student && isset($student->Others)) {
            $o = $student->Others;
            if (is_string($o)) {
                $o = json_decode($o);
            }
            if (is_object($o)) {
                foreach (array('School_Fees_for_Next_Term', 'School_Fees_Next_Term', 'school_fees_for_next_term') as $fee_key) {
                    if (isset($o->$fee_key) && $o->$fee_key !== '' && $o->$fee_key !== null) {
                        $raw = preg_replace('/[^\d.]/', '', (string) $o->$fee_key);
                        if ($raw !== '') {
                            $school_charges = 'N' . $raw;
                        }
                        break;
                    }
                }
            }
        }
        if ($school_charges === '') {
            $school_charges = '—';
        }
        
        $login_url_esc = esc_url($login_url);
        
        $notice_html = '
        <div class="parent-notice" dir="rtl">
            <h3>تنبيه مهم للأولياء / Important Notice for Parents</h3>
            <hr>
            <p style="text-align: center;">
                <strong dir="rtl" style="display: inline-block; max-width: 100%;">يرجى تسجيل الدخول إلى لوحة التحكم باستخدام بيانات الاعتماد المقدمة في البريد الإلكتروني.</strong><br>
                <strong dir="ltr" style="display: inline-block; max-width: 100%; unicode-bidi: isolate;">Please login to the dashboard using the login credentials provided in the email.</strong>
            </p>
            <p style="text-align: center;">
                <strong dir="rtl" style="display: inline-block;">رسوم المدرسة: ' . esc_html($school_charges) . '</strong><br>
                <strong dir="ltr" style="display: inline-block; unicode-bidi: isolate;">School Charges: ' . esc_html($school_charges) . '</strong>
            </p>
            <p style="text-align: center; margin-top: 15px;">
                <a href="' . $login_url_esc . '" style="display: inline-block; padding: 12px 30px; background-color: #6D1B72; color: #fff; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px;">
                    تسجيل الدخول / Login to Dashboard
                </a>
            </p>
            <p style="text-align: center; margin-top: 10px; font-size: 12px; color: #666;">
                <span dir="ltr" style="unicode-bidi: isolate;">' . $login_url_esc . '</span>
            </p>
        </div>';
        
        return $notice_html;
    }
    
    /**
     * AJAX handler for mPDF generation
     */
    public function ajax_generate_mpdf() {
        check_ajax_referer('educare_mpdf_generate', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized access');
        }
        
        $student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
        if (!$student_id) {
            wp_send_json_error('No student ID provided');
        }
        
        // Get student data
        global $wpdb;
        $table = $wpdb->prefix . 'educare_results';
        $student = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $student_id));
        
        if (!$student) {
            wp_send_json_error('Student not found');
        }
        
        // Generate PDF using mPDF
        $result = $this->generate_mpdf_pdf($student, '', 'test.pdf');
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result['message']);
        }
    }
    
    /**
     * AJAX handler for mPDF testing
     */
    public function ajax_test_mpdf() {
        check_ajax_referer('educare_mpdf_test', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized access');
        }
        
        $test_result = array(
            'mpdf_available' => $this->is_mpdf_available(),
            'current_template' => $this->get_current_template(),
            'auto_switch_enabled' => get_option('educare_mpdf_auto_switch', 'yes'),
            'rtl_templates' => get_option('educare_mpdf_rtl_templates', array('educare_arabic_rtl_template')),
            'arabic_support' => $this->test_arabic_text_support()
        );
        
        wp_send_json_success($test_result);
    }
    
    /**
     * Test Arabic text support
     */
    private function test_arabic_text_support() {
        $test_arabic_text = 'بيانات الطالب - Student Details';
        $test_html = '<div class="student-details-table"><td>' . $test_arabic_text . '</td></div>';
        
        try {
            // Ensure Composer autoloader is loaded
            $this->load_composer_autoloader();
            
            if (!$this->is_mpdf_available()) {
                return array('supported' => false, 'message' => 'mPDF not available');
            }
            
            // Test mPDF with Arabic text
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'default_font' => 'DejaVuSansCondensed'
            ]);
            
            $mpdf->SetDirectionality('rtl');
            $mpdf->WriteHTML($this->get_mpdf_css() . $test_html);
            
            return array(
                'supported' => true,
                'message' => 'Arabic text support verified',
                'test_text' => $test_arabic_text,
                'font_family' => 'DejaVuSansCondensed'
            );
            
        } catch (Exception $e) {
            return array(
                'supported' => false,
                'message' => 'Error testing Arabic support: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Dependency notice
     */
    public function dependency_notice() {
        echo '<div class="notice notice-error"><p>';
        echo '<strong>Educare Results Emailer - mPDF Addon:</strong> This plugin requires the Educare Results Emailer plugin to be installed and activated.';
        echo '</p></div>';
    }
    
    /**
     * mPDF not available notice
     */
    public function mpdf_not_available_notice() {
        $plugin_dir = str_replace( '\\', '/', EDUCARE_RESULTS_EMAILER_MPDF_PLUGIN_PATH );
        echo '<div class="notice notice-warning"><p>';
        echo '<strong>Educare Results Emailer - mPDF Addon:</strong> mPDF is not available. Install dependencies with Composer in the addon folder:<br>';
        echo '<code>cd ' . esc_html( $plugin_dir ) . ' &amp;&amp; composer install</code><br>';
        echo 'Or install at WordPress root: <code>cd ' . esc_html( str_replace( '\\', '/', ABSPATH ) ) . ' &amp;&amp; composer require mpdf/mpdf setasign/fpdi</code>';
        echo '</p></div>';
    }
}

// Initialize plugin
new Educare_Results_Emailer_MPDF_Addon();

// Activation hook
register_activation_hook(__FILE__, 'educare_mpdf_addon_activate');
function educare_mpdf_addon_activate() {
    // Set default options with smaller font for better fit
    add_option('educare_mpdf_enabled', 'yes');
    add_option('educare_mpdf_auto_switch', 'yes');
    add_option('educare_mpdf_rtl_templates', array('educare_arabic_rtl_template'));
    add_option('educare_mpdf_font_family', 'DejaVuSansCondensed');
    add_option('educare_mpdf_font_size', 9); // Reduced from 12 to 9 for better fit
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'educare_mpdf_addon_deactivate');
function educare_mpdf_addon_deactivate() {
    // Clean up if needed
}

// Test file no longer needed - menus are working
