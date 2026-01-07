<?php

add_action('admin_menu', function () {
    // Main menu page (placeholder)
    add_menu_page(
        'Vetspire Integration',
        'Vetspire',
        'manage_options',
        'vetspire',
        'vetspire_main_page'
    );
    
    // Settings submenu
    add_submenu_page(
        'vetspire',
        'Settings',
        'Settings',
        'manage_options',
        'vetspire-settings',
        'vetspire_settings_page'
    );
    
    // API Keys submenu
    add_submenu_page(
        'vetspire',
        'API Keys',
        'API Keys',
        'manage_options',
        'vetspire-api-keys',
        'vetspire_api_keys_page'
    );
});

function vetspire_main_page() {
    ?>
    <div class="wrap">
        <h1>Vetspire Integration</h1>
        <p>Welcome to Vetspire Integration plugin. Use the submenu to configure settings and API keys.</p>
    </div>
    <?php
}

function vetspire_settings_page() {
    // Handle cache clear action
    $cache_cleared = false;
    if (isset($_POST['vetspire_clear_cache']) && check_admin_referer('vetspire_clear_cache')) {
        if (function_exists('vetspire_clear_cache')) {
            vetspire_clear_cache();
            $cache_cleared = true;
        }
    }
    
    // Get current environment mode
    $current_mode = function_exists('vetspire_is_dev_mode') && vetspire_is_dev_mode() ? 'development' : 'production';
    ?>
    <div class="wrap">
        <h1>Vetspire Settings</h1>
        
        <?php if ($cache_cleared): ?>
            <div class="notice notice-success is-dismissible">
                <p>Cache has been cleared successfully.</p>
            </div>
        <?php endif; ?>
        
        <form method="post" action="options.php">
            <?php
            settings_fields('vetspire_settings_group');
            do_settings_sections('vetspire-settings');
            submit_button();
            ?>
        </form>
        
        <div class="card" style="max-width: 800px; margin-top: 20px;">
            <h2>Environment Mode</h2>
            <p>
                Current mode: <strong><?php echo esc_html(strtoupper($current_mode)); ?></strong>
            </p>
            <p>
                To change the environment mode, edit the <code>VETSPIRE_ENVIRONMENT</code> constant in 
                <code>wp-content/plugins/vetspire/vetspire.php</code>.
            </p>
            <p>
                <strong>Dev mode:</strong> Caching is disabled for all API routes.<br>
                <strong>Production mode:</strong> Caching is enabled for better performance.
            </p>
        </div>
        
        <div class="card" style="max-width: 800px; margin-top: 20px;">
            <h2>Cache Management</h2>
            <p>Clear all cached data from the Vetspire API.</p>
            <form method="post" action="">
                <?php wp_nonce_field('vetspire_clear_cache'); ?>
                <input type="hidden" name="vetspire_clear_cache" value="1">
                <?php submit_button('Clear Cache', 'secondary', 'submit', false); ?>
            </form>
        </div>
    </div>
    <?php
}

function vetspire_api_keys_page() {
    ?>
    <div class="wrap">
        <h1>Vetspire / Trupanion / Clover API Keys</h1>

        <form method="post" action="options.php">
            <?php
            settings_fields('vetspire_group');
            do_settings_sections('vetspire');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

add_action('admin_init', function () {
    // API Keys settings
    register_setting('vetspire_group', 'vetspire_api_key');
    register_setting('vetspire_group', 'trupanion_api_key');
    register_setting('vetspire_group', 'clover_api_key');

    add_settings_section('main_section', null, null, 'vetspire');

    add_settings_field(
        'vetspire_api_key',
        'Vetspire API Key',
        function () {
            $val = get_option('vetspire_api_key', '');
            echo "<textarea name='vetspire_api_key' rows='3' style='width:100%'>" . esc_textarea($val) . "</textarea>";
        },
        'vetspire',
        'main_section'
    );

    add_settings_field(
        'trupanion_api_key',
        'Trupanion API Key',
        function () {
            $val = get_option('trupanion_api_key', '');
            echo "<textarea name='trupanion_api_key' rows='3' style='width:100%'>" . esc_textarea($val) . "</textarea>";
        },
        'vetspire',
        'main_section'
    );

    add_settings_field(
        'clover_api_key',
        'Clover API Key',
        function () {
            $val = get_option('clover_api_key', '');
            echo "<textarea name='clover_api_key' rows='3' style='width:100%'>" . esc_textarea($val) . "</textarea>";
        },
        'vetspire',
        'main_section'
    );

    // Plugin settings (location selection)
    register_setting('vetspire_settings_group', 'vetspire_default_location_id');

    add_settings_section(
        'booking_section',
        'Booking Settings',
        function () {
            echo '<p>Configure default settings for the booking form.</p>';
        },
        'vetspire-settings'
    );

    add_settings_field(
        'vetspire_default_location_id',
        'Default Location',
        function () {
            $selected_location_id = get_option('vetspire_default_location_id', '');
            
            // Load locations service
            require_once __DIR__ . '/../api/vetspire/services/LocationsService.php';
            
            $locations = LocationsService::get_locations();
            
            if (is_wp_error($locations)) {
                echo '<p style="color: #d63638;">Error loading locations: ' . esc_html($locations->get_error_message()) . '</p>';
                return;
            }
            
            echo '<select name="vetspire_default_location_id" style="width: 100%; max-width: 500px;">';
            echo '<option value="">-- None (show city/location selection) --</option>';
            
            foreach ($locations as $location) {
                $location_id = $location['id'] ?? '';
                $location_name = $location['name'] ?? '';
                $city = $location['addressFields']['city'] ?? '';
                $address = $location['addressString'] ?? '';
                
                $display_name = $location_name;
                if ($city) {
                    $display_name .= ' (' . $city . ')';
                }
                
                $selected = selected($selected_location_id, $location_id, false);
                echo '<option value="' . esc_attr($location_id) . '" ' . $selected . '>' . esc_html($display_name) . '</option>';
            }
            
            echo '</select>';
            echo '<p class="description">If a location is selected, users will skip the city and location selection steps and go directly to appointment booking.</p>';
        },
        'vetspire-settings',
        'booking_section'
    );
});

// Clear cache when settings are updated
add_action('update_option_vetspire_api_key', function() {
    if (function_exists('vetspire_clear_cache')) {
        vetspire_clear_cache();
    }
}, 10, 2);

// Clear cache when default location is updated
add_action('update_option_vetspire_default_location_id', function() {
    if (function_exists('vetspire_clear_cache')) {
        vetspire_clear_cache();
    }
}, 10, 2);
