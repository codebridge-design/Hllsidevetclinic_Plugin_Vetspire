<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentsController {
    public static function create_appointment(WP_REST_Request $request) {
        $location_id = sanitize_text_field($request->get_param('location_id'));
        $appointment_type_id = sanitize_text_field($request->get_param('appointment_type_id'));
        $slot_date = sanitize_text_field($request->get_param('date'));
        $slot = $request->get_param('slot');
        $duration = intval($request->get_param('duration'));
        $client_data = $request->get_param('client');
        $is_new_client_param = $request->get_param('is_new_client');
        $is_new_client = $is_new_client_param === true || $is_new_client_param === 'true' || $is_new_client_param === 1 || $is_new_client_param === '1';
        $phone_changed_param = $request->get_param('phone_changed');
        $phone_changed = $phone_changed_param === true || $phone_changed_param === 'true' || $phone_changed_param === 1 || $phone_changed_param === '1';
        $pet_data = $request->get_param('pet');
        $new_pet_data = $request->get_param('new_pet');
        $is_new_pet_param = $request->get_param('is_new_pet');
        $is_new_pet = $is_new_pet_param === true || $is_new_pet_param === 'true' || $is_new_pet_param === 1 || $is_new_pet_param === '1';
        $notes = sanitize_textarea_field($request->get_param('notes'));
        $provider_id = sanitize_text_field($request->get_param('provider_id'));

        // Validation
        if (!$location_id || !$appointment_type_id || !$client_data) {
            return vetspire_format_error_response('Missing required fields: location_id, appointment_type_id, and client are required', 400);
        }

        // Validate client data
        if (!isset($client_data['firstName']) || !isset($client_data['lastName']) || !isset($client_data['email']) || !isset($client_data['phone'])) {
            return vetspire_format_error_response('Client data is incomplete: firstName, lastName, email, and phone are required', 400);
        }

        // Validate email format
        $client_email = sanitize_email($client_data['email']);
        if (!$client_email || !vetspire_validate_email($client_email)) {
            return vetspire_format_error_response('Invalid email format', 400);
        }

        // Validate and normalize phone number
        $client_phone = sanitize_text_field($client_data['phone']);
        
        // Check if phone is in masked format - if so, we'll handle it differently
        $is_masked = preg_match('/^\(\*\*\*\) \*\*\* \d{4}$/', $client_phone);
        if (!$slot || !is_array($slot)) {
            return vetspire_format_error_response('Slot data is required', 400);
        }

        $slot_time = isset($slot['time']) ? sanitize_text_field($slot['time']) : null;

        if (!$slot_date) {
            return vetspire_format_error_response('Slot date is required', 400);
        }

        if (!$slot_time) {
            return vetspire_format_error_response('Slot time is required', 400);
        }

        // Validate date format
        if (!vetspire_validate_date($slot_date)) {
            return vetspire_format_error_response('Invalid slot date format. Expected YYYY-MM-DD', 400);
        }

        // Validate time format (HH:MM or HH:MM:SS)
        if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](:([0-5][0-9]))?$/', $slot_time)) {
            return vetspire_format_error_response('Invalid slot time format. Expected HH:MM or HH:MM:SS', 400);
        }

        // Normalize time to HH:MM:SS format
        $time_parts = explode(':', $slot_time);
        if (count($time_parts) === 2) {
            $slot_time = $slot_time . ':00';
        }

        // Get location timezone
        $location = LocationsService::get_location($location_id);
        if (is_wp_error($location)) {
            return vetspire_format_error_response($location);
        }
        if (!$location || !isset($location['timezone'])) {
            return vetspire_format_error_response('Location not found or timezone not available', 404);
        }
        $location_timezone = $location['timezone'];

        // Create start DateTime in location timezone, then convert to UTC (ISO8601 format with Z)
        try {
            // Create DateTime from date and time in location timezone
            $datetime_string = $slot_date . 'T' . $slot_time;
            $datetime = new DateTime($datetime_string, new DateTimeZone($location_timezone));

            // Convert to UTC
            $datetime->setTimezone(new DateTimeZone('UTC'));

            // Format as ISO8601 with UTC timezone (Z)
            $start_datetime = $datetime->format('Y-m-d\TH:i:s\Z');
        } catch (Exception $e) {
            return vetspire_format_error_response('Invalid date/time combination: ' . $e->getMessage(), 400);
        }
        
        // For new clients, we always need a full phone number (not masked)
        // For existing clients, masked phone means we should keep existing phone
        $normalized_phone = null;
        if (!$is_masked) {
            $normalized_phone = vetspire_validate_and_normalize_phone($client_phone);
            if ($normalized_phone === false) {
                return vetspire_format_error_response('Invalid phone number format', 400);
            }
        }

        // Handle client creation/update
        $client_id = isset($client_data['id']) ? sanitize_text_field($client_data['id']) : null;
        
        if ($is_new_client || !$client_id) {
            // Create new client
            // For new clients, we must have a valid (non-masked) phone number
            if ($is_masked || !$normalized_phone) {
                return vetspire_format_error_response('Full phone number is required for new clients', 400);
            }
            
            $first_name = sanitize_text_field($client_data['firstName']);
            $last_name = sanitize_text_field($client_data['lastName']);
            
            // Prepare phone number structure
            $phoneNumbers = [['value' => $normalized_phone]];
            
            $created_client = ClientsService::create_client(
                $first_name,
                $last_name,
                $client_email,
                $normalized_phone, // This is a string, as required by GraphQL API
                $phoneNumbers,
                null // address can be added later if needed
            );
            
            if (is_wp_error($created_client)) {
                return vetspire_format_error_response($created_client);
            }
            
            if (!$created_client || !isset($created_client['id'])) {
                return vetspire_format_error_response('Failed to create client', 500);
            }
            
            $client_id = $created_client['id'];
        } else {
            // Verify existing client exists
            $existing_client = ClientsService::get_client($client_id);
            
            if (is_wp_error($existing_client)) {
                return vetspire_format_error_response($existing_client);
            }
            
            if (!$existing_client) {
                return vetspire_format_error_response('Client not found', 404);
            }
            
            // Check if client data has changed and update if needed
            $has_changed = false;
            $update_data = [];
            
            $first_name = sanitize_text_field($client_data['firstName']);
            $last_name = sanitize_text_field($client_data['lastName']);
            
            if ($first_name !== ($existing_client['givenName'] ?? '')) {
                $update_data['givenName'] = $first_name;
                $has_changed = true;
            }
            
            if ($last_name !== ($existing_client['familyName'] ?? '')) {
                $update_data['familyName'] = $last_name;
                $has_changed = true;
            }
            
            if ($client_email !== ($existing_client['email'] ?? '')) {
                $update_data['email'] = $client_email;
                $has_changed = true;
            }
            
            // Check phone number - only update if phone_changed flag is true
            if ($phone_changed && !$is_masked) {
                // Get normalized phone if not already set (for masked phones, we skip update)
                if ($normalized_phone === null) {
                    $normalized_phone = vetspire_validate_and_normalize_phone($client_phone);
                    if ($normalized_phone === false) {
                        return vetspire_format_error_response('Invalid phone number format', 400);
                    }
                }
                
                $existing_phone = '';
                if (isset($existing_client['preferredPhoneNumber'])) {
                    $existing_phone_raw = is_array($existing_client['preferredPhoneNumber']) 
                        ? ($existing_client['preferredPhoneNumber']['value'] ?? '') 
                        : $existing_client['preferredPhoneNumber'];
                    // Normalize existing phone for comparison
                    $existing_phone = vetspire_validate_and_normalize_phone($existing_phone_raw);
                    if ($existing_phone === false) {
                        $existing_phone = $existing_phone_raw; // Fallback to raw value if normalization fails
                    }
                }
                
                // Only update if the normalized phone is different
                if ($normalized_phone !== $existing_phone) {
                    $update_data['preferredPhoneNumber'] = $normalized_phone;
                    
                    // Build phoneNumbers array: preserve existing numbers, add new one only if it doesn't exist
                    $phoneNumbers = [];
                    $phone_exists = false;
                    
                    // Check existing phone numbers
                    if (isset($existing_client['phoneNumbers']) && is_array($existing_client['phoneNumbers'])) {
                        foreach ($existing_client['phoneNumbers'] as $existingPhone) {
                            $existingValue = is_array($existingPhone) ? ($existingPhone['value'] ?? '') : $existingPhone;
                            $normalized_existing = vetspire_validate_and_normalize_phone($existingValue);
                            if ($normalized_existing === false) {
                                $normalized_existing = $existingValue;
                            }
                            
                            // Check if this existing phone matches the new one
                            if ($normalized_existing === $normalized_phone) {
                                $phone_exists = true;
                            }
                            
                            // Add existing phone to array (we'll add the new one separately if needed)
                            if ($normalized_existing) {
                                $phoneNumbers[] = ['value' => $normalized_existing];
                            }
                        }
                    }
                    
                    // Add new phone only if it doesn't already exist
                    if (!$phone_exists) {
                        // Put new phone as first (preferred)
                        array_unshift($phoneNumbers, ['value' => $normalized_phone]);
                    } else {
                        // If phone exists, make sure it's the preferred one
                        // Remove it from array and add as first
                        $phoneNumbers = array_filter($phoneNumbers, function($phone) use ($normalized_phone) {
                            $value = is_array($phone) ? ($phone['value'] ?? '') : $phone;
                            $normalized = vetspire_validate_and_normalize_phone($value);
                            if ($normalized === false) {
                                $normalized = $value;
                            }
                            return $normalized !== $normalized_phone;
                        });
                        array_unshift($phoneNumbers, ['value' => $normalized_phone]);
                        $phoneNumbers = array_values($phoneNumbers); // Re-index array
                    }
                    
                    $update_data['phoneNumbers'] = $phoneNumbers;
                    $has_changed = true;
                }
            } else {
                // If phone_changed is false, preserve existing preferredPhoneNumber and phoneNumbers
                if (isset($existing_client['preferredPhoneNumber'])) {
                    $existing_preferred = is_array($existing_client['preferredPhoneNumber']) 
                        ? ($existing_client['preferredPhoneNumber']['value'] ?? '') 
                        : $existing_client['preferredPhoneNumber'];
                    if ($existing_preferred) {
                        $update_data['preferredPhoneNumber'] = $existing_preferred;
                    }
                }
                
                if (isset($existing_client['phoneNumbers']) && is_array($existing_client['phoneNumbers'])) {
                    $update_data['phoneNumbers'] = $existing_client['phoneNumbers'];
                }
            }
            
            // Update client if there are changes
            if ($has_changed) {
                $updated_client = ClientsService::update_client($client_id, $update_data);
                
                if (is_wp_error($updated_client)) {
                    return vetspire_format_error_response($updated_client);
                }
                
                if (!$updated_client) {
                    return vetspire_format_error_response('Failed to update client', 500);
                }
            }
        }

        // Handle pet creation/selection
        $pet_ids = [];
        
        if ($is_new_pet) {
            // Create new pet
            if (!$new_pet_data || !isset($new_pet_data['name']) || !isset($new_pet_data['species'])) {
                return vetspire_format_error_response('New pet data is incomplete: name and species are required', 400);
            }
            
            $pet_name = sanitize_text_field($new_pet_data['name']);
            $pet_species = sanitize_text_field($new_pet_data['species']);
            $pet_breed = isset($new_pet_data['breed']) ? sanitize_text_field($new_pet_data['breed']) : null;
            $pet_gender = isset($new_pet_data['gender']) ? sanitize_text_field($new_pet_data['gender']) : null;
            $pet_weight = isset($new_pet_data['weight']) ? (float)$new_pet_data['weight'] : null;
            
            $created_pet = PetsService::create_pet(
                $client_id,
                $pet_name,
                $pet_species,
                $pet_breed,
                $pet_gender,
                $pet_weight
            );
            
            if (is_wp_error($created_pet)) {
                return vetspire_format_error_response($created_pet);
            }
            
            if (!$created_pet || !isset($created_pet['id'])) {
                return vetspire_format_error_response('Failed to create pet', 500);
            }
            
            $pet_ids = [$created_pet['id']];
        } else {
            // Use existing pet
            if (!$pet_data || !isset($pet_data['id'])) {
                return vetspire_format_error_response('Pet ID is required for existing pet', 400);
            }
            
            $pet_id = sanitize_text_field($pet_data['id']);
            $pet_ids = [$pet_id];
        }

        if (empty($pet_ids)) {
            return vetspire_format_error_response('Pet ID is required', 400);
        }

        // Use first pet ID as patientId (AppointmentInput uses single patientId, not array)
        $patient_id = $pet_ids[0];

        // Create appointment using AppointmentInput
        // scheduleId = slotId (the slot ID from available times)
        $appointment = AppointmentsService::create_appointment(
            $location_id,
            $appointment_type_id,
            $patient_id, // patientId (first pet)
            $start_datetime, // start DateTime in UTC (ISO8601 with Z)
            $duration,
            $notes,
            $provider_id
        );

        if (is_wp_error($appointment)) {
            return vetspire_format_error_response($appointment);
        }

        if (!$appointment) {
            return vetspire_format_error_response('Failed to create appointment', 500);
        }

        return new WP_REST_Response($appointment, 201);
    }

    public static function get_appointment(WP_REST_Request $request) {
        $id = sanitize_text_field($request->get_param('id'));

        if (!$id) {
            return vetspire_format_error_response('Appointment ID is required', 400);
        }

        $appointment = AppointmentsService::get_appointment($id);

        if (is_wp_error($appointment)) {
            return vetspire_format_error_response($appointment);
        }

        if (!$appointment) {
            return vetspire_format_error_response('Appointment not found', 404);
        }

        return new WP_REST_Response($appointment, 200);
    }
}

