<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Draw;
use App\Models\DrawAuditLog;
use App\Models\Event;
use App\Models\EventMedia;
use App\Models\EventNotification;
use App\Models\EventParticipant;
use App\Models\FamilyAccessCode;
use App\Models\FamilyMember;
use App\Models\GiftBudget;
use App\Models\SecretMessage;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\AuditService;
use App\Services\MediaService;
use App\Services\SecretMessageService;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use InvalidArgumentException;

class SettingsController extends Controller
{
    /**
     * Render the multi-tab Platform & Family Configuration Center (covering all 20 menu sections).
     */
    public function index(Request $request, WhatsAppService $whatsAppService): View
    {
        $family = $this->resolveActiveFamily($request);
        $activeTab = (string) $request->query('tab', 'general');

        $events = Event::query()
            ->where('family_id', $family->id)
            ->orderByDesc('celebration_date')
            ->get();

        $accessCodes = FamilyAccessCode::query()
            ->where('family_id', $family->id)
            ->with(['member', 'event', 'participant'])
            ->latest('id')
            ->limit(50)
            ->get();

        $budgets = GiftBudget::query()
            ->where('family_id', $family->id)
            ->with('event')
            ->latest('id')
            ->get();

        $wishlists = Wishlist::query()
            ->where('family_id', $family->id)
            ->with(['member', 'event'])
            ->withCount('items')
            ->latest('id')
            ->get();

        $secretMessages = SecretMessage::query()
            ->where('family_id', $family->id)
            ->with('event')
            ->latest('id')
            ->limit(50)
            ->get();

        $notifications = EventNotification::query()
            ->where('family_id', $family->id)
            ->with(['member', 'event'])
            ->latest('id')
            ->limit(50)
            ->get();

        $mediaItems = EventMedia::query()
            ->where('family_id', $family->id)
            ->with(['event', 'uploadedByUser', 'uploadedByMember'])
            ->latest('id')
            ->get();

        $historicalDraws = Draw::query()
            ->where('family_id', $family->id)
            ->with(['event', 'executor', 'annuller'])
            ->latest('id')
            ->get();

        $drawAuditLogs = DrawAuditLog::query()
            ->where('family_id', $family->id)
            ->with(['event', 'user'])
            ->latest('id')
            ->limit(50)
            ->get();

        $auditLogs = AuditLog::query()
            ->where('family_id', $family->id)
            ->with(['user', 'member'])
            ->latest('id')
            ->limit(80)
            ->get();

        $familyUsers = $family->users()
            ->orderBy('name')
            ->get();

        $totalMembersCount = FamilyMember::query()->where('family_id', $family->id)->count();
        $totalParticipantsCount = EventParticipant::query()->where('family_id', $family->id)->count();
        $confirmedParticipantsCount = EventParticipant::query()->where('family_id', $family->id)->where('status', 'confirmed')->count();
        $revealedParticipantsCount = EventParticipant::query()->where('family_id', $family->id)->where('has_revealed', true)->count();
        $totalWishlistItemsCount = WishlistItem::query()->where('family_id', $family->id)->count();

        $reportMetrics = [
            'total_members' => $totalMembersCount,
            'total_events' => $events->count(),
            'total_draws' => $historicalDraws->count(),
            'total_participants' => $totalParticipantsCount,
            'confirmed_participants' => $confirmedParticipantsCount,
            'revealed_participants' => $revealedParticipantsCount,
            'revelation_rate' => $confirmedParticipantsCount > 0
                ? round(($revealedParticipantsCount / $confirmedParticipantsCount) * 100, 1)
                : 0.0,
            'total_wishlists' => $wishlists->count(),
            'total_wishlist_items' => $totalWishlistItemsCount,
            'total_secret_messages' => SecretMessage::query()->where('family_id', $family->id)->count(),
            'total_notifications' => EventNotification::query()->where('family_id', $family->id)->count(),
            'active_codes' => FamilyAccessCode::query()->where('family_id', $family->id)->where('status', 'active')->count(),
        ];

        return view('admin.settings', [
            'family' => $family,
            'activeTab' => $activeTab,
            'whatsAppConfigured' => $whatsAppService->isConfigured(),
            'events' => $events,
            'accessCodes' => $accessCodes,
            'budgets' => $budgets,
            'wishlists' => $wishlists,
            'secretMessages' => $secretMessages,
            'notifications' => $notifications,
            'mediaItems' => $mediaItems,
            'historicalDraws' => $historicalDraws,
            'drawAuditLogs' => $drawAuditLogs,
            'auditLogs' => $auditLogs,
            'familyUsers' => $familyUsers,
            'reportMetrics' => $reportMetrics,
        ]);
    }

