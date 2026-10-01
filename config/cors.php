<?php

/**
 * CORS equivalente ao SecurityConfig.do Spring Boot:
 *   allowedOrigins: http://localhost:5173, http://localhost:5174, http://localhost:3000
 *   allowedMethods: GET, POST, PUT, PATCH, DELETE, OPTIONS
 *   allowedHeaders: Authorization, Content-Type, Accept, X-Requested-With, Cookie
 *   exposedHeaders: Set-Cookie, Authorization
 *   allowCredentials: true
 *   maxAge: 3600
 *
 * Importante: as rotas NÃO usam o prefixo /api (caminhos idênticos ao Spring),
 * por isso `paths` é `['*']` — o padrão do framework (`api/*`) não se aplicaria.
 *
 * Com `supports_credentials = true`, os navegadores rejeitam `allowed_origins`
 * igual a `*`; portanto as origens precisam ser explícitas.
 */
$origens = env(
    'CORS_ALLOWED_ORIGINS',
    'http://localhost:5173,http://localhost:5174,http://localhost:3000'
);

return [
    'paths' => ['*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) $origens)
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Authorization',
        'Content-Type',
        'Accept',
        'X-Requested-With',
        'Cookie',
    ],

    'exposed_headers' => ['Set-Cookie', 'Authorization'],

    'max_age' => 3600,

    'supports_credentials' => true,
];
