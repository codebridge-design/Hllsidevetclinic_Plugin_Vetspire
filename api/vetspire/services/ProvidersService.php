<?php
if (!defined('ABSPATH')) {
    exit;
}

class ProvidersService {
    public static function get_providers($locationId = null, $include_inactive = false) {
        $cache_key = 'vetspire_providers_all';

        // Disable cache in dev mode
        $use_cache = !(function_exists('vetspire_is_dev_mode') && vetspire_is_dev_mode());

        $cached = false;
        if ($use_cache) {
            $cached = get_transient($cache_key);
        }

        if ($cached !== false) {
            $providers = $cached;
        } else {
            $query = <<<'GRAPHQL'
                query GetProviders {
                  providers {
                    id
                    isActive
                    isVeterinarian
                    name
                    locations {
                      id
                    }
                  }
                }
            GRAPHQL;

            $data = vetspire_request($query);

            if (is_wp_error($data)) {
                return $data;
            }

            $providers = $data['providers'] ?? [];

            if ($use_cache && !is_wp_error($providers)) {
                set_transient($cache_key, $providers, 30 * MINUTE_IN_SECONDS);
            }
        }

        // Filter by isVeterinarian: true and isActive (unless include_inactive is true)
        if (is_array($providers)) {
            $providers = array_filter($providers, function($provider) use ($include_inactive) {
                // Must be a veterinarian
                if (!isset($provider['isVeterinarian']) || $provider['isVeterinarian'] !== true) {
                    return false;
                }
                // Must be active (unless include_inactive is true)
                if (!$include_inactive) {
                    if (!isset($provider['isActive']) || $provider['isActive'] !== true) {
                        return false;
                    }
                }
                return true;
            });

            // Filter locations by locationId if provided
            if ($locationId && is_array($providers)) {
                $providers = array_map(function($provider) use ($locationId) {
                    if (isset($provider['locations']) && is_array($provider['locations'])) {
                        $provider['locations'] = array_filter($provider['locations'], function($location) use ($locationId) {
                            return isset($location['id']) && (string)$location['id'] === (string)$locationId;
                        });
                        $provider['locations'] = array_values($provider['locations']);
                    }
                    return $provider;
                }, $providers);

                // Filter out providers that don't have the specified location
                $providers = array_filter($providers, function($provider) {
                    return isset($provider['locations']) && is_array($provider['locations']) && count($provider['locations']) > 0;
                });
            }

            $providers = array_values($providers);
        }

        return $providers;
    }
}

