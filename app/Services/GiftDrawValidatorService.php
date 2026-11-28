<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventParticipant;

class GiftDrawValidatorService
{
    /**
     * Independently verify that a proposed Secret Santa assignment map is a valid
     * derangement/bijection over all confirmed participants and satisfies all compatibility rules.
     *
     * @param  array<int, int>  $giverToReceiverMemberIds
     * @param  array<int, array<int, bool>>  $compatibilityMatrix
     * @return array{
     *     valid: bool,
     *     errors: array<int, string>,
     *     verification_hash: string
     * }
     */
    public function validateAssignmentMap(
        Event $event,
        array $giverToReceiverMemberIds,
        array $compatibilityMatrix,
    ): array {
        $errors = [];

        $expectedMemberIds = EventParticipant::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('status', ParticipantService::STATUS_CONFIRMED)
            ->orderBy('family_member_id')
            ->pluck('family_member_id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $expectedCount = count($expectedMemberIds);

        if ($expectedCount < 2) {
            $errors[] = 'El evento debe tener al menos 2 participantes confirmados.';
        }

        if (count($giverToReceiverMemberIds) !== $expectedCount) {
            $errors[] = sprintf(
                'El número de asignaciones (%d) no coincide con el total de participantes confirmados (%d).',
                count($giverToReceiverMemberIds),
                $expectedCount
            );
        }

        $expectedSet = array_fill_keys($expectedMemberIds, true);
        $giverCounts = [];
        $receiverCounts = [];

        foreach ($giverToReceiverMemberIds as $rawGiverId => $rawReceiverId) {
            $giverId = (int) $rawGiverId;
            $receiverId = (int) $rawReceiverId;

            $giverCounts[$giverId] = ($giverCounts[$giverId] ?? 0) + 1;
            $receiverCounts[$receiverId] = ($receiverCounts[$receiverId] ?? 0) + 1;

            if (! isset($expectedSet[$giverId])) {
                $errors[] = "El dador #{$giverId} no es un participante confirmado del evento.";
            }

            if (! isset($expectedSet[$receiverId])) {
                $errors[] = "El receptor #{$receiverId} no es un participante confirmado del evento.";
            }

            if ($giverId === $receiverId) {
                $errors[] = "Auto-asignación detectada: el participante #{$giverId} fue asignado a sí mismo.";
            }

            if (($compatibilityMatrix[$giverId][$receiverId] ?? false) !== true) {
                $errors[] = "Restricción violada: el participante #{$giverId} no tiene permitido regalar al participante #{$receiverId}.";
            }
        }

        foreach ($expectedMemberIds as $memberId) {
            if (($giverCounts[$memberId] ?? 0) !== 1) {
                $errors[] = "El participante #{$memberId} no figura exactamente una vez como dador.";
            }

            if (($receiverCounts[$memberId] ?? 0) !== 1) {
                $errors[] = "El participante #{$memberId} no figura exactamente una vez como receptor.";
            }
        }

        $normalizedPairs = [];
        ksort($giverToReceiverMemberIds);
        foreach ($giverToReceiverMemberIds as $g => $r) {
            $normalizedPairs[] = "{$g}=>{$r}";
        }

        $verificationHash = hash(
            'sha256',
            sprintf(
                'family:%d|event:%d|n:%d|pairs:%s',
                $event->family_id,
                $event->id,
                $expectedCount,
                implode(',', $normalizedPairs)
            )
        );

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'verification_hash' => $verificationHash,
        ];
    }
}
