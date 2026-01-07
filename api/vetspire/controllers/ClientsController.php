<?php
if (!defined('ABSPATH')) {
    exit;
}

class ClientsController {
    /**
     * Mask phone number to show only last 4 digits
     * Format: (***) *** 1234
     */
    private static function mask_phone($phone) {
        if (!$phone) {
            return '';
        }
        
        // Extract digits only
        $digits = preg_replace('/\D/', '', $phone);
        
        // If we have at least 4 digits, show last 4
        if (strlen($digits) >= 4) {
            $last4 = substr($digits, -4);
            return '(***) *** ' . $last4;
        }
        
        // If less than 4 digits, mask all
        return '(***) *** ****';
    }
    
    /**
     * Mask phone numbers in client data
     */
    private static function mask_client_phone($client) {
        if (isset($client['preferredPhoneNumber'])) {
            $phone = is_array($client['preferredPhoneNumber']) 
                ? ($client['preferredPhoneNumber']['value'] ?? '') 
                : $client['preferredPhoneNumber'];
            $client['preferredPhoneNumber'] = [
                'value' => self::mask_phone($phone),
                'masked' => true,
            ];
        }
        
        if (isset($client['phoneNumbers']) && is_array($client['phoneNumbers'])) {
            $client['phoneNumbers'] = array_map(function($phone) {
                $value = is_array($phone) ? ($phone['value'] ?? '') : $phone;
                return [
                    'value' => self::mask_phone($value),
                    'masked' => true,
                ];
            }, $client['phoneNumbers']);
        }
        
        return $client;
    }
    
    public static function query_clients(WP_REST_Request $request) {
        $body = $request->get_json_params();
        
        // Extract filters (required for now)
        $filters = isset($body['filters']) ? $body['filters'] : null;
        
        if (!$filters || !is_array($filters)) {
            return vetspire_format_error_response('Filters object is required', 400);
        }
        
        // Validate email if provided in filters
        if (isset($filters['email'])) {
            $email = sanitize_email($filters['email']);
            if (!$email || !vetspire_validate_email($email)) {
                return vetspire_format_error_response('Valid email is required in filters', 400);
            }
            $filters['email'] = $email;
        }
        
        // Extract optional parameters (for future use)
        $insertedAtStart = isset($body['insertedAtStart']) ? sanitize_text_field($body['insertedAtStart']) : null;
        $insertedAtEnd = isset($body['insertedAtEnd']) ? sanitize_text_field($body['insertedAtEnd']) : null;
        $updatedAtStart = isset($body['updatedAtStart']) ? sanitize_text_field($body['updatedAtStart']) : null;
        $updatedAtEnd = isset($body['updatedAtEnd']) ? sanitize_text_field($body['updatedAtEnd']) : null;
        $limit = isset($body['limit']) ? (int)$body['limit'] : null;
        $offset = isset($body['offset']) ? (int)$body['offset'] : null;
        $sortBy = isset($body['sortBy']) ? sanitize_text_field($body['sortBy']) : null;
        
        $clients = ClientsService::get_clients_with_filters(
            $filters,
            $insertedAtStart,
            $insertedAtEnd,
            $updatedAtStart,
            $updatedAtEnd,
            $limit,
            $offset,
            $sortBy
        );
        
        if (is_wp_error($clients)) {
            return vetspire_format_error_response($clients);
        }
        
        // Mask phone numbers in response
        $masked_clients = array_map([self::class, 'mask_client_phone'], $clients);
        
        return new WP_REST_Response($masked_clients, 200);
    }

    public static function create_client(WP_REST_Request $request) {
        $first_name = sanitize_text_field($request->get_param('first_name'));
        $last_name = sanitize_text_field($request->get_param('last_name'));
        $email = sanitize_email($request->get_param('email'));
        $phone = sanitize_text_field($request->get_param('phone'));
        $address = $request->get_param('address');

        // Validation
        if (!$first_name || !$last_name || !$email || !$phone) {
            return vetspire_format_error_response('Missing required fields: first_name, last_name, email, and phone are required', 400);
        }

        if (!vetspire_validate_email($email)) {
            return vetspire_format_error_response('Invalid email format', 400);
        }

        // Validate and normalize phone number
        $normalized_phone = vetspire_validate_and_normalize_phone($phone);
        if ($normalized_phone === false) {
            return vetspire_format_error_response('Invalid phone number format', 400);
        }

        // Prepare phone number structure
        $phoneNumbers = [['value' => $normalized_phone]];

        $client = ClientsService::create_client($first_name, $last_name, $email, $normalized_phone, $phoneNumbers, $address);

        if (is_wp_error($client)) {
            return vetspire_format_error_response($client);
        }

        if (!$client) {
            return vetspire_format_error_response('Failed to create client', 500);
        }

        return new WP_REST_Response($client, 201);
    }

