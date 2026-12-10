<?php

namespace App\Http\Middleware;

use App\Models\StaffRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Limits admins with a staff role to the sections their role allows. */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        // Role definitions can grant any permission, so only unrestricted admins
        // may manage them, even when a limited role includes system settings.
        abort_if(
            $request->routeIs('admin.staff-roles.*') && $request->user()?->staff_role_id,
            403,
            'Only a full-access admin can manage staff roles.',
        );

        $permission = StaffRole::permissionForRoute($request->route()?->getName());

        if ($permission && ! $request->user()?->hasPermission($permission)) {
            return $request->isMethod('GET')
                ? redirect()->route('admin.dashboard')->with('error', 'Your role does not allow opening that page.')
                : back()->with('error', 'Your role does not allow this.');
        }

        return $next($request);
    }
}
