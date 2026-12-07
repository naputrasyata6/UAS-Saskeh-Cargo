<?php

return [
    'brand' => [
        'name' => 'SASKEH CARGO',
        'tagline' => 'Your Cargo, Our Priority',
        'support_email' => 'operations@saskehcargo.com',
        'support_phone' => '+62 21 5088 9400',
    ],

    'delay' => [
        // Minimum hours past expected_arrival to flag shipment as delayed (0 = any ETA > expected_arrival)
        'threshold_hours' => (int) env('SASKEH_DELAY_THRESHOLD_HOURS', 0),
        // Severity tiers in hours
        'low_max_hours' => (int) env('SASKEH_DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (int) env('SASKEH_DELAY_MEDIUM_MAX_HOURS', 24),
    ],

    'lifecycle' => [
        'core_flow' => ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'],
        'all_statuses' => [
            'CREATED',
            'BOOKED',
            'PICKED_UP',
            'IN_TRANSIT',
            'DELIVERED',
            'DELAYED',
            'EXCEPTION',
            'CANCELLED',
        ],
        'terminal_statuses' => ['DELIVERED', 'CANCELLED'],
        'transitions' => [
            'CREATED' => ['BOOKED', 'CANCELLED'],
            'BOOKED' => ['PICKED_UP', 'CANCELLED'],
            'PICKED_UP' => ['IN_TRANSIT', 'DELAYED', 'EXCEPTION'],
            'IN_TRANSIT' => ['IN_TRANSIT', 'DELIVERED', 'DELAYED', 'EXCEPTION'],
            'DELAYED' => ['DELAYED', 'IN_TRANSIT', 'DELIVERED', 'EXCEPTION'],
            'EXCEPTION' => ['IN_TRANSIT', 'DELAYED', 'DELIVERED', 'CANCELLED'],
            'DELIVERED' => [],
            'CANCELLED' => [],
        ],
    ],

    'exception_types' => [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ],
];
