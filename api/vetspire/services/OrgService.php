<?php
if (!defined('ABSPATH')) {
    exit;
}

class OrgService {
    public static function get_org() {
        $query = <<<'GRAPHQL'
            query GetOrg {
              org {
                id
                name
              }
            }
        GRAPHQL;

        $data = vetspire_request($query);

        if (is_wp_error($data)) {
            return $data;
        }

        return $data['org'] ?? null;
    }
}

