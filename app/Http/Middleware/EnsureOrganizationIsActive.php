<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Must run after Filament's IdentifyTenant.
 */
class EnsureOrganizationIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $organization = Filament::getTenant();

        if ($organization instanceof Organization && ! $organization->isActive()) {
            return response()->view('tenancy.organization-unavailable', [
                'organization' => $organization,
                'otherOrganizations' => Filament::getUserTenants(Filament::auth()->user()),
                'logoutUrl' => Filament::getLogoutUrl(),
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
