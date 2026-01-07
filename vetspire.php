<?php
/**
 * Plugin Name: Vetspire Integration
 * Description: Integration with Vetspire, Trupanion and Clover APIs.
 * Version: 1.0.4.1
 * Author: Maksym Oprishko, CodeBridge
 */

if (!defined('ABSPATH')) exit;

// Define environment mode: 'development' or 'production'
// Set to 'dev' to disable caching, 'production' to enable caching
if (!defined('VETSPIRE_ENVIRONMENT')) {
    define('VETSPIRE_ENVIRONMENT', 'production');
}

/**
 * Helper function to check if we're in dev mode
 */
function vetspire_is_dev_mode() {
    $environment = defined('VETSPIRE_ENVIRONMENT') ? VETSPIRE_ENVIRONMENT : 'dev';
    return $environment === 'development';
}

// Load admin settings page
require_once __DIR__ . '/admin/settings-page.php';

// Load helpers
require_once __DIR__ . '/api/helpers.php';

// Load API clients
require_once __DIR__ . '/api/vetspire-client.php';
require_once __DIR__ . '/api/trupanion-client.php';
require_once __DIR__ . '/api/clover-client.php';

// Load API routes
require_once __DIR__ . '/api/routes.php';

// Load shortcode
require_once __DIR__ . '/shortcode.php';
