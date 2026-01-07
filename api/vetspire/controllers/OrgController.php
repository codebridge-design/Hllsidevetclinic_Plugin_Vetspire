<?php
if (!defined('ABSPATH')) {
    exit;
}

class OrgController {
    public static function get_org(WP_REST_Request $request) {
        $org = OrgService::get_org();

        if (is_wp_error($org)) {
            return vetspire_format_error_response($org);
        }

        return new WP_REST_Response($org, 200);
    }
}

