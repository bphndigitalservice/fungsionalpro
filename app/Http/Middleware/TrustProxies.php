<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as BaseTrustProxies;
use Symfony\Component\HttpFoundation\Request;

class TrustProxies extends BaseTrustProxies
{
    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers = Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;

    /**
     * Get the trusted proxies from cached configuration.
     *
     * @return array<int, string>|string|null
     */
    protected function proxies(): array|string|null
    {
        $trustedProxy = config('app.trusted_proxy');

        if ($trustedProxy === null || $trustedProxy === '') {
            return null;
        }

        if (is_array($trustedProxy)) {
            return array_values(array_filter(array_map('trim', $trustedProxy)));
        }

        $trustedProxy = trim((string) $trustedProxy);

        return match (true) {
            $trustedProxy === '' => null,
            $trustedProxy === '*' => '*',
            default => array_values(array_filter(array_map('trim', explode(',', $trustedProxy)))),
        };
    }
}
