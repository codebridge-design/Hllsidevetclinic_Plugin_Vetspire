<?php
if (!defined('ABSPATH')) {
    exit;
}

class AppointmentsService {
    public static function create_appointment(
        $locationId,
        $appointmentTypeId,
        $patientId,
        $start,
        $duration,
        $notes = null,
        $providerId = null,
        $status = 'PENDING',
        $bookedOnline = true
    ) {
        $query = <<<'GRAPHQL'
            mutation CreateAppointment($input: AppointmentInput!) {
              createAppointment(input: $input) {
                id
                start
                location {
                  id
                  name
                }
                type {
                  id
                  name
                }
                patient {
                    id
                    name
                    species
                    client {
                        id
                        name
                    }
                }
                provider {
                  id
                  familyName
                  givenName
                  name
                }
                status
                note
              }
            }
        GRAPHQL;

        // Build AppointmentInput object according to https://developer.vetspire.com/input_object/AppointmentInput/
        $input = [
            'locationId' => $locationId,
            'appointmentTypeId' => $appointmentTypeId,
            'patientId' => $patientId,
            'booked_online' => (bool) $bookedOnline,
            'start' => $start,
            'duration' => $duration,
            'status' => $status,
        ];

        if ($notes) {
            $input['note'] = $notes;
        }

        if ($providerId) {
            $input['providerId'] = $providerId;
        }

        $variables = [
            'input' => $input,
        ];

        $data = vetspire_request($query, $variables);

        if (is_wp_error($data)) {
            return $data;
        }

        return $data['createAppointment'] ?? null;
    }

    public static function get_appointment($appointmentId) {
        $query = <<<'GRAPHQL'
            query GetAppointment($appointmentId: ID!) {
              appointment(id: $appointmentId) {
                id
                date
                time
                location {
                  id
                  name
                  addressFields {
                    line1
                    city
                    state
                    postalCode
                  }
                }
                appointmentType {
                  id
                  name
                  description
                }
                client {
                  id
                  firstName
                  lastName
                  email
                  phone
                }
                pets {
                  id
                  name
                  species
                  breed
                }
                provider {
                  id
                  displayName
                }
                status
                notes
                createdAt
                updatedAt
              }
            }
        GRAPHQL;

        $variables = ['appointmentId' => $appointmentId];
        $data = vetspire_request($query, $variables);

        if (is_wp_error($data)) {
            return $data;
        }

        return $data['appointment'] ?? null;
    }
}

