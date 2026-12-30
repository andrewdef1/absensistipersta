<?php

use PowerComponents\LivewirePowerGrid\Components\Exports\OpenSpout\v4\{ExportToCsv, ExportToXLS};
use PowerComponents\LivewirePowerGrid\FilterAttributes\{Boolean, InputText, Number, Select};
use PowerComponents\LivewirePowerGrid\Themes\Bootstrap5;

return [

    'theme' => Bootstrap5::class,

    'cache_ttl' => null,

    'icon_resources' => [
        'paths' => [],
        'allowed' => [],
        'attributes' => ['class' => 'w-5 text-red-600'],
    ],

    'plugins' => [
        'flatpickr' => [
            'locales' => [
                'id_ID' => [
                    'locale' => 'id_ID',
                    'dateFormat' => 'd/m/Y H:i',
                    'enableTime' => true,
                    'time_24hr' => true,
                ],
            ],
        ],

        'select' => [
            'default' => 'tom',
            'tom' => [
                'plugins' => [
                    'clear_button' => [
                        'title' => 'Remove all selected options',
                    ],
                ],
            ],
            'slim' => [
                'settings' => [
                    'alwaysOpen' => false,
                ],
            ],
        ],
    ],

    'filter' => 'inline',

    'filter_attributes' => [
        'input_text' => InputText::class,
        'boolean' => Boolean::class,
        'number' => Number::class,
        'select' => Select::class,
    ],

    'persist_driver' => 'cookies',

    'exportable' => [
        'default' => 'openspout_v4',
        'openspout_v4' => [
            'xlsx' => ExportToXLS::class,
            'csv' => ExportToCsv::class,
        ],
    ],

    'auto_discover_models_paths' => [
        app_path('Models'),
    ],
];
