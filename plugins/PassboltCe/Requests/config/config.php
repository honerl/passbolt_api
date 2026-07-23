<?php
declare(strict_types=1);

return [
    'passbolt' => [
        'plugins' => [
            'requests' => [
                'enabled' => true,
                'settingsVisibility' => [
                    'whiteListPublic' => [
                        'meshCentral.url',
                    ],
                    'whiteList' => [
                        'meshCentral.url',
                    ],
                ],
                'meshCentral' => [
                    'url' => env('MESH_CENTRAL_URL', null),
                ],
            ],
        ],
    ],
];
