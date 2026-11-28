<?php

namespace App\Http\Middleware;

use App\Models\Family;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFamilyTenantAccess
{
    /**
     * Ensure the authenticated administrator belongs to the active family tenant
     * and that any route-bound models belong to the same authorized family.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401, 'Debe iniciar sesión para acceder a esta sección.');
        }

        if ($user->current_family_id === null) {
            $firstFamily = $user->families()->first() ?? ($user->is_super_admin ? Family::query()->first() : null);

            if ($firstFamily !== null) {
                $user->update(['current_family_id' => $firstFamily->id]);
            }
        }

        $routeFamily = $request->route('family');
        $targetFamilyId = null;

        if ($routeFamily instanceof Family) {
            $targetFamilyId = $routeFamily->id;
        } elseif (is_numeric($routeFamily)) {
            $targetFamilyId = (int) $routeFamily;
        } else {
            $targetFamilyId = $user->current_family_id;
        }

        if ($targetFamilyId !== null && ! $user->canAccessFamily($targetFamilyId)) {
            abort(403, 'No tiene permisos para acceder a los datos de esta familia.');
        }

        // Verify all route-bound domain models belong to an authorized family and match tenant context
        foreach ($request->route()?->parameters() ?? [] as $param) {
            if ($param instanceof Model && isset($param->family_id)) {
                $modelFamilyId = (int) $param->family_id;

                if (! $user->canAccessFamily($modelFamilyId)) {
                    abort(403, 'Acceso denegado: este recurso pertenece a otra familia.');
                }

                if ($targetFamilyId !== null && $modelFamilyId !== (int) $targetFamilyId) {
                    abort(403, 'Violación de aislamiento multi-familia: el recurso no pertenece a la familia activa.');
                }
            }
        }

        if ($targetFamilyId !== null) {
            $family = $routeFamily instanceof Family ? $routeFamily : Family::find($targetFamilyId);
            if ($family !== null) {
                $request->attributes->set('current_family', $family);
            }
        }

        return $next($request);
    }
}
