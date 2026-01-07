<?php
if (!defined('ABSPATH')) {
    exit;
}

class LocationsController {
    public static function get_locations_by_city(WP_REST_Request $request) {
        $city_name = sanitize_text_field($request->get_param('city_name'));

        if (!$city_name) {
            return vetspire_format_error_response('city_name parameter is required', 400);
        }

        $locations = LocationsService::get_locations_by_city($city_name);

        if (is_wp_error($locations)) {
            return vetspire_format_error_response($locations);
        }

        return new WP_REST_Response([
            'data' => $locations,
            'meta' => [
                'count' => count($locations),
                'city_name' => $city_name,
            ],
        ], 200);
    }

    public static function get_location_by_id(WP_REST_Request $request) {
        $location_id = sanitize_text_field($request->get_param('id'));

        if (!$location_id) {
            return vetspire_format_error_response('id parameter is required', 400);
        }

        $location = LocationsService::get_location($location_id);

        if (is_wp_error($location)) {
            return vetspire_format_error_response($location);
        }

        if (!$location) {
            return vetspire_format_error_response('Location not found', 404);
        }

        return new WP_REST_Response([
            'data' => $location,
        ], 200);
    }
}

