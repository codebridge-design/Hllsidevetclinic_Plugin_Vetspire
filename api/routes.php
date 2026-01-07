<?php
if (!defined('ABSPATH')) {
    exit;
}

// Load controllers
require_once __DIR__ . '/vetspire/controllers/init.php';

add_action('rest_api_init', function () {
    $namespace = 'vetspire/v1';

    // Org
    register_rest_route($namespace, '/org', [
        'methods'             => 'GET',
        'callback'            => [OrgController::class, 'get_org'],
        'permission_callback' => '__return_true',
    ]);

    // Locations
//    register_rest_route($namespace, '/locations', [
//        'methods'             => 'GET',
//        'callback'            => 'vetspire_rest_get_locations',
//        'permission_callback' => '__return_true',
//    ]);

    // Providers
    register_rest_route($namespace, '/providers', [
        'methods'             => 'GET',
        'callback'            => [ProvidersController::class, 'get_providers'],
        'permission_callback' => '__return_true',
        'args'                => [
            'location_id' => [
                'required' => false,
                'type'     => 'string',
            ],
            'include_inactive' => [
                'required' => false,
                'type'     => 'boolean',
                'default'  => false,
            ],
        ],
    ]);

    // Appointment types
    register_rest_route($namespace, '/appointment-types', [
        'methods'             => 'GET',
        'callback'            => [AppointmentTypesController::class, 'get_appointment_types'],
        'permission_callback' => '__return_true',
        'args'                => [
            'include_inactive' => [
                'required' => false,
                'type'     => 'boolean',
                'default'  => false,
            ],
        ],
    ]);

    // Available times (slots)
    register_rest_route($namespace, '/available-times', [
        'methods'             => 'GET',
        'callback'            => [AvailableTimesController::class, 'get_available_times'],
        'permission_callback' => '__return_true',
        'args'                => [
            'location_id' => [
                'required' => true,
                'type'     => 'string',
            ],
            'appointment_type_id' => [
                'required' => true,
                'type'     => 'string',
            ],
            'date' => [
                'required' => true,
                'type'     => 'string',
            ],
            'number_of_pets' => [
                'required' => false,
                'type'     => 'integer',
            ],
            'first_available' => [
                'required' => false,
                'type'     => 'boolean',
            ],
        ],
    ]);

    // Cities
    register_rest_route($namespace, '/cities', [
        'methods'             => 'GET',
        'callback'            => [CitiesController::class, 'get_cities'],
        'permission_callback' => '__return_true',
    ]);

    // Locations by city name
    register_rest_route($namespace, '/locations/by-city', [
        'methods'             => 'GET',
        'callback'            => [LocationsController::class, 'get_locations_by_city'],
        'permission_callback' => '__return_true',
        'args'                => [
            'city_name' => [
                'required' => true,
                'type'     => 'string',
            ],
        ],
    ]);

    // Location by ID
    register_rest_route($namespace, '/locations/(?P<id>[a-zA-Z0-9-]+)', [
        'methods'             => 'GET',
        'callback'            => [LocationsController::class, 'get_location_by_id'],
        'permission_callback' => '__return_true',
        'args'                => [
            'id' => [
                'required' => true,
                'type'     => 'string',
            ],
        ],
    ]);

    // Settings
    register_rest_route($namespace, '/settings', [
        'methods'             => 'GET',
        'callback'            => [SettingsController::class, 'get_settings'],
        'permission_callback' => '__return_true',
    ]);

    // Clients - Query with filters (POST)
    register_rest_route($namespace, '/clients/query', [
        'methods'             => 'POST',
        'callback'            => [ClientsController::class, 'query_clients'],
        'permission_callback' => '__return_true',
    ]);

    // Clients - Get by ID
    // register_rest_route($namespace, '/clients/(?P<id>[a-zA-Z0-9-]+)', [
    //     'methods'             => 'GET',
    //     'callback'            => 'vetspire_rest_get_client',
    //     'permission_callback' => '__return_true',
    //     'args'                => [
    //         'id' => [
    //             'required' => true,
    //             'type'     => 'string',
    //         ],
    //     ],
    // ]);

    // Pets - Search (filtered)
    register_rest_route($namespace, '/pets/search', [
        'methods'             => 'GET',
        'callback'            => [PetsController::class, 'search_pets'],
        'permission_callback' => '__return_true',
        'args'                => [
            'client_id' => [
                'required' => true,
                'type'     => 'string',
            ],
            'limit' => [
                'required' => false,
                'type'     => 'integer',
            ],
            'offset' => [
                'required' => false,
                'type'     => 'integer',
            ],
            'updatedAtStart' => [
                'required' => false,
                'type'     => 'string',
            ],
            'updatedAtEnd' => [
                'required' => false,
                'type'     => 'string',
            ],
        ],
    ]);

    // Pets - Get by ID
    // register_rest_route($namespace, '/pets/(?P<id>[a-zA-Z0-9-]+)', [
    //     'methods'             => 'GET',
    //     'callback'            => [PetsController::class, 'get_pet'],
    //     'permission_callback' => '__return_true',
    //     'args'                => [
    //         'id' => [
    //             'required' => true,
    //             'type'     => 'string',
    //         ],
    //     ],
    // ]);

    // Appointments - Create
    register_rest_route($namespace, '/appointments', [
        'methods'             => 'POST',
        'callback'            => [AppointmentsController::class, 'create_appointment'],
        'permission_callback' => '__return_true',
        'args'                => [
            'location_id' => [
                'required' => true,
                'type'     => 'string',
            ],
            'appointment_type_id' => [
                'required' => true,
                'type'     => 'string',
            ],
            'duration' => [
                'required' => true,
                'type'     => 'integer',
            ],
            'slot' => [
                'required' => true,
                'type'     => 'object',
            ],
            'date' => [
                'required' => true,
                'type'     => 'string',
            ],
            'client' => [
                'required' => true,
                'type'     => 'object',
            ],
            'is_new_client' => [
                'required' => false,
                'type'     => 'boolean',
                'default'  => false,
            ],
            'phone_changed' => [
                'required' => false,
                'type'     => 'boolean',
                'default'  => false,
            ],
            'pet' => [
                'required' => false,
                'type'     => 'object',
            ],
            'new_pet' => [
                'required' => false,
                'type'     => 'object',
            ],
            'is_new_pet' => [
                'required' => false,
                'type'     => 'boolean',
                'default'  => false,
            ],
            'notes' => [
                'required' => false,
                'type'     => 'string',
            ],
            'provider_id' => [
                'required' => false,
                'type'     => 'string',
            ],
        ],
    ]);

    // Appointments - Get by ID
    register_rest_route($namespace, '/appointments/(?P<id>[a-zA-Z0-9-]+)', [
        'methods'             => 'GET',
        'callback'            => [AppointmentsController::class, 'get_appointment'],
        'permission_callback' => '__return_true',
        'args'                => [
            'id' => [
                'required' => true,
                'type'     => 'string',
            ],
        ],
    ]);
});
