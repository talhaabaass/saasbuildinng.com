<?php

// Only the values we override. Sanctum merges the rest from its own defaults.
return [

    // Admin panel uses personal access tokens (Bearer), not cookie sessions.
    'guard' => ['web'],

    // Minutes until a token expires. null = never.
    'expiration' => env('SANCTUM_EXPIRATION', 60 * 24 * 7),

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),
];
