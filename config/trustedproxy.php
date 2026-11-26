<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Some hosts, including alwaysdata, end HTTPS at a front-end reverse proxy
    | and reach PHP over plain HTTP. The proxy passes the original scheme and
    | client IP in X-Forwarded-* headers, which Laravel ignores unless that
    | proxy is trusted. Without trust, links and redirects use http://.
    |
    | Leave TRUSTED_PROXIES unset locally. Use "*" only on a host whose proxy
    | replaces any X-Forwarded-* headers sent by visitors; otherwise list the
    | proxy IP addresses or CIDR ranges, separated by commas.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