    /**
     * Process settings updates, media uploads/deletions, message moderation, and security updates.
     */
    public function update(
        Request $request,
        AuditService $auditService,
        MediaService $mediaService,
        SecretMessageService $secretMessageService,
    ): RedirectResponse {
        $family = $this->resolveActiveFamily($request);
        $user = $request->user();
        $section = (string) $request->input('section', 'general');

        if ($section === 'password') {
            $validated = $request->validate([
                'current_password' => ['required', 'current_password'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            $user->update([
                'password' => Hash::make($validated['password']),
            ]);

            $auditService->log(
                action: 'admin.password_updated',
                auditable: $user,
                familyId: $family->id,
                userId: $user->id,
            );

            return redirect()->route('admin.settings', ['tab' => 'security'])
                ->with('status', 'Contraseña de administrador actualizada correctamente.');
        }

        if ($section === 'moderate_message') {
            $validated = $request->validate([
                'message_id' => ['required', 'integer'],
                'moderation_status' => ['required', 'string', 'in:approved,flagged,hidden'],
            ]);

            $message = SecretMessage::query()
                ->where('family_id', $family->id)
                ->findOrFail((int) $validated['message_id']);

            $secretMessageService->moderateMessage($message, $validated['moderation_status'], $user);

            return redirect()->route('admin.settings', ['tab' => 'messages'])
                ->with('status', 'Estado de moderación del mensaje secreto actualizado.');
        }

        if ($section === 'upload_media') {
            $validated = $request->validate([
                'event_id' => ['required', 'integer'],
                'title' => ['nullable', 'string', 'max:255'],
                'photo' => ['required', 'image', 'max:8192'],
            ]);

            $event = Event::query()
                ->where('family_id', $family->id)
                ->findOrFail((int) $validated['event_id']);

            try {
                $mediaService->uploadEventMedia(
                    event: $event,
                    file: $request->file('photo'),
                    metadata: ['title' => $validated['title'] ?? null],
                    user: $user,
                );
            } catch (InvalidArgumentException $exception) {
                return redirect()->back()->withErrors(['media' => $exception->getMessage()]);
            }

            return redirect()->route('admin.settings', ['tab' => 'media'])
                ->with('status', 'Recuerdo fotográfico subido a la galería privada de la familia.');
        }

        if ($section === 'delete_media') {
            $media = EventMedia::query()
                ->where('family_id', $family->id)
                ->findOrFail((int) $request->input('media_id'));

            $mediaService->deleteEventMedia($media, $user);

            return redirect()->route('admin.settings', ['tab' => 'media'])
                ->with('status', 'Archivo multimedia eliminado.');
        }

        if ($section === 'create_admin_user') {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
                'role' => ['required', 'string', 'in:owner,admin,moderator'],
                'password' => ['nullable', 'string', 'min:8'],
            ]);

            $targetUser = User::query()->where('email', $validated['email'])->first();

            if (! $targetUser) {
                $targetUser = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'password' => Hash::make($validated['password'] ?: 'Navidad2026!'),
                    'current_family_id' => $family->id,
                ]);
            }

            $family->users()->syncWithoutDetaching([
                $targetUser->id => ['role' => $validated['role']],
            ]);

            $auditService->log(
                action: 'family.admin_user_assigned',
                auditable: $targetUser,
                newValues: [
                    'email' => $targetUser->email,
                    'role' => $validated['role'],
                ],
                familyId: $family->id,
                userId: $user->id,
            );

            return redirect()->route('admin.settings', ['tab' => 'users'])
                ->with('status', "Usuario {$targetUser->name} vinculado con el rol '{$validated['role']}'.");
        }

        if ($section === 'update_user_role') {
            $validated = $request->validate([
                'target_user_id' => ['required', 'integer', 'exists:users,id'],
                'role' => ['required', 'string', 'in:owner,admin,moderator'],
            ]);

            $targetUserId = (int) $validated['target_user_id'];
            $family->users()->updateExistingPivot($targetUserId, [
                'role' => $validated['role'],
            ]);

            $auditService->log(
                action: 'family.user_role_updated',
                auditable: $family,
                newValues: [
                    'target_user_id' => $targetUserId,
                    'role' => $validated['role'],
                ],
                familyId: $family->id,
                userId: $user->id,
            );

            return redirect()->route('admin.settings', ['tab' => 'roles'])
                ->with('status', 'Rol de usuario actualizado correctamente.');
        }

        // Default: General family & WhatsApp settings
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'currency' => ['nullable', 'string', 'max:10'],
            'whatsapp_enabled' => ['nullable', 'boolean'],
            'enable_christmas_music' => ['nullable', 'boolean'],
            'enable_snow_animation' => ['nullable', 'boolean'],
            'allow_secret_messages' => ['nullable', 'boolean'],
        ]);

        $settings = is_array($family->settings) ? $family->settings : [];
        $settings['whatsapp_enabled'] = $request->boolean('whatsapp_enabled');
        $settings['enable_christmas_music'] = $request->boolean('enable_christmas_music', true);
        $settings['enable_snow_animation'] = $request->boolean('enable_snow_animation', true);
        $settings['allow_secret_messages'] = $request->boolean('allow_secret_messages', true);

        $family->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? $family->description,
            'timezone' => $validated['timezone'] ?? 'America/Lima',
            'currency' => $validated['currency'] ?? 'PEN',
            'settings' => $settings,
        ]);

        $auditService->log(
            action: 'family.settings_updated',
            auditable: $family,
            newValues: ['settings' => $settings],
            familyId: $family->id,
            userId: $user->id,
        );

        return redirect()->route('admin.settings', ['tab' => 'general'])
            ->with('status', 'Configuración general de la familia guardada correctamente.');
    }
}
