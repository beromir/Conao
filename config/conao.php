<?php

return [

    'registration' => [
        'enabled' => (bool) env('CONAO_REGISTRATION_ENABLED', true),
    ],

    'mcp' => [
        'enabled' => (bool) env('CONAO_MCP_ENABLED', false),
        'keys_path' => env('CONAO_MCP_KEYS_PATH', database_path('sqlite/passport')),
    ],

];
