<?php
function vetspire_request($query, $variables = []) {
    $api_key = get_option('vetspire_api_key');

    if (!$api_key) {
        return new WP_Error('no_key', 'Vetspire API key not set');
    }

    $response = wp_remote_post('https://api2.vetspire.com/graphql', [
        'headers' => [
            'Authorization' => $api_key,
            'Content-Type' => 'application/json'
        ],
        'body' => json_encode([
            'query' => $query,
            'variables' => (object)$variables
        ]),
        'timeout' => 30
    ]);

    if (is_wp_error($response)) {
        error_log('Vetspire API request error: ' . $response->get_error_message());
        return $response;
    }

    $response_code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    // Check for HTTP errors
    if ($response_code >= 400) {
        $error_message = 'HTTP ' . $response_code;
        if (isset($body['message'])) {
            $error_message = $body['message'];
        }
        error_log('Vetspire API HTTP error: ' . $error_message);
        return new WP_Error('http_error', $error_message, ['code' => $response_code]);
    }

    // Check for GraphQL errors
    if (isset($body['errors']) && is_array($body['errors']) && !empty($body['errors'])) {
        $error_messages = [];
        foreach ($body['errors'] as $error) {
            $message = $error['message'] ?? 'Unknown GraphQL error';
            $error_messages[] = $message;
            
            // Log detailed error information
            error_log('Vetspire GraphQL error: ' . $message);
            if (isset($error['extensions'])) {
                error_log('Vetspire error extensions: ' . json_encode($error['extensions']));
            }
        }
        
        $error_code = $body['errors'][0]['extensions']['code'] ?? 'graphql_error';
        return new WP_Error($error_code, implode('; ', $error_messages), [
            'errors' => $body['errors'],
            'code' => $error_code
        ]);
    }

    // Return data if available, otherwise return null
    return $body['data'] ?? null;
}

// CLEAR CACHE
function vetspire_clear_cache() {
    delete_transient('vetspire_locations');
    delete_transient('vetspire_appointment_types');

    // Clear provider caches (they might have location-specific keys)
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_vetspire_providers_%'");
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_vetspire_providers_%'");
}

require_once __DIR__ . '/vetspire/services/init.php';