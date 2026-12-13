<?php

return [

    'mcp' => [
        'enabled' => (bool) env('CONAO_MCP_ENABLED', false),
        'keys_path' => env('CONAO_MCP_KEYS_PATH', database_path('sqlite/passport')),
    ],

];
