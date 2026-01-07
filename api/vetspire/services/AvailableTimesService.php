<?php
if (!defined('ABSPATH')) {
    exit;
}

class AvailableTimesService {
    public static function get_available_times($locationId, $appointmentTypeId, $date, $numberOfPets = null, $firstAvailable = null) {
        $query = <<<'GRAPHQL'
            query GetAvailableTimes(
              $appointmentTypeId: ID!,
              $locationId: ID!,
              $date: Date!,
              $numberOfPets: Int,
              $firstAvailable: Boolean
            ) {
              availableTimes(
                appointmentTypeId: $appointmentTypeId,
                locationId: $locationId,
                date: $date,
                numberOfPets: $numberOfPets,
                firstAvailable: $firstAvailable
              ) {
                id
                date
                time
                providerId
                scheduleId
                provider {
                  id
                  name
                }
              }
            }
        GRAPHQL;

        $variables = [
            'appointmentTypeId' => $appointmentTypeId,
            'locationId'        => $locationId,
            'date'              => $date,
        ];

        if ($numberOfPets !== null) {
            $variables['numberOfPets'] = $numberOfPets;
        }

        if ($firstAvailable !== null) {
            $variables['firstAvailable'] = $firstAvailable;
        }

        $result = vetspire_request($query, $variables);

        if (is_wp_error($result)) {
            return $result;
        }

        // Return availableTimes array directly
        return $result['availableTimes'] ?? [];
    }

    public static function filter_slots_by_provider(array $slots, $providerId) {
        return array_values(array_filter($slots, function($slot) use ($providerId) {
            return isset($slot['providerId']) && (string)$slot['providerId'] === (string)$providerId;
        }));
    }
}

