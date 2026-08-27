<?php

namespace App\Http\Middleware;

use App\Support\OrganizationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveOrganization
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            OrganizationContext::resolve($user, $request);
        }

        return $next($request);
    }
}
