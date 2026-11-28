<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\FamilyAccessCode;
use App\Models\FamilyMember;
use App\Models\User;
use DateTimeInterface;
use DomainException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Random\Engine\Secure;
use Random\Randomizer;
use Throwable;

class AccessCodeService
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_REVOKED = 'revoked';

    public const STATUS_EXPIRED = 'expired';

    public const MAX_FAILED_ATTEMPTS = 5;

    public const LOCKOUT_MINUTES = 15;

    protected const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * Generate a new unique access code for an event participant, revoking any previous active code.
     *
     * @return array{model: FamilyAccessCode, plain_code: string}
     */
    public function generateCodeForParticipant(
        EventParticipant $participant,
        ?User $admin = null,
        ?DateTimeInterface $expiresAt = null,
    ): array {
        return DB::transaction(function () use ($participant, $admin, $expiresAt): array {
            FamilyAccessCode::query()
                ->where('family_id', $participant->family_id)
                ->where('event_id', $participant->event_id)
                ->where('event_participant_id', $participant->id)
                ->where('status', self::STATUS_ACTIVE)
                ->update([
                    'status' => self::STATUS_REVOKED,
                ]);

            $memberDni = strtoupper(trim((string) ($participant->member?->dni ?? '')));
            $plainCode = $memberDni !== '' ? $memberDni : $this->generateUniquePlainCode();

            if ($memberDni !== '') {
                $dniHash = hash('sha256', $memberDni);
                $collision = FamilyAccessCode::query()
                    ->where('code_hash', $dniHash)
                    ->where('event_participant_id', '!=', $participant->id)
                    ->exists();
                if ($collision) {
                    $plainCode = $this->generateUniquePlainCode();
                }
            }

            $codePrefix = substr($plainCode, 0, 8);
            $codeHash = hash('sha256', $plainCode);

            $accessCode = FamilyAccessCode::create([
                'family_id' => $participant->family_id,
                'event_id' => $participant->event_id,
                'event_participant_id' => $participant->id,
                'family_member_id' => $participant->family_member_id,
                'code_prefix' => $codePrefix,
                'code_hash' => $codeHash,
                'plain_code_encrypted' => Crypt::encryptString($plainCode),
                'status' => self::STATUS_ACTIVE,
                'expires_at' => $expiresAt,
                'failed_attempts' => 0,
                'locked_until' => null,
                'generated_by' => $admin?->id,
            ]);

            $this->auditService->log(
                action: 'access_code.generated',
                auditable: $accessCode,
                newValues: [
                    'event_id' => $participant->event_id,
                    'event_participant_id' => $participant->id,
                    'family_member_id' => $participant->family_member_id,
                    'code_prefix' => $codePrefix,
                ],
                familyId: $participant->family_id,
                userId: $admin?->id,
                familyMemberId: $participant->family_member_id,
            );

            return [
                'model' => $accessCode,
                'plain_code' => $plainCode,
            ];
        });
    }

    /**
     * Regenerate the access code for a participant, invalidating previous ones.
     *
     * @return array{model: FamilyAccessCode, plain_code: string}
     */
    public function regenerateCode(EventParticipant $participant, ?User $admin = null): array
    {
        return $this->generateCodeForParticipant($participant, $admin);
    }

    /**
     * Revoke an existing family access code.
     */
    public function revokeCode(FamilyAccessCode $accessCode, ?User $admin = null): void
    {
        $accessCode->update([
            'status' => self::STATUS_REVOKED,
        ]);

        $this->auditService->log(
            action: 'access_code.revoked',
            auditable: $accessCode,
            oldValues: ['status' => self::STATUS_ACTIVE],
            newValues: ['status' => self::STATUS_REVOKED],
            familyId: $accessCode->family_id,
            userId: $admin?->id,
            familyMemberId: $accessCode->family_member_id,
        );
    }

    /**
     * Decrypt the stored code for authorized family administrators so they can share it via WhatsApp.
     */
    public function getDecryptedCodeForAdmin(FamilyAccessCode $accessCode): ?string
    {
        if (empty($accessCode->plain_code_encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($accessCode->plain_code_encrypted);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Authenticate a participant using their personal family access code with rate limiting and lockout protection.
     */
    public function authenticateByCode(string $rawCode, string $ip = '127.0.0.1'): EventParticipant
    {
        $rateLimitKey = "participant-access-code:{$ip}";

        if (RateLimiter::tooManyAttempts($rateLimitKey, 30)) {
            throw new DomainException('Demasiados intentos fallidos desde su dirección IP. Intente nuevamente más tarde.');
        }

        $normalizedCode = $this->normalizeCode($rawCode);

        if ($normalizedCode === '') {
            RateLimiter::hit($rateLimitKey, self::LOCKOUT_MINUTES * 60);
            throw new DomainException('Ingrese bien carajo');
        }

        $codeHash = hash('sha256', $normalizedCode);
        $codePrefix = substr($normalizedCode, 0, 8);

        /** @var FamilyAccessCode|null $accessCode */
        $accessCode = FamilyAccessCode::query()
            ->where('code_hash', $codeHash)
            ->first();

        if ($accessCode === null && strlen($codePrefix) >= 4) {
            $accessCode = FamilyAccessCode::query()
                ->where('code_prefix', $codePrefix)
                ->where('status', self::STATUS_ACTIVE)
                ->latest('id')
                ->first();
        }

        // Allow participants to enter directly with their registered DNI
        if ($accessCode === null) {
            $dniParticipant = $this->authenticateDirectlyByDni($normalizedCode, $ip, $rateLimitKey);
            if ($dniParticipant !== null) {
                return $dniParticipant;
            }
        }

        if ($accessCode === null) {
            RateLimiter::hit($rateLimitKey, self::LOCKOUT_MINUTES * 60);
            throw new DomainException('Ingrese bien carajo');
        }

        if ($accessCode->locked_until !== null && $accessCode->locked_until->isFuture()) {
            throw new DomainException('Este código de acceso se encuentra temporalmente bloqueado por múltiples intentos fallidos.');
        }

        if ($accessCode->status !== self::STATUS_ACTIVE) {
            RateLimiter::hit($rateLimitKey, self::LOCKOUT_MINUTES * 60);
            throw new DomainException('Este código de acceso ha sido revocado o reemplazado por uno nuevo.');
        }

        if ($accessCode->expires_at !== null && $accessCode->expires_at->isPast()) {
            $accessCode->update(['status' => self::STATUS_EXPIRED]);
            throw new DomainException('Este código de acceso ha expirado.');
        }

        $hashMatches = hash_equals($accessCode->code_hash, $codeHash)
            || (str_starts_with($accessCode->code_hash, '$2y$') && Hash::check($normalizedCode, $accessCode->code_hash));

        if (! $hashMatches) {
            RateLimiter::hit($rateLimitKey, self::LOCKOUT_MINUTES * 60);

            $attempts = $accessCode->failed_attempts + 1;
            $lockedUntil = $attempts >= self::MAX_FAILED_ATTEMPTS
                ? now()->addMinutes(self::LOCKOUT_MINUTES)
                : null;

            $accessCode->update([
                'failed_attempts' => $attempts,
                'locked_until' => $lockedUntil,
            ]);

            throw new DomainException('Código de acceso inválido.');
        }

        RateLimiter::clear($rateLimitKey);

        $accessCode->update([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_used_at' => now(),
            'last_ip' => $ip,
        ]);

        $this->auditService->log(
            action: 'access_code.authenticated',
            auditable: $accessCode,
            newValues: [
                'last_ip' => $ip,
                'event_participant_id' => $accessCode->event_participant_id,
            ],
            familyId: $accessCode->family_id,
            familyMemberId: $accessCode->family_member_id,
        );

        return $accessCode->participant()
            ->with(['event', 'member', 'wishlist.items'])
            ->firstOrFail();
    }

    /**
     * Normalize raw user input into canonical uppercase `FVS-XXXX-XXXX` format.
     */
    public function normalizeCode(string $rawCode): string
    {
        $cleaned = strtoupper((string) preg_replace('/[^A-Za-z0-9-]/', '', trim($rawCode)));
        $alnumOnly = str_replace('-', '', $cleaned);

        if (strlen($alnumOnly) === 11 && str_starts_with($alnumOnly, 'FVS')) {
            return sprintf(
                'FVS-%s-%s',
                substr($alnumOnly, 3, 4),
                substr($alnumOnly, 7, 4)
            );
        }

        return $cleaned;
    }

    /**
     * Generate a cryptographically random, unique code in `FVS-XXXX-XXXX` format.
     */
    protected function generateUniquePlainCode(): string
    {
        $randomizer = new Randomizer(new Secure);
        $alphabetLength = strlen(self::ALPHABET);

        do {
            $part1 = '';
            $part2 = '';

            for ($i = 0; $i < 4; $i++) {
                $part1 .= self::ALPHABET[$randomizer->getInt(0, $alphabetLength - 1)];
                $part2 .= self::ALPHABET[$randomizer->getInt(0, $alphabetLength - 1)];
            }

            $plainCode = "FVS-{$part1}-{$part2}";
            $hash = hash('sha256', $plainCode);
        } while (FamilyAccessCode::query()->where('code_hash', $hash)->exists());

        return $plainCode;
    }

    /**
     * Authenticate a participant directly by their registered DNI in FamilyMember.
     */
    protected function authenticateDirectlyByDni(string $normalizedDni, string $ip, string $rateLimitKey): ?EventParticipant
    {
        if (preg_match('/^\d{8}$/', $normalizedDni) !== 1 || ! Schema::hasColumn('family_members', 'dni')) {
            return null;
        }

        $memberIds = FamilyMember::query()
            ->where('dni', $normalizedDni)
            ->pluck('id');

        if ($memberIds->isEmpty()) {
            return null;
        }

        /** @var EventParticipant|null $participant */
        $participant = EventParticipant::query()
            ->whereIn('family_member_id', $memberIds)
            ->whereHas('event', function ($query): void {
                $query->whereNotIn('status', ['cancelled']);
            })
            ->with(['event', 'member', 'wishlist.items'])
            ->orderByDesc(
                Event::query()
                    ->selectRaw("CASE WHEN status IN ('drawn', 'celebrating') THEN 2 WHEN status IN ('ready', 'open') THEN 1 ELSE 0 END")
                    ->whereColumn('events.id', 'event_participants.event_id')
                    ->limit(1)
            )
            ->latest('id')
            ->first();

        if ($participant === null) {
            throw new DomainException('Tu DNI está registrado, pero aún no estás inscrito como participante en un evento activo.');
        }

        RateLimiter::clear($rateLimitKey);

        $this->auditService->log(
            action: 'access_code.authenticated_by_dni',
            auditable: $participant,
            newValues: [
                'last_ip' => $ip,
                'event_participant_id' => $participant->id,
            ],
            familyId: $participant->family_id,
            familyMemberId: $participant->family_member_id,
        );

        return $participant;
    }
}