    public static function update_client(WP_REST_Request $request) {
        $client_id = sanitize_text_field($request->get_param('id'));
        
        if (!$client_id) {
            return vetspire_format_error_response('Client ID is required', 400);
        }

        // Get current client to enrich existing data
        $current_client = ClientsService::get_client($client_id);
        
        if (is_wp_error($current_client)) {
            return vetspire_format_error_response($current_client);
        }

        if (!$current_client) {
            return vetspire_format_error_response('Client not found', 404);
        }

        // Get optional parameters
        $first_name = $request->get_param('first_name') ? sanitize_text_field($request->get_param('first_name')) : null;
        $last_name = $request->get_param('last_name') ? sanitize_text_field($request->get_param('last_name')) : null;
        $email = $request->get_param('email') ? sanitize_email($request->get_param('email')) : null;
        $phone = $request->get_param('phone') ? sanitize_text_field($request->get_param('phone')) : null;
        $address = $request->get_param('address');

        // Validate email if provided
        if ($email && !vetspire_validate_email($email)) {
            return vetspire_format_error_response('Invalid email format', 400);
        }

        // Prepare input object
        $input = [];

        // Set givenName (use provided or keep existing)
        if ($first_name !== null) {
            $input['givenName'] = trim($first_name);
        } elseif (isset($current_client['givenName'])) {
            $input['givenName'] = $current_client['givenName'];
        }

        // Set familyName (use provided or keep existing)
        if ($last_name !== null) {
            $input['familyName'] = trim($last_name);
        } elseif (isset($current_client['familyName'])) {
            $input['familyName'] = $current_client['familyName'];
        }

        // Set email (use provided or keep existing)
        if ($email !== null) {
            $input['email'] = $email;
        } elseif (isset($current_client['email'])) {
            $input['email'] = $current_client['email'];
        }

        // Handle phone numbers
        if ($phone !== null) {
            // Validate and normalize phone number
            $normalized_phone = vetspire_validate_and_normalize_phone($phone);
            if ($normalized_phone === false) {
                return vetspire_format_error_response('Invalid phone number format', 400);
            }

            // Set new preferred phone number (as string, not object)
            $input['preferredPhoneNumber'] = $normalized_phone;

            // Build phoneNumbers array: new phone + existing phones (excluding the new one)
            $phoneNumbers = [['value' => $normalized_phone]];
            
            if (isset($current_client['phoneNumbers']) && is_array($current_client['phoneNumbers'])) {
                foreach ($current_client['phoneNumbers'] as $existingPhone) {
                    $existingValue = is_array($existingPhone) ? ($existingPhone['value'] ?? '') : $existingPhone;
                    // Normalize existing phone for comparison
                    $normalized_existing = vetspire_validate_and_normalize_phone($existingValue);
                    // Add existing phone if it's different from the new one
                    if ($normalized_existing && $normalized_existing !== $normalized_phone) {
                        $phoneNumbers[] = ['value' => $normalized_existing];
                    }
                }
            }
            
            $input['phoneNumbers'] = $phoneNumbers;
        } elseif (isset($current_client['phoneNumbers']) && is_array($current_client['phoneNumbers'])) {
            // Keep existing phone numbers if phone is not provided
            $input['phoneNumbers'] = $current_client['phoneNumbers'];
            if (isset($current_client['preferredPhoneNumber'])) {
                // Extract value from preferredPhoneNumber if it's an object
                $preferredValue = is_array($current_client['preferredPhoneNumber']) 
                    ? ($current_client['preferredPhoneNumber']['value'] ?? '') 
                    : $current_client['preferredPhoneNumber'];
                $input['preferredPhoneNumber'] = $preferredValue;
            }
        }

        // Handle address
        if ($address !== null) {
            $input['addresses'] = [$address];
        } elseif (isset($current_client['addresses']) && is_array($current_client['addresses'])) {
            $input['addresses'] = $current_client['addresses'];
        }

        $client = ClientsService::update_client($client_id, $input);

        if (is_wp_error($client)) {
            return vetspire_format_error_response($client);
        }

        if (!$client) {
            return vetspire_format_error_response('Failed to update client', 500);
        }

        return new WP_REST_Response($client, 200);
    }
}

