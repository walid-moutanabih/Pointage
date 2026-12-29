<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An employee may only read or send their own data. Admins may access everyone's.
 */
class EnsureOwnData
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $requestedIds = array_filter(
            [$request->route('userId'), $request->input('user_id')],
            fn ($id) => $id !== null
        );

        foreach ($requestedIds as $id) {
            if ($user->role !== 'admin' && (string) $id !== (string) $user->id) {
                return response()->json(['message' => 'Accès refusé'], 403);
            }
        }

        return $next($request);
    }
}
