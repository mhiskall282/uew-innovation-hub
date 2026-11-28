<?php

/*
|--------------------------------------------------------------------------
| Trusted proxies
|--------------------------------------------------------------------------
| Behind Render, Vercel or any load balancer set TRUSTED_PROXIES=* (or a
| comma-separated list of proxy IPs/CIDRs) so client IPs (rate limits, the
| audit log) and HTTPS detection are correct. Read by Laravel's TrustProxies
| middleware through config(), so it keeps working after `config:cache`.
| Leave empty when the app is reachable directly: trusting X-Forwarded-For
| from the open internet would let clients spoof their IP.
*/

return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
