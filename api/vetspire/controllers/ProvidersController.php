<?php
if (!defined('ABSPATH')) {
    exit;
}

class ProvidersController {
    public static function get_providers(WP_REST_Request $request) {
        $location_id = $request->get_param('location_id');
        $location_id = $location_id ? sanitize_text_field($location_id) : null;
        
        $include_inactive = $request->get_param('include_inactive');
        $include_inactive = $include_inactive === true || $include_inactive === 'true' || $include_inactive === 1 || $include_inactive === '1';

        $providers = ProvidersService::get_providers($location_id, $include_inactive);

        if (is_wp_error($providers)) {
            return vetspire_format_error_response($providers);
        }

        // Map displayName to name if name is not present
        if (is_array($providers)) {
            $providers = array_map(function($provider) {
                if (!isset($provider['name']) && isset($provider['displayName'])) {
                    $provider['name'] = $provider['displayName'];
                }
                return $provider;
            }, $providers);
        }

        return new WP_REST_Response($providers, 200);
    }
}

