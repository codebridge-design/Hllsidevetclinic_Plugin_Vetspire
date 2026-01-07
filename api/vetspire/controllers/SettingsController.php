<?php
if (!defined('ABSPATH')) {
    exit;
}

class SettingsController {
    public static function get_settings(WP_REST_Request $request) {
        $default_location_id = get_option('vetspire_default_location_id', '');
        
        $settings = [
            'default_location_id' => $default_location_id,
            'default_location' => null,
            'default_city' => null,
            'colors' => (object)[],
            'text' => (object)[],
        ];

        // If a default location is set, fetch its data
        if ($default_location_id) {
            // Get all locations to find the one with matching ID
            // This ensures we get all fields (addressString, etc.)
            $locations = LocationsService::get_locations();
            
            if (!is_wp_error($locations)) {
                foreach ($locations as $location) {
                    if (isset($location['id']) && $location['id'] === $default_location_id) {
                        $settings['default_location'] = $location;
                        
                        // Build city data from location
                        $city_name = $location['addressFields']['city'] ?? '';
                        if ($city_name) {
                            $city_slug = sanitize_title($city_name);
                            $settings['default_city'] = [
                                'slug' => $city_slug,
                                'label' => $city_name,
                            ];
                        }
                        break;
                    }
                }
            }
        }

        return new WP_REST_Response([
            'data' => $settings,
        ], 200);
    }
}

