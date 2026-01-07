<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentTypesService {
    public static function get_appointment_types($include_inactive = false) {
        $cache_key = 'vetspire_appointment_types';

        // Disable cache in dev mode
        $use_cache = !(function_exists('vetspire_is_dev_mode') && vetspire_is_dev_mode());

        $cached = false;
        if ($use_cache) {
            $cached = get_transient($cache_key);
        }

        if ($cached !== false) {
            $types = $cached;
        } else {
            $query = <<<'GRAPHQL'
                query GetAppointmentTypes {
                  appointmentTypes {
                    id
                    name
                    duration
                    description
                    canBookOnline
                    locations {
                      id
                      name
                    }
                  }
                }
            GRAPHQL;

            $data = vetspire_request($query);

            if (is_wp_error($data)) {
                return $data;
            }

            $types = $data['appointmentTypes'] ?? [];

            if ($use_cache && !is_wp_error($types)) {
                set_transient($cache_key, $types, HOUR_IN_SECONDS);
            }
        }

        // Filter by canBookOnline: true (unless include_inactive is true)
        if (is_array($types)) {
            $types = array_filter($types, function($type) use ($include_inactive) {
                // Must be available for online booking (unless include_inactive is true)
                if (!$include_inactive) {
                    if (!isset($type['canBookOnline']) || $type['canBookOnline'] !== true) {
                        return false;
                    }
                }
                return true;
            });
            $types = array_values($types);
        }

        return $types;
    }
}

