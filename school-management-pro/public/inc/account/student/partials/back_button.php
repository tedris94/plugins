<?php
defined('ABSPATH') || die();

// Get current action and URL
$current_action = isset($action) ? $action : '';
$current_url = isset($current_page_url) ? $current_page_url : (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '');

// Also check for action in URL parameters
if (empty($current_action) && isset($_GET['action'])) {
    $current_action = $_GET['action'];
}

// Show back button if we have an action (not on dashboard)
if (!empty($current_action) && $current_action !== '') {
    // Create back URL by removing action parameter
    $back_url = remove_query_arg('action', $current_url);
    if (empty($back_url)) {
        $back_url = remove_query_arg('action', $_SERVER['REQUEST_URI']);
    }
    
    // Fallback if still empty
    if (empty($back_url)) {
        $back_url = strtok($_SERVER['REQUEST_URI'], '?');
    }
    ?>
    <style>
    .wlsm-back-button-container {
        margin-bottom: 1.5rem;
        padding: 0 0.5rem;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e9ecef;
    }
    .wlsm-back-button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1.25rem;
        background: #ffffff;
        color: #404040;
        text-decoration: none;
        border: 1px solid #e8e8e8;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 500;
        transition: all 0.2s ease;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    .wlsm-back-button:hover {
        background: #f7f7f7;
        color: #404040;
        text-decoration: none;
        border-color: #dedede;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        transform: translateY(-1px);
    }
    .wlsm-back-button i {
        font-size: 0.85rem;
        transition: transform 0.2s ease;
    }
    .wlsm-back-button:hover i {
        transform: translateX(-2px);
    }
    </style>
    <div class="wlsm-back-button-container">
        <a href="<?php echo esc_url($back_url); ?>" class="wlsm-back-button">
            <i class="fas fa-arrow-left">←</i>
            Back to Dashboard
        </a>
    </div>
    <?php
} else {
    // Debug information (remove this in production)
    if (defined('WP_DEBUG') && WP_DEBUG) {
        echo "<!-- Debug: Action = '$current_action', URL = '$current_url' -->";
    }
}
?>
