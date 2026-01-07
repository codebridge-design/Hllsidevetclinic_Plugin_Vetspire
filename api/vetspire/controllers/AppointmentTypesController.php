<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentTypesController {
    public static function get_appointment_types(WP_REST_Request $request) {
        $include_inactive = $request->get_param('include_inactive');
        $include_inactive = $include_inactive === true || $include_inactive === 'true' || $include_inactive === 1 || $include_inactive === '1';
        
        $types = AppointmentTypesService::get_appointment_types($include_inactive);

        if (is_wp_error($types)) {
            return vetspire_format_error_response($types);
        }

        return new WP_REST_Response($types, 200);
    }
}

