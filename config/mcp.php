<?php

return [

    'redirect_domains' => [
        '*',
    ],

    'custom_schemes' => [
        'claude',
        'cursor',
        'vscode',
    ],

    'authorization_server' => null,

    'tool_search' => [
        'max_tool_calls' => 10,
        'max_output_bytes' => 65_536,
    ],

    'clients' => [],

];
