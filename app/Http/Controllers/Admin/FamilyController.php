<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Services\AuditService;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FamilyController extends Controller
{
    /**
     * Display all families managed by the administrator.
     */
    public function index(Request $request): View
    {
        $activeFamily = $this->resolveActiveFamily($request);
        $user = $request->user();

        $families = ($user->is_super_admin ? Family::query() : $user->families())
            ->withCount(['members', 'events', 'relationships'])
            ->orderBy('name')
            ->get();

        return view('admin.families', [
            'family' => $activeFamily,
            'families' => $families,
        ]);
    }

    /**
     * Create a new family tenant.
     */
    public function store(
        Request $request,
        MediaService $mediaService,
        AuditService $auditService,
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'currency' => ['nullable', 'string', 'max:10'],
            'logo' => ['nullable', 'image', 'max:8192'],
            'cover' => ['nullable', 'image', 'max:8192'],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'familia';
        $slug = $baseSlug;
        $counter = 1;
        while (Family::withTrashed()->where('slug', $slug)->exists()) {
            $counter++;
            $slug = "{$baseSlug}-{$counter}";
        }

        $family = Family::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'timezone' => $validated['timezone'] ?? 'America/Lima',
            'currency' => $validated['currency'] ?? 'PEN',
            'status' => 'active',
        ]);

        $user = $request->user();
        $user->families()->attach($family->id, ['role' => 'owner']);
        $user->update(['current_family_id' => $family->id]);

        if ($request->hasFile('logo')) {
            $mediaService->uploadFamilyAsset($family, $request->file('logo'), 'logo', $user);
        }

        if ($request->hasFile('cover')) {
            $mediaService->uploadFamilyAsset($family, $request->file('cover'), 'cover', $user);
        }

        $auditService->log(
            action: 'family.created',
            auditable: $family,
            newValues: $family->toArray(),
            familyId: $family->id,
            userId: $user->id,
        );

        return redirect()->route('admin.families')
            ->with('status', "Familia \"{$family->name}\" creada y seleccionada como activa.");
    }

    /**
     * Update an existing family tenant.
     */
    public function update(
        Request $request,
        Family $family,
        MediaService $mediaService,
        AuditService $auditService,
    ): RedirectResponse {
        $user = $request->user();
        if (! $user->canAccessFamily($family)) {
            abort(403, 'No tiene permiso para editar esta familia.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'currency' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'string', 'in:active,inactive,archived'],
            'logo' => ['nullable', 'image', 'max:8192'],
            'cover' => ['nullable', 'image', 'max:8192'],
        ]);

        $oldValues = $family->toArray();

        $family->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? $family->description,
            'timezone' => $validated['timezone'] ?? $family->timezone,
            'currency' => $validated['currency'] ?? $family->currency,
            'status' => $validated['status'] ?? $family->status,
        ]);

        if ($request->hasFile('logo')) {
            $mediaService->uploadFamilyAsset($family, $request->file('logo'), 'logo', $user);
        }

        if ($request->hasFile('cover')) {
            $mediaService->uploadFamilyAsset($family, $request->file('cover'), 'cover', $user);
        }

        $auditService->log(
            action: 'family.updated',
            auditable: $family,
            oldValues: $oldValues,
            newValues: $family->fresh()->toArray(),
            familyId: $family->id,
            userId: $user->id,
        );

        return redirect()->route('admin.families')
            ->with('status', "Datos de \"{$family->name}\" actualizados correctamente.");
    }
}
