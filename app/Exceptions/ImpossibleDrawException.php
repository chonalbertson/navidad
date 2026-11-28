<?php

namespace App\Exceptions;

use RuntimeException;

class ImpossibleDrawException extends RuntimeException
{
    /**
     * @param  array<int, array<string, mixed>>  $conflicts
     * @param  array<int, string>  $recommendations
     * @param  array<string, mixed>  $feasibilityReport
     */
    public function __construct(
        string $message = 'No existe ninguna combinación matemática válida para ejecutar el sorteo con las restricciones actuales.',
        public readonly array $conflicts = [],
        public readonly array $recommendations = [],
        public readonly array $feasibilityReport = [],
        int $code = 422,
    ) {
        parent::__construct($message, $code);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getConflicts(): array
    {
        return $this->conflicts;
    }

    /**
     * @return array<int, string>
     */
    public function getRecommendations(): array
    {
        return $this->recommendations;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFeasibilityReport(): array
    {
        return $this->feasibilityReport;
    }
}
