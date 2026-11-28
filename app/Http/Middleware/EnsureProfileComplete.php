<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isUser() && ! $user->hasCompleteProfile()) {
            if (! $request->routeIs('profile.setup', 'profile.setup.store', 'logout')) {
                return redirect()
                    ->route('profile.setup')
                    ->with('status', 'Please complete your applicant profile before continuing.');
            }
        }

        return $next($request);
    }
}