<?php
if (!defined('ABSPATH')) {
    exit;
}

class AvailableTimesController {
    public static function get_available_times(WP_REST_Request $request) {
        $location_id         = sanitize_text_field($request->get_param('location_id'));
        $appointment_type_id = sanitize_text_field($request->get_param('appointment_type_id'));
        $date                = sanitize_text_field($request->get_param('date'));
        $number_of_pets      = $request->get_param('number_of_pets');
        $first_available     = $request->get_param('first_available');

        if (!$location_id || !$date || !$appointment_type_id) {
            return vetspire_format_error_response('Missing required parameters: location_id, appointment_type_id, and date are required', 400);
        }

        // Validate date format
        if (!vetspire_validate_date($date)) {
            return vetspire_format_error_response('Invalid date format. Expected YYYY-MM-DD', 400);
        }

        // Check if date is in the past
        if (vetspire_is_date_in_past($date)) {
            return vetspire_format_error_response('Date cannot be in the past', 400);
        }

        // Validate appointment_type_id
        $types = AppointmentTypesService::get_appointment_types();
        if (!is_wp_error($types)) {
            $type_exists = false;
            foreach ($types as $type) {
                if (isset($type['id']) && (string)$type['id'] === (string)$appointment_type_id) {
                    $type_exists = true;
                    break;
                }
            }
            if (!$type_exists) {
                return vetspire_format_error_response('Appointment type not found', 404);
            }
        }

        if ($number_of_pets !== null) {
            $number_of_pets = (int) $number_of_pets;
            if ($number_of_pets < 1) {
                return vetspire_format_error_response('number_of_pets must be a positive integer', 400);
            }
        }

        // Convert first_available to boolean
        $firstAvailable = null;
        if ($first_available !== null) {
            $firstAvailable = $first_available === true || $first_available === 'true' || $first_available === 1 || $first_available === '1';
        }

        $slots = AvailableTimesService::get_available_times(
            $location_id,
            $appointment_type_id,
            $date,
            $number_of_pets,
            $firstAvailable
        );

        if (is_wp_error($slots)) {
            return vetspire_format_error_response($slots);
        }

        return new WP_REST_Response($slots, 200);
    }
}

