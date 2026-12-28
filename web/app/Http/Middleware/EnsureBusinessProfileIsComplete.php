<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->hasRole('business')) {
            return $next($request);
        }

        $profile = $user->businessProfile;

        $isComplete = $profile
            && filled($profile->business_name)
            && filled($profile->city);

        if (!$isComplete) {
            return redirect()->route('business-profile.edit')
                ->with('warning', 'Please complete your business profile before continuing.');
        }

        return $next($request);
    }
}
