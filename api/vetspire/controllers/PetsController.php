<?php
if (!defined('ABSPATH')) {
    exit;
}

class PetsController {
    public static function search_pets(WP_REST_Request $request) {
        $client_id = sanitize_text_field($request->get_param('client_id'));

        if (!$client_id) {
            return vetspire_format_error_response('client_id is required', 400);
        }

        // Build filters object
        $filters = [
            'clientId' => $client_id,
            'isDeceased' => false,
        ];

        // Get optional parameters
        $limit = $request->get_param('limit') ? (int)$request->get_param('limit') : null;
        $offset = $request->get_param('offset') ? (int)$request->get_param('offset') : null;
        $updatedAtStart = $request->get_param('updatedAtStart') ? sanitize_text_field($request->get_param('updatedAtStart')) : null;
        $updatedAtEnd = $request->get_param('updatedAtEnd') ? sanitize_text_field($request->get_param('updatedAtEnd')) : null;

        $pets = PetsService::pets_filtered($filters, $limit, $offset, $updatedAtStart, $updatedAtEnd);

        if (is_wp_error($pets)) {
            return vetspire_format_error_response($pets);
        }

        return new WP_REST_Response([
            'data' => $pets,
            'meta' => [
                'count' => count($pets),
            ],
        ], 200);
    }

    public static function create_pet(WP_REST_Request $request) {
        $client_id = sanitize_text_field($request->get_param('client_id'));
        $name = sanitize_text_field($request->get_param('name'));
        $species = sanitize_text_field($request->get_param('species'));
        $breed = sanitize_text_field($request->get_param('breed'));
        $gender = sanitize_text_field($request->get_param('gender'));
        $weight = $request->get_param('weight');

        // Validation
        if (!$client_id || !$name || !$species) {
            return vetspire_format_error_response('Missing required fields: client_id, name, and species are required', 400);
        }

        // Validate weight if provided
        if ($weight !== null) {
            $weight = (float)$weight;
            if ($weight < 0) {
                return vetspire_format_error_response('Weight must be a positive number', 400);
            }
        }

        $pet = PetsService::create_pet($client_id, $name, $species, $breed, $gender, $weight);

        if (is_wp_error($pet)) {
            return vetspire_format_error_response($pet);
        }

        if (!$pet) {
            return vetspire_format_error_response('Failed to create pet', 500);
        }

        return new WP_REST_Response($pet, 201);
    }
}

