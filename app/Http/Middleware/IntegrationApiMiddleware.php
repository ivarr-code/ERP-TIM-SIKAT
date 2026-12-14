<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IntegrationApiMiddleware
{
    private const CORS_HEADERS = [
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
        'Access-Control-Allow-Headers' => 'Content-Type, Accept, Authorization, X-Requested-With, X-ERP-API-KEY, Origin',
        'Access-Control-Max-Age' => '86400',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('OPTIONS')) {
            return response('', 204)->withHeaders(self::CORS_HEADERS);
        }

        // Health endpoint stays publicly readable for connection indicator probes
        if (! $request->is('api/integration/health')) {
            $expected = (string) env('ERP_INTEGRATION_KEY', 'megah-abadi-sikat-2026');
            $provided = (string) ($request->header('X-ERP-API-KEY') ?: $request->query('api_key', ''));

            if ($expected !== '' && $provided !== '' && ! hash_equals($expected, $provided)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Invalid X-ERP-API-KEY.',
                ], 401)->withHeaders(self::CORS_HEADERS);
            }
        }

        /** @var Response $response */
        $response = $next($request);

        foreach (self::CORS_HEADERS as $k => $v) {
            $response->headers->set($k, $v);
        }

        return $response;
    }
}
