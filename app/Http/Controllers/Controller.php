<?php

namespace App\Http\Controllers;

use App\Models\Family;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class Controller
{
    /**
     * Resolve the currently active family tenant for the authenticated administrator.
     */
    protected function resolveActiveFamily(Request $request): Family
    {
        $fromAttribute = $request->attributes->get('current_family');
        if ($fromAttribute instanceof Family) {
            return $fromAttribute;
        }

        $user = $request->user();
        if ($user === null) {
            abort(401, 'Debe iniciar sesión para continuar.');
        }

        if ($user->current_family_id !== null) {
            $family = Family::find($user->current_family_id);
            if ($family !== null && $user->canAccessFamily($family)) {
                return $family;
            }
        }

        $firstFamily = $user->families()->first()
            ?? ($user->is_super_admin ? Family::query()->first() : null);

        if ($firstFamily !== null) {
            $user->update(['current_family_id' => $firstFamily->id]);

            return $firstFamily;
        }

        $defaultFamily = Family::create([
            'name' => 'Familia Valentín Sulca',
            'slug' => 'familia-valentin-sulca-'.Str::lower(Str::random(5)),
            'description' => 'Espacio oficial de organización familiar e intercambios navideños.',
            'timezone' => 'America/Lima',
            'currency' => 'PEN',
            'status' => 'active',
        ]);

        $user->families()->attach($defaultFamily->id, [
            'role' => 'owner',
        ]);
        $user->update(['current_family_id' => $defaultFamily->id]);

        return $defaultFamily;
    }
}
