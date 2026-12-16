<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated IP addresses of a reverse proxy or load balancer in front
    | of the application. Leave empty when Nginx receives requests directly.
    | Laravel's TrustProxies middleware reads this value on every request.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
