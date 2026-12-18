<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bridges Filament's tenant into CurrentOrganization, which feeds OrganizationScope
 * and the spatie permission team.
 */
class SetCurrentOrganization
{
    public function __construct(private readonly CurrentOrganization $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $organization = Filament::getTenant();

        if ($organization instanceof Organization) {
            $this->current->set($organization);
            App::setLocale($organization->locale);

            // Roles and permissions loaded earlier belong to another team (or none).
            $request->user()?->unsetRelation('roles')->unsetRelation('permissions');
        }

        return $next($request);
    }
}
