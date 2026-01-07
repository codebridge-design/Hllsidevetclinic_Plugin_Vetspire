<?php
if (!defined('ABSPATH')) {
    exit;
}

class LocationsService {
    public static function get_locations($use_cache = true) {
        $cache_key = 'vetspire_locations';

        // Disable cache in dev mode
        if (function_exists('vetspire_is_dev_mode') && vetspire_is_dev_mode()) {
            $use_cache = false;
        }

        if ($use_cache) {
            $cached = get_transient($cache_key);
            if ($cached !== false) {
                $locations = $cached;
            } else {
                $locations = null;
            }
        } else {
            $locations = null;
        }

        if ($locations === null) {
            $query = <<<'GRAPHQL'
                query GetLocations {
                  locations {
                    id
                    name
                    isActive
                    isTest
                    enableOnlineBooking
                    addressString
                    timezone
                    latitude
                    longitude
                    addressFields {
                        city
                    }
                  }
                }
            GRAPHQL;

            $data = vetspire_request($query);

            if (is_wp_error($data)) {
                return $data;
            }

            $locations = $data['locations'] ?? [];

            if ($use_cache && !is_wp_error($locations)) {
                set_transient($cache_key, $locations, HOUR_IN_SECONDS);
            }
        }

        // Filter by enableOnlineBooking: true, isActive: true, and exclude test locations (only in production)
        if (is_array($locations)) {
            $is_production = function_exists('vetspire_is_dev_mode') && !vetspire_is_dev_mode();

            $locations = array_filter($locations, function($location) use ($is_production) {
                // Must have online booking enabled
                if (!isset($location['enableOnlineBooking']) || $location['enableOnlineBooking'] !== true) {
                    return false;
                }
                // Must be active
                if (!isset($location['isActive']) || $location['isActive'] !== true) {
                    return false;
                }
                // Exclude test locations only in production mode
                if ($is_production && isset($location['isTest']) && $location['isTest'] === true) {
                    return false;
                }
                return true;
            });
            $locations = array_values($locations);
        }

        return $locations;
    }

    public static function get_location($locationId) {
        $query = <<<'GRAPHQL'
            query GetLocation($locationId: ID!) {
              location(id: $locationId) {
                id
                name
                timezone
                addressFields {
                  city
                  state
                  line1
                  postalCode
                }
              }
            }
        GRAPHQL;

        $variables = ['locationId' => $locationId];
        $data = vetspire_request($query, $variables);

        if (is_wp_error($data)) {
            return $data;
        }

        return $data['location'] ?? null;
    }

    public static function get_cities() {
        $locations = self::get_locations();

        if (is_wp_error($locations)) {
            return $locations;
        }

        $cities = [];

        foreach ($locations as $loc) {
            $cityName = $loc['addressFields']['city'] ?? '';

            if (!$cityName) {
                continue;
            }

            $slug = sanitize_title($cityName);

            if (!isset($cities[$slug])) {
                $cities[$slug] = [
                    'slug'         => $slug,
                    'label'        => $cityName,
                    'count'        => 0,
                    'location_ids' => [],
                ];
            }

            $cities[$slug]['count']++;
            $cities[$slug]['location_ids'][] = $loc['id'] ?? null;
        }

        foreach ($cities as &$city) {
            $city['location_ids'] = array_values(array_filter($city['location_ids']));
        }

        return array_values($cities);
    }

    public static function get_locations_by_city($city_slug_or_name) {
        $locations = self::get_locations();

        if (is_wp_error($locations)) {
            return $locations;
        }

        $target_slug = sanitize_title($city_slug_or_name);
        $result = [];

        foreach ($locations as $loc) {
            $city_name = $loc['addressFields']['city'] ?? '';
            if (!$city_name) {
                continue;
            }

            if (sanitize_title($city_name) === $target_slug) {
                $result[] = $loc;
            }
        }

        return $result;
    }
}

