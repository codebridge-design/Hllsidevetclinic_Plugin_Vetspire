<?php
if (!defined('ABSPATH')) {
    exit;
}

class CitiesController {
    public static function get_cities(WP_REST_Request $request) {
        $cities = LocationsService::get_cities();

        if (is_wp_error($cities)) {
            return vetspire_format_error_response($cities);
        }

        return new WP_REST_Response([
            'data' => $cities,
            'meta' => [
                'count' => count($cities),
            ],
        ], 200);
    }
}

