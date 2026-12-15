<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks every request made by a disabled account.
 *
 * The important case is a teacher whose teacher record was set to
 * "inactive": the account must be signed out of the app, and even if the
 * client ignores the sign-out (or cannot perform one) it must never get data
 * back.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('sanctum')->user();

        if (! $user || ! $user->isDisabled()) {
            return $next($request);
        }

        // Signing in or out must always be possible, even when the request
        // still carries a disabled account's token (a client that has not
        // cleared it yet). The login controller rejects disabled accounts on
        // its own.
        if ($request->is('api/auth/login') || $request->is('api/auth/logout')) {
            return $next($request);
        }

        // Deliberately do NOT delete the access token here: the token is what
        // lets the next request be recognised as this disabled account and
        // rejected again. Deleting it would turn the client into an anonymous
        // caller, which the unprotected data routes cannot distinguish from
        // anyone else.
        return response()->json([
            'success' => false,
            'code' => 'ACCOUNT_DISABLED',
            'message' => 'Your account has been disabled. Please contact the school administrator.',
        ], Response::HTTP_UNAUTHORIZED);
    }
}
