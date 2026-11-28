<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Draw;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FamilyRelationship;
use App\Models\WishlistItem;
use App\Services\ParticipantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Render the administrative dashboard with all KPIs, charts, and 20-section navigation.
     */
    public function index(Request $request): View
    {
        $family = $this->resolveActiveFamily($request);
        $user = $request->user();

        $accessibleFamilies = $user->is_super_admin
            ? Family::query()->orderBy('name')->get()
            : $user->families()->orderBy('name')->get();

        $totalMembers = FamilyMember::query()->where('family_id', $family->id)->count();
        $totalRelationships = FamilyRelationship::query()->where('family_id', $family->id)->count();

        $membersByGeneration = FamilyMember::query()
            ->where('family_id', $family->id)
            ->selectRaw('generation_level, count(*) as total')
            ->groupBy('generation_level')
            ->orderBy('generation_level')
            ->pluck('total', 'generation_level')
            ->all();

        $wishlistItemsCount = WishlistItem::query()->where('family_id', $family->id)->count();

        $events = Event::query()
            ->where('family_id', $family->id)
            ->with(['activeDraw'])
            ->withCount('participants')
            ->orderByDesc('celebration_date')
            ->get();

        $activeEventsCount = $events->whereIn('status', ['open', 'ready', 'drawn', 'celebrating'])->count();

        $participants = EventParticipant::query()
            ->where('family_id', $family->id)
            ->get();

        $confirmedParticipantsCount = $participants->where('status', ParticipantService::STATUS_CONFIRMED)->count();
        $pendingParticipantsCount = $participants->where('status', ParticipantService::STATUS_PENDING)->count();
        $revealedCount = $participants->where('status', ParticipantService::STATUS_CONFIRMED)->where('has_revealed', true)->count();
        $unrevealedCount = $participants->where('status', ParticipantService::STATUS_CONFIRMED)->where('has_revealed', false)->count();

        $drawsCompletedCount = Draw::query()
            ->where('family_id', $family->id)
            ->where('status', 'completed')
            ->count();

        $upcomingEvents = $events->filter(fn (Event $e) => $e->celebration_date !== null && $e->celebration_date->isFuture())->values();

        $recentAuditLogs = AuditLog::query()
            ->where('family_id', $family->id)
            ->with('user')
            ->latest('id')
            ->limit(10)
            ->get();

        $totalParticipants = $confirmedParticipantsCount + $pendingParticipantsCount;
        $confirmationRate = $totalParticipants > 0
            ? round(($confirmedParticipantsCount / $totalParticipants) * 100, 1)
            : 0.0;
        $revelationRate = $confirmedParticipantsCount > 0
            ? round(($revealedCount / $confirmedParticipantsCount) * 100, 1)
            : 0.0;

        $kpis = [
            'total_families' => $accessibleFamilies->count(),
            'total_members' => $totalMembers,
            'total_relationships' => $totalRelationships,
            'active_events' => $activeEventsCount,
            'total_events' => $events->count(),
            'confirmed_participants' => $confirmedParticipantsCount,
            'pending_participants' => $pendingParticipantsCount,
            'draws_completed' => $drawsCompletedCount,
            'revelations_completed' => $revealedCount,
            'revelations_pending' => $unrevealedCount,
            'confirmation_rate' => $confirmationRate,
            'revelation_rate' => $revelationRate,
            'wishlist_items' => $wishlistItemsCount,
            'generations' => $membersByGeneration,
        ];

        return view('admin.dashboard', [
            'family' => $family,
            'accessibleFamilies' => $accessibleFamilies,
            'kpis' => $kpis,
            'events' => $events,
            'upcomingEvents' => $upcomingEvents,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }

    /**
     * Switch the administrator's active family tenant.
     */
    public function switchFamily(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'family_id' => ['required', 'integer', 'exists:families,id'],
        ]);

        $familyId = (int) $validated['family_id'];
        $user = $request->user();

        if (! $user->canAccessFamily($familyId)) {
            abort(403, 'No tiene permisos para acceder a la familia seleccionada.');
        }

        $user->update(['current_family_id' => $familyId]);

        return redirect()->back()->with('status', 'Familia activa cambiada correctamente.');
    }
}
