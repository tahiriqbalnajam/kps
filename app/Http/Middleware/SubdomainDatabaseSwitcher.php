<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Support\SchoolSubscription;

class SubdomainDatabaseSwitcher
{
    public function handle(Request $request, Closure $next)
    {
        // Skip subdomain switching for super admin and other exempt paths
        if ($request->is('super*')) {
            return $next($request);
        }

        $host = $request->getHost();

        // Hosts that are separate apps, not school tenants (e.g. papermaker.idlbridge.com)
        if ($this->isExcludedHost($host)) {
            return $next($request);
        }

        $subdomain = explode('.', $host)[0];

        try {
            Cache::forget("db_details_{$subdomain}");
            // Cache the database details for 10 minutes
            $details = Cache::remember("db_details_{$subdomain}", 600, function () use ($subdomain) {
                return DB::table('databases')->where('subdomain', $subdomain)->first();
            });

            if ($details) {
                $subscription = SchoolSubscription::fromRow($details);

                if ($subscription->isBlocked()) {
                    return $this->expiredResponse($request, $details, $subscription);
                }

                // Lets the SPA shell (resources/views/index.blade.php) show a renewal banner.
                View::share('subscriptionWarning', $subscription->warning());

                Config::set('database.connections.dynamic', [
                    'driver' => 'mysql',
                    'host' => env('DB_HOST', '127.0.0.1'),
                    'port' => env('DB_PORT', '3306'),
                    'database' => $details->db,
                    'username' => $details->username,
                    'password' => $details->password,
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                    'strict' => true,
                    'engine' => null,
                ]);

                Config::set('database.default', 'dynamic');
                DB::purge('dynamic');
                DB::reconnect('dynamic');

                $response = $next($request);

                // Lets the mobile apps read the state without an extra call.
                if ($response instanceof \Symfony\Component\HttpFoundation\Response) {
                    $response->headers->set('X-Subscription-Status', $subscription->status());
                    if ($subscription->endsAt) {
                        $response->headers->set('X-Subscription-Ends', $subscription->endsAt->toDateString());
                    }
                }

                return $response;
            }

            // ✅ This return was missing — handle when DB record not found
            return response()->view('errors.db_not_found', [], 404);

        } catch (\Throwable $e) {
            // Handle DB connection issues
            return response()->view('errors.db', [], 500);
        }
    }

    /**
     * Response for a school whose subscription (plus grace period) has run out.
     * API callers (incl. the parent/teacher apps on /api/v1) get JSON, browsers get a page.
     */
    protected function expiredResponse(Request $request, object $details, SchoolSubscription $subscription)
    {
        $payload = [
            'success' => false,
            'code' => 'SUBSCRIPTION_EXPIRED',
            'message' => 'This school\'s subscription has expired. Please call '.config('app.support_phone').' to renew.',
            'expired_on' => $subscription->endsAt->toDateString(),
            'support_phone' => config('app.support_phone'),
        ];

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json($payload, 402);
        }

        return response()->view('errors.subscription_expired', [
            'school' => $details->subdomain,
            'expiredOn' => $subscription->endsAt,
        ], 402);
    }

    /**
     * Determine whether the host should bypass tenant database switching.
     */
    protected function isExcludedHost(string $host): bool
    {
        $host = strtolower($host);

        foreach (config('tenancy.excluded_hosts', []) as $excluded) {
            if ($host === strtolower($excluded)) {
                return true;
            }
        }

        return false;
    }
}
