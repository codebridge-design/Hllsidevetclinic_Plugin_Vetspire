<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register shortcode for booking app
 */
add_shortcode('vetspire_booking', 'vetspire_booking_shortcode');

function vetspire_booking_shortcode($atts) {
    // Get current page URL without query parameters
    // This will be used as the base URL for navigation (e.g., "Book Another Appointment")
    $current_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    $base_url = strtok($current_url, '?'); // Remove query string
    $base_url = rtrim($base_url, '/'); // Remove trailing slash
    
    // Allow override via shortcode attribute
    $atts = shortcode_atts([
        'rest_url' => rest_url('vetspire/v1'),
        'base_url' => $base_url,
    ], $atts);

    // Enqueue React from CDN if not already loaded
    if (!wp_script_is('react', 'enqueued')) {
        wp_enqueue_script(
            'react',
            'https://unpkg.com/react@18/umd/react.production.min.js',
            [],
            '18.2.0',
            true
        );
    }

    if (!wp_script_is('react-dom', 'enqueued')) {
        wp_enqueue_script(
            'react-dom',
            'https://unpkg.com/react-dom@18/umd/react-dom.production.min.js',
            ['react'],
            '18.2.0',
            true
        );
    }

    // Enqueue booking app script
    $app_path = plugin_dir_url(__FILE__) . 'build/booking-app.js';
    $app_version = file_exists(__DIR__ . '/build/booking-app.js') ? filemtime(__DIR__ . '/build/booking-app.js') : '1.0.0';
    
    wp_enqueue_script(
        'vetspire-booking-app',
        $app_path,
        ['react', 'react-dom'],
        $app_version,
        true
    );

    // Enqueue styles
    $css_path = plugin_dir_url(__FILE__) . 'build/booking-app.css';
    if (file_exists(__DIR__ . '/build/booking-app.css')) {
        wp_enqueue_style(
            'vetspire-booking-app',
            $css_path,
            [],
            filemtime(__DIR__ . '/build/booking-app.css')
        );
    }

    // Generate unique container ID
    $container_id = 'vetspire-booking-' . uniqid();

    ob_start();
    ?>
    <div 
        id="<?php echo esc_attr($container_id); ?>"
        class="vetspire-booking-container"
        data-rest-url="<?php echo esc_url($atts['rest_url']); ?>"
        data-base-url="<?php echo esc_url($atts['base_url']); ?>"
    ></div>
    <?php
    return ob_get_clean();
}

