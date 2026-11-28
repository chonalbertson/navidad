<?php

namespace Tests\Unit;

use App\Services\AccessCodeService;
use App\Services\AuditService;
use App\Services\GiftDrawFeasibilityService;
use App\Services\RelationshipResolverService;
use App\Services\RelationshipService;
use PHPUnit\Framework\TestCase;

class GiftDrawAlgorithmUnitTest extends TestCase
{
    /**
     * Verifica el algoritmo de emparejamiento bipartito máximo (Kuhn) sobre matrices en memoria.
     */
    public function test_kuhn_maximum_bipartite_matching_identifies_valid_and_bottlenecked_graphs(): void
    {
        $auditService = new AuditService;
        $relationshipService = new RelationshipService($auditService);
        $resolver = new RelationshipResolverService($relationshipService);
        $feasibilityService = new GiftDrawFeasibilityService($resolver);

        // Grafo 1: Ciclo válido de 4 participantes (1->2, 2->3, 3->4, 4->1)
        $members = [1, 2, 3, 4];
        $validMatrix = [
            1 => [1 => false, 2 => true, 3 => false, 4 => false],
            2 => [1 => false, 2 => false, 3 => true, 4 => false],
            3 => [1 => false, 2 => false, 3 => false, 4 => true],
            4 => [1 => true, 2 => false, 3 => false, 4 => false],
        ];

        $matching = $feasibilityService->computeMaxBipartiteMatching($members, $validMatrix);
        $this->assertSame(4, $matching['size']);
        $this->assertEmpty($matching['unmatched_givers']);
        $this->assertTrue($feasibilityService->canCompletePartialAssignment($members, $members, $validMatrix));

        // Grafo 2: Cuello de botella de Hall (1 y 2 solo pueden regalarle a 3)
        $bottleneckMatrix = [
            1 => [1 => false, 2 => false, 3 => true, 4 => false],
            2 => [1 => false, 2 => false, 3 => true, 4 => false],
            3 => [1 => true, 2 => true, 3 => false, 4 => true],
            4 => [1 => true, 2 => true, 3 => true, 4 => false],
        ];

        $badMatching = $feasibilityService->computeMaxBipartiteMatching($members, $bottleneckMatrix);
        $this->assertLessThan(4, $badMatching['size']);
        $this->assertNotEmpty($badMatching['unmatched_givers']);
        $this->assertFalse($feasibilityService->canCompletePartialAssignment($members, $members, $bottleneckMatrix));
    }

    /**
     * Verifica la normalización de códigos personales de acceso.
     */
    public function test_access_code_normalization_formats_canonical_fvs_code(): void
    {
        $service = new AccessCodeService(new AuditService);

        $this->assertSame('FVS-AB23-CD45', $service->normalizeCode('  fvsab23cd45  '));
        $this->assertSame('FVS-AB23-CD45', $service->normalizeCode('fvs-ab23-cd45'));
        $this->assertSame('FVS-9988-XYZW', $service->normalizeCode('FVS-9988-XYZW'));
    }
}
