<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Platform host
    |--------------------------------------------------------------------------
    |
    | The host reserved for platform administration (e.g. admin.bodhini.app).
    | Leave empty in local development so every host behaves as today.
    |
    */

    'platform_host' => env('TENANCY_PLATFORM_HOST', ''),

    /*
    |--------------------------------------------------------------------------
    | Tenant base domain
    |--------------------------------------------------------------------------
    |
    | Tenant organizations answer on {slug}.{base} (e.g. vidhya-sadhan.bodhini.app).
    | Leave empty to skip automatic subdomain provisioning on onboard.
    |
    */

    'tenant_base_domain' => env('TENANCY_TENANT_BASE_DOMAIN', ''),

    /*
    |--------------------------------------------------------------------------
    | Enforce host boundaries
    |--------------------------------------------------------------------------
    |
    | When true, a signed-in tenant user on the wrong organization host is
    | redirected, and the platform host is reserved for platform work.
    | Keep false until DNS and SESSION_DOMAIN are ready.
    |
    */

    'enforce_hosts' => (bool) env('TENANCY_ENFORCE_HOSTS', false),

];
