<?php
if (!defined('ABSPATH')) {
    exit;
}

class ClientsService {
    public static function get_client($clientId) {
        $query = <<<'GRAPHQL'
            query GetClient($clientId: ID!) {
              client(id: $clientId) {
                id
                name
                email
                familyName
                givenName
                preferredPhoneNumber {
                  value
                }
                phoneNumbers {
                  value
                }
                addresses {
                  line1
                  city
                  state
                  postalCode
                }
                patients {
                  id
                  name
                  species
                  breed
                }
              }
            }
        GRAPHQL;

        $variables = ['clientId' => $clientId];
        $data = vetspire_request($query, $variables);

        if (is_wp_error($data)) {
            return $data;
        }

        return $data['client'] ?? null;
    }

    public static function create_client(
        $givenName,
        $familyName,
        $email,
        $preferredPhoneNumber,
        $phoneNumbers = null,
        $address = null
    ) {
        $query = <<<'GRAPHQL'
            mutation CreateClient($input: ClientInput!) {
              createClient(input: $input) {
                id
                name
                email
                familyName
                givenName
                preferredPhoneNumber {
                  value
                }
                phoneNumbers {
                  value
                }
                addresses {
                  line1
                  city
                  state
                  postalCode
                }
              }
            }
        GRAPHQL;

        $input = [
            'givenName'           => $givenName,
            'familyName'          => $familyName,
            'email'               => $email,
            'preferredPhoneNumber'=> $preferredPhoneNumber,
        ];

        if ($phoneNumbers !== null) {
            $input['phoneNumbers'] = $phoneNumbers;
        }

        if ($address !== null) {
            $input['addresses'] = [$address];
        }

        $variables = [
            'input' => $input,
        ];

        $data = vetspire_request($query, $variables);

        if (is_wp_error($data)) {
            return $data;
        }

        return $data['createClient'] ?? null;
    }

    public static function update_client($clientId, $input) {
        $query = <<<'GRAPHQL'
            mutation UpdateClient($id: ID!, $input: ClientInput!) {
              updateClient(id: $id, input: $input) {
                id
                name
                email
                familyName
                givenName
                preferredPhoneNumber {
                  value
                }
                phoneNumbers {
                  value
                }
                addresses {
                  line1
                  city
                  state
                  postalCode
                }
              }
            }
        GRAPHQL;

        $variables = [
            'id' => $clientId,
            'input' => $input,
        ];

        $data = vetspire_request($query, $variables);

        if (is_wp_error($data)) {
            return $data;
        }

        return $data['updateClient'] ?? null;
    }

    public static function get_clients_with_filters($filters = null, $insertedAtStart = null, $insertedAtEnd = null, $updatedAtStart = null, $updatedAtEnd = null, $limit = null, $offset = null, $sortBy = null) {
        $query = <<<'GRAPHQL'
            query GetClients(
              $filters: ClientFilters,
              $insertedAtEnd: NaiveDateTime,
              $insertedAtStart: NaiveDateTime,
              $limit: Int,
              $offset: Int,
              $sortBy: SortOptions,
              $updatedAtEnd: NaiveDateTime,
              $updatedAtStart: NaiveDateTime
            ) {
              clients(
                filters: $filters,
                insertedAtEnd: $insertedAtEnd,
                insertedAtStart: $insertedAtStart,
                limit: $limit,
                offset: $offset,
                sortBy: $sortBy,
                updatedAtEnd: $updatedAtEnd,
                updatedAtStart: $updatedAtStart
              ) {
                id
                name
                email
                familyName
                givenName
                phoneNumbers {
                    value
                }
                preferredPhoneNumber {
                    value
                }
              }
            }
        GRAPHQL;

        $variables = [];
        if ($filters !== null) {
            $variables['filters'] = $filters;
        }
        if ($insertedAtStart !== null) {
            $variables['insertedAtStart'] = $insertedAtStart;
        }
        if ($insertedAtEnd !== null) {
            $variables['insertedAtEnd'] = $insertedAtEnd;
        }
        if ($updatedAtStart !== null) {
            $variables['updatedAtStart'] = $updatedAtStart;
        }
        if ($updatedAtEnd !== null) {
            $variables['updatedAtEnd'] = $updatedAtEnd;
        }
        if ($limit !== null) {
            $variables['limit'] = $limit;
        }
        if ($offset !== null) {
            $variables['offset'] = $offset;
        }
        if ($sortBy !== null) {
            $variables['sortBy'] = $sortBy;
        }

        $data = vetspire_request($query, $variables);

        if (is_wp_error($data)) {
            return $data;
        }

        $clients = $data['clients'] ?? [];

        // Return clients with all fields (no mapping needed, frontend expects firstName, lastName, etc.)
        return $clients;
    }
}

