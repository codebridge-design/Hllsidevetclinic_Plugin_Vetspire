<?php
if (!defined('ABSPATH')) {
    exit;
}

class PetsService {
    // Valid gender/sex enum values
    private const VALID_SEX_VALUES = ['FEMALE', 'MALE', 'UNKNOWN'];
    
    // Default gender/sex value
    private const DEFAULT_SEX = 'UNKNOWN';

    public static function pets_filtered($filters = null, $limit = null, $offset = null, $updatedAtStart = null, $updatedAtEnd = null) {
        $query = <<<'GRAPHQL'
            query GetPatients(
              $filters: PatientFilters,
              $limit: Int,
              $offset: Int,
              $updatedAtEnd: NaiveDateTime,
              $updatedAtStart: NaiveDateTime
            ) {
              patients(
                filters: $filters,
                limit: $limit,
                offset: $offset,
                updatedAtEnd: $updatedAtEnd,
                updatedAtStart: $updatedAtStart
              ) {
                id
                name
                species
                breed
                clientId
              }
            }
        GRAPHQL;

        $variables = [];
        
        if ($filters !== null) {
            $variables['filters'] = $filters;
        }
        if ($limit !== null) {
            $variables['limit'] = $limit;
        }
        if ($offset !== null) {
            $variables['offset'] = $offset;
        }
        if ($updatedAtStart !== null) {
            $variables['updatedAtStart'] = $updatedAtStart;
        }
        if ($updatedAtEnd !== null) {
            $variables['updatedAtEnd'] = $updatedAtEnd;
        }

        $data = vetspire_request($query, $variables);

        if (is_wp_error($data)) {
            return $data;
        }

        return $data['patients'] ?? [];
    }

    public static function create_pet(
        $clientId,
        $name,
        $species,
        $breed = null,
        $gender = null,
        $weight = null
    ) {
        $query = <<<'GRAPHQL'
        mutation CreatePatient($clientId: ID!, $input: PatientInput!) {
          createPatient(clientId: $clientId, input: $input) {
            id
            name
            species
            breed
            sex
            goalWeight
          }
        }
    GRAPHQL;

        $input = [
            'name'    => $name,
            'species' => $species,
        ];

        if ($breed !== null) {
            $input['breed'] = $breed;
        }

        // Validate and set gender/sex
        if ($gender !== null && in_array(strtoupper($gender), self::VALID_SEX_VALUES, true)) {
            $input['sex'] = strtoupper($gender);
        } else {
            // Default to UNKNOWN if not provided or invalid
            $input['sex'] = self::DEFAULT_SEX;
        }

        if ($weight !== null) {
            $input['goalWeight'] = (float) $weight;
        }

        $variables = [
            'clientId' => $clientId,
            'input'    => $input,
        ];

        $data = vetspire_request($query, $variables);

        if (is_wp_error($data)) {
            return $data;
        }

        return $data['createPatient'] ?? null;
    }

}