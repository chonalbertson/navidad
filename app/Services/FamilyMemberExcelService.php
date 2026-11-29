<?php

namespace App\Services;

use App\Models\Draw;
use App\Models\Event;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FamilyRelationship;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use SimpleXMLElement;
use Throwable;
use ZipArchive;

class FamilyMemberExcelService
{
    /**
     * Column headers in exact export/import order.
     *
     * @var array<int, string>
     */
    private const HEADERS = [
        'codigo',
        'dni',
        'rama_familiar',
        'nombres',
        'apellidos',
        'genero',
        'fecha_nacimiento',
        'edad',
        'telefono',
        'correo',
        'generacion',
        'es_menor',
        'estado',
        'biografia',
    ];

    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * Format the unique member code used for round-trip Excel updates.
     */
    public static function formatMemberCode(int $memberId): string
    {
        return 'INT-'.$memberId;
    }

    /**
     * Generate a native .xlsx file containing all members of the given family.
     */
    public function exportToXlsx(Family $family): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZipArchive de PHP es requerida para generar archivos Excel (.xlsx).');
        }

        $orderedEntries = $this->getOrderedMembersForExport($family);

        $rows = [self::HEADERS];

        foreach ($orderedEntries as $entry) {
            /** @var FamilyMember $member */
            $member = $entry['member'];
            $branchRole = $entry['role'];
            $age = $member->birth_date ? (string) $member->birth_date->age : '';
            $genderLabel = match ($member->gender) {
                'male' => 'Masculino',
                'female' => 'Femenino',
                'other' => 'Otro',
                default => '',
            };
            $statusLabel = ($member->status ?? 'active') === 'inactive' ? 'Inactivo' : 'Activo';

            $rows[] = [
                self::formatMemberCode((int) $member->id),
                (string) ($member->dni ?? ''),
                $branchRole,
                (string) $member->first_name,
                (string) $member->last_name,
                $genderLabel,
                $member->birth_date ? $member->birth_date->format('Y-m-d') : '',
                $age,
                (string) ($member->phone ?? ''),
                (string) ($member->email ?? ''),
                (string) $member->generation_level,
                $member->is_minor ? 'SI' : 'NO',
                $statusLabel,
                (string) ($member->bio ?? ''),
            ];
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'navidad_members_');
        if ($tempPath === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de exportación.');
        }

        $xlsxPath = $tempPath.'.xlsx';
        @unlink($tempPath);

        $zip = new ZipArchive;
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo inicializar el paquete Excel (.xlsx).');
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($rows));
        $zip->close();

        return $xlsxPath;
    }

    /**
     * Generate a native .xlsx spreadsheet containing the draw assignments for sharing/archiving.
     */
    public function exportDrawResultsToXlsx(Event $event, Draw $draw): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZipArchive de PHP es requerida para generar archivos Excel (.xlsx).');
        }

        $rows = [[
            'N°',
            'Quien Regala',
            'DNI Quien Regala',
            'Regala a (Amigo Secreto)',
            'DNI Destinatario',
            'Estado Revelación',
            'Fecha de Apertura',
        ]];

        $index = 1;
        foreach ($draw->assignments as $assignment) {
            $rows[] = [
                (string) $index++,
                (string) ($assignment->giverMember?->full_name ?? ''),
                (string) ($assignment->giverMember?->dni ?? ''),
                (string) ($assignment->receiverMember?->full_name ?? ''),
                (string) ($assignment->receiverMember?->dni ?? ''),
                $assignment->is_revealed ? 'Revelado' : 'Pendiente',
                $assignment->revealed_at ? $assignment->revealed_at->format('d/m/Y H:i') : '',
            ];
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'navidad_draw_');
        if ($tempPath === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de exportación.');
        }

        $xlsxPath = $tempPath.'.xlsx';
        @unlink($tempPath);

        $zip = new ZipArchive;
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo inicializar el paquete Excel (.xlsx).');
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($rows));
        $zip->close();

        return $xlsxPath;
    }

    /**
     * Order family members top-to-bottom by genealogical branch:
     * eldest sibling first -> spouse underneath -> their children (oldest to youngest), recursively.
     *
     * @return array<int, array{member: FamilyMember, role: string}>
     */
    private function getOrderedMembersForExport(Family $family): array
    {
        /** @var EloquentCollection<int, FamilyMember> $members */
        $members = FamilyMember::query()
            ->where('family_id', $family->id)
            ->get()
            ->keyBy('id');

        if ($members->isEmpty()) {
            return [];
        }

        $relationships = FamilyRelationship::query()
            ->where('family_id', $family->id)
            ->whereIn('relationship_type', [
                RelationshipService::TYPE_PARENT,
                RelationshipService::TYPE_CHILD,
                RelationshipService::TYPE_SPOUSE,
                RelationshipService::TYPE_PARTNER,
            ])
            ->get();

        /** @var array<int, array<int, true>> $childrenOf */
        $childrenOf = [];
        /** @var array<int, array<int, true>> $parentsOf */
        $parentsOf = [];
        /** @var array<int, array<int, true>> $spousesOf */
        $spousesOf = [];

        foreach ($relationships as $rel) {
            $mId = (int) $rel->member_id;
            $rId = (int) $rel->related_member_id;

            if (! $members->has($mId) || ! $members->has($rId)) {
                continue;
            }

            if ($rel->relationship_type === RelationshipService::TYPE_PARENT) {
                $childrenOf[$mId][$rId] = true;
                $parentsOf[$rId][$mId] = true;
            } elseif ($rel->relationship_type === RelationshipService::TYPE_CHILD) {
                $parentsOf[$mId][$rId] = true;
                $childrenOf[$rId][$mId] = true;
            } elseif (in_array($rel->relationship_type, [RelationshipService::TYPE_SPOUSE, RelationshipService::TYPE_PARTNER], true)) {
                $spousesOf[$mId][$rId] = true;
                $spousesOf[$rId][$mId] = true;
            }
        }

        $compareByAge = static function (FamilyMember $a, FamilyMember $b): int {
            $genCmp = $a->generation_level <=> $b->generation_level;
            if ($genCmp !== 0) {
                return $genCmp;
            }

            $aHasBirth = $a->birth_date !== null ? 0 : 1;
            $bHasBirth = $b->birth_date !== null ? 0 : 1;
            if ($aHasBirth !== $bHasBirth) {
                return $aHasBirth <=> $bHasBirth;
            }

            if ($a->birth_date !== null && $b->birth_date !== null) {
                $dateCmp = $a->birth_date->timestamp <=> $b->birth_date->timestamp;
                if ($dateCmp !== 0) {
                    return $dateCmp;
                }
            }

            $nameCmp = strcasecmp($a->first_name, $b->first_name);

            return $nameCmp !== 0 ? $nameCmp : ($a->id <=> $b->id);
        };

        $sortIds = static function (array $ids) use ($members, $compareByAge): array {
            usort($ids, static function (int $idA, int $idB) use ($members, $compareByAge): int {
                return $compareByAge($members->get($idA), $members->get($idB));
            });

            return $ids;
        };

        $ordered = [];
        /** @var array<int, true> $visited */
        $visited = [];

        $visitBranch = function (int $memberId, int $depth, string $role) use (
            &$visitBranch,
            &$ordered,
            &$visited,
            $members,
            $childrenOf,
            $spousesOf,
            $sortIds,
        ): void {
            if (isset($visited[$memberId]) || ! $members->has($memberId)) {
                return;
            }

            $visited[$memberId] = true;
            $ordered[] = [
                'member' => $members->get($memberId),
                'role' => $role,
            ];

            $childIdSet = $childrenOf[$memberId] ?? [];

            // Emit spouse(s) directly underneath this member and collect their children too
            $spouseIds = $sortIds(array_keys($spousesOf[$memberId] ?? []));
            $indent = str_repeat('  ', $depth);

            foreach ($spouseIds as $spouseId) {
                if (! isset($visited[$spouseId]) && $members->has($spouseId)) {
                    $visited[$spouseId] = true;
                    $ordered[] = [
                        'member' => $members->get($spouseId),
                        'role' => $indent.'♥ Esposo(a) / Pareja',
                    ];

                    foreach (array_keys($childrenOf[$spouseId] ?? []) as $spouseChildId) {
                        $childIdSet[$spouseChildId] = true;
                    }
                }
            }

            // Emit children ordered oldest to youngest, each followed by their own spouse & children
            $childIds = $sortIds(array_keys($childIdSet));
            $childIndent = str_repeat('  ', $depth + 1);

            foreach ($childIds as $childId) {
                $visitBranch($childId, $depth + 1, $childIndent.'↳ Hijo(a)');
            }
        };

        // Start from root ancestors (members without registered parents), oldest first
        $rootIds = [];
        foreach ($members as $id => $member) {
            if (empty($parentsOf[(int) $id])) {
                $rootIds[] = (int) $id;
            }
        }
        $rootIds = $sortIds($rootIds);

        foreach ($rootIds as $rootId) {
            $visitBranch($rootId, 0, 'Raíz / Titular');
        }

        // Fallback for any disconnected cycle or unvisited member
        $remainingIds = [];
        foreach ($members->keys() as $id) {
            if (! isset($visited[(int) $id])) {
                $remainingIds[] = (int) $id;
            }
        }
        $remainingIds = $sortIds($remainingIds);

        foreach ($remainingIds as $remainingId) {
            $visitBranch($remainingId, 0, 'Integrante');
        }

        return $ordered;
    }

    /**
     * Import or update family members from an uploaded .xlsx or .csv file.
     *
     * @return array{created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importFromFile(Family $family, UploadedFile $file, ?int $userId = null): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $realPath = $file->getRealPath();

        if ($realPath === false || ! is_file($realPath)) {
            throw new InvalidArgumentException('No se pudo leer el archivo subido.');
        }

        $rawRows = match ($extension) {
            'xlsx' => $this->readXlsxRows($realPath),
            'csv', 'txt' => $this->readCsvRows($realPath),
            default => throw new InvalidArgumentException('Formato no soportado. Sube un archivo .xlsx o .csv.'),
        };

        if (count($rawRows) < 2) {
            throw new InvalidArgumentException('El archivo no contiene filas de datos para importar.');
        }

        $headerRow = array_map(fn ($value): string => $this->normalizeHeader((string) $value), $rawRows[0]);
        $columnMap = $this->buildColumnMap($headerRow);

        if (! isset($columnMap['first_name']) || ! isset($columnMap['last_name'])) {
            throw new InvalidArgumentException('El archivo debe incluir al menos las columnas "nombres" y "apellidos".');
        }

        $existingMembers = FamilyMember::query()
            ->where('family_id', $family->id)
            ->get()
            ->keyBy('id');

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use (
            $rawRows,
            $columnMap,
            $family,
            $existingMembers,
            $userId,
            &$created,
            &$updated,
            &$skipped,
            &$errors,
        ): void {
            foreach (array_slice($rawRows, 1) as $offset => $row) {
                $rowNumber = $offset + 2;

                if ($this->isRowEmpty($row)) {
                    continue;
                }

                $getValue = static function (string $field) use ($columnMap, $row): string {
                    if (! isset($columnMap[$field])) {
                        return '';
                    }

                    return trim((string) ($row[$columnMap[$field]] ?? ''));
                };

                $firstName = $getValue('first_name');
                $lastName = $getValue('last_name');

                if ($firstName === '' || $lastName === '') {
                    $skipped++;
                    $errors[] = "Fila {$rowNumber}: 'nombres' y 'apellidos' son obligatorios.";

                    continue;
                }

                $codeRaw = $getValue('code');
                $memberId = $this->parseMemberCode($codeRaw);

                $payload = [
                    'first_name' => mb_substr($firstName, 0, 120),
                    'last_name' => mb_substr($lastName, 0, 120),
                ];

                if (isset($columnMap['dni'])) {
                    $dni = preg_replace('/\s+/', '', $getValue('dni')) ?? '';
                    $payload['dni'] = $dni !== '' ? mb_substr($dni, 0, 20) : null;
                }

                if ($memberId === null && ! empty($payload['dni'])) {
                    $matchedByDni = $existingMembers->first(
                        static fn (FamilyMember $m): bool => $m->dni !== null && strcasecmp($m->dni, $payload['dni']) === 0
                    );
                    if ($matchedByDni !== null) {
                        $memberId = (int) $matchedByDni->id;
                    }
                }

                if (isset($columnMap['nickname'])) {
                    $nickname = $getValue('nickname');
                    $payload['nickname'] = $nickname !== '' ? mb_substr($nickname, 0, 80) : null;
                }

                if (isset($columnMap['gender'])) {
                    $payload['gender'] = $this->normalizeGender($getValue('gender'));
                }

                if (isset($columnMap['birth_date'])) {
                    $birthDateRaw = $getValue('birth_date');
                    if ($birthDateRaw !== '') {
                        $parsedDate = $this->parseDate($birthDateRaw);
                        if ($parsedDate === null) {
                            $skipped++;
                            $errors[] = "Fila {$rowNumber}: fecha de nacimiento inválida ({$birthDateRaw}).";

                            continue;
                        }
                        $payload['birth_date'] = $parsedDate;
                    } else {
                        $payload['birth_date'] = null;
                    }
                }

                if (isset($columnMap['phone'])) {
                    $phone = $getValue('phone');
                    $payload['phone'] = $phone !== '' ? mb_substr($phone, 0, 30) : null;
                }

                if (isset($columnMap['email'])) {
                    $email = $getValue('email');
                    if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $skipped++;
                        $errors[] = "Fila {$rowNumber}: correo inválido ({$email}).";

                        continue;
                    }
                    $payload['email'] = $email !== '' ? mb_substr($email, 0, 255) : null;
                }

                if (isset($columnMap['generation_level'])) {
                    $genRaw = $getValue('generation_level');
                    $payload['generation_level'] = $genRaw !== ''
                        ? max(-5, min(5, (int) $genRaw))
                        : 0;
                }

                if (isset($columnMap['is_minor'])) {
                    $payload['is_minor'] = $this->parseBoolean($getValue('is_minor'));
                }

                if (isset($columnMap['status'])) {
                    $payload['status'] = $this->normalizeStatus($getValue('status'));
                }

                if (isset($columnMap['bio'])) {
                    $bio = $getValue('bio');
                    $payload['bio'] = $bio !== '' ? mb_substr($bio, 0, 1000) : null;
                }

                if ($memberId !== null) {
                    /** @var FamilyMember|null $existing */
                    $existing = $existingMembers->get($memberId);
                    if ($existing === null) {
                        $skipped++;
                        $errors[] = "Fila {$rowNumber}: el código '{$codeRaw}' no corresponde a un integrante de esta familia.";

                        continue;
                    }

                    $oldValues = $existing->toArray();
                    $existing->update($payload);
                    $updated++;

                    $this->auditService->log(
                        action: 'family_member.updated_via_excel',
                        auditable: $existing,
                        oldValues: $oldValues,
                        newValues: $existing->fresh()->toArray(),
                        familyId: $family->id,
                        userId: $userId,
                    );
                } else {
                    $payload['family_id'] = $family->id;
                    $payload['generation_level'] = $payload['generation_level'] ?? 0;
                    $payload['is_minor'] = $payload['is_minor'] ?? false;
                    $payload['status'] = $payload['status'] ?? 'active';

                    $member = FamilyMember::create($payload);
                    $existingMembers->put($member->id, $member);
                    $created++;

                    $this->auditService->log(
                        action: 'family_member.created_via_excel',
                        auditable: $member,
                        newValues: $member->toArray(),
                        familyId: $family->id,
                        userId: $userId,
                    );
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Parse cell values from the first worksheet of an .xlsx archive.
     *
     * @return array<int, array<int, string>>
     */
    private function readXlsxRows(string $filePath): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZipArchive de PHP es requerida para leer archivos Excel (.xlsx).');
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('No se pudo abrir el archivo .xlsx. Verifica que no esté dañado.');
        }

        try {
            $sharedStrings = [];
            $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedStringsXml !== false) {
                $sst = new SimpleXMLElement($sharedStringsXml);
                foreach ($sst->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }

            $sheetXmlString = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXmlString === false) {
                throw new InvalidArgumentException('El archivo .xlsx no contiene una hoja válida (sheet1.xml).');
            }

            $sheet = new SimpleXMLElement($sheetXmlString);
            $rows = [];

            if (! isset($sheet->sheetData->row)) {
                return [];
            }

            foreach ($sheet->sheetData->row as $rowNode) {
                $rowData = [];
                $fallbackIndex = 0;

                foreach ($rowNode->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $colIndex = $ref !== '' ? $this->columnRefToIndex($ref) : $fallbackIndex;
                    $fallbackIndex = $colIndex + 1;

                    while (count($rowData) < $colIndex) {
                        $rowData[] = '';
                    }

                    $type = (string) ($cell['t'] ?? '');
                    if ($type === 's') {
                        $strIndex = (int) $cell->v;
                        $value = $sharedStrings[$strIndex] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = isset($cell->is->t) ? (string) $cell->is->t : '';
                        if ($value === '' && isset($cell->is->r)) {
                            foreach ($cell->is->r as $run) {
                                $value .= (string) $run->t;
                            }
                        }
                    } else {
                        $value = isset($cell->v) ? (string) $cell->v : '';
                    }

                    $rowData[$colIndex] = $value;
                }

                $rows[] = $rowData;
            }

            return $rows;
        } catch (InvalidArgumentException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new InvalidArgumentException('No se pudo procesar el contenido del archivo .xlsx.');
        } finally {
            $zip->close();
        }
    }

    /**
     * Parse rows from a CSV file (supporting comma or semicolon delimiters and UTF-8 BOM).
     *
     * @return array<int, array<int, string>>
     */
    private function readCsvRows(string $filePath): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('No se pudo abrir el archivo CSV.');
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }

        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine;
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        rewind($handle);
        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($rows === [] && isset($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]) ?? (string) $data[0];
            }
            $rows[] = array_map(static fn ($v): string => (string) ($v ?? ''), $data);
        }

        fclose($handle);

        return $rows;
    }

    private function columnRefToIndex(string $cellRef): int
    {
        $letters = preg_replace('/[^A-Z]/i', '', strtoupper($cellRef)) ?? '';
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    private function indexToColumnLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $num = intdiv($num - 1, 26);
        }

        return $letters;
    }

    private function normalizeHeader(string $header): string
    {
        $clean = mb_strtolower(trim($header));
        $clean = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ', ' '], ['a', 'e', 'i', 'o', 'u', 'n', '_'], $clean);

        return preg_replace('/[^a-z0-9_]/', '', $clean) ?? '';
    }

    /**
     * @param  array<int, string>  $headers
     * @return array<string, int>
     */
    private function buildColumnMap(array $headers): array
    {
        $aliases = [
            'codigo' => 'code',
            'id' => 'code',
            'codigo_integrante' => 'code',
            'dni' => 'dni',
            'documento' => 'dni',
            'nombres' => 'first_name',
            'nombre' => 'first_name',
            'first_name' => 'first_name',
            'apellidos' => 'last_name',
            'apellido' => 'last_name',
            'last_name' => 'last_name',
            'apodo' => 'nickname',
            'nickname' => 'nickname',
            'genero' => 'gender',
            'sexo' => 'gender',
            'gender' => 'gender',
            'fecha_nacimiento' => 'birth_date',
            'fecha_nac' => 'birth_date',
            'birth_date' => 'birth_date',
            'telefono' => 'phone',
            'celular' => 'phone',
            'whatsapp' => 'phone',
            'phone' => 'phone',
            'correo' => 'email',
            'email' => 'email',
            'generacion' => 'generation_level',
            'generation_level' => 'generation_level',
            'es_menor' => 'is_minor',
            'menor' => 'is_minor',
            'is_minor' => 'is_minor',
            'estado' => 'status',
            'status' => 'status',
            'biografia' => 'bio',
            'descripcion' => 'bio',
            'gustos' => 'bio',
            'bio' => 'bio',
        ];

        $map = [];
        foreach ($headers as $idx => $header) {
            if (isset($aliases[$header]) && ! isset($map[$aliases[$header]])) {
                $map[$aliases[$header]] = $idx;
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $row
     */
    private function isRowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function parseMemberCode(string $rawCode): ?int
    {
        $trimmed = strtoupper(trim($rawCode));
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^(?:INT-)?(\d+)$/', $trimmed, $matches) === 1) {
            $id = (int) $matches[1];

            return $id > 0 ? $id : null;
        }

        return null;
    }

    private function normalizeGender(string $raw): ?string
    {
        $value = mb_strtolower(trim($raw));
        if ($value === '') {
            return null;
        }

        return match ($value) {
            'm', 'male', 'masculino', 'hombre' => 'male',
            'f', 'female', 'femenino', 'mujer' => 'female',
            'other', 'otro', 'otra' => 'other',
            default => null,
        };
    }

    private function normalizeStatus(string $raw): string
    {
        $value = mb_strtolower(trim($raw));

        return match ($value) {
            'inactive', 'inactivo', '0', 'no' => 'inactive',
            default => 'active',
        };
    }

    private function parseBoolean(string $raw): bool
    {
        $value = mb_strtolower(trim($raw));

        return in_array($value, ['1', 'si', 'sí', 'yes', 'true', 'x'], true);
    }

    private function parseDate(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        // Handle Excel numeric date serials (e.g. 34700)
        if (is_numeric($trimmed)) {
            $serial = (int) floor((float) $trimmed);
            if ($serial > 1000 && $serial < 100000) {
                return CarbonImmutable::create(1899, 12, 30)->addDays($serial)->format('Y-m-d');
            }
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $parsed = CarbonImmutable::createFromFormat($format, $trimmed);
                if ($parsed !== false) {
                    return $parsed->format('Y-m-d');
                }
            } catch (Throwable) {
                // Try next format
            }
        }

        try {
            return CarbonImmutable::parse($trimmed)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function buildWorksheetXml(array $rows): string
    {
        $rowsXml = '';
        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $styleAttr = $rowIndex === 0 ? ' s="1"' : '';
            $cellsXml = '';

            foreach ($row as $colIndex => $value) {
                $cellRef = $this->indexToColumnLetters($colIndex).$rowNumber;
                $escaped = $this->escapeXml((string) $value);
                $cellsXml .= "<c r=\"{$cellRef}\" t=\"inlineStr\"{$styleAttr}><is><t>{$escaped}</t></is></c>";
            }

            $rowsXml .= "<row r=\"{$rowNumber}\">{$cellsXml}</row>";
        }

        $lastCol = $this->indexToColumnLetters(count(self::HEADERS) - 1);
        $lastRow = max(1, count($rows));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="20"/>'
            .'<cols>'
            .'<col min="1" max="1" width="13" customWidth="1"/>'
            .'<col min="2" max="2" width="14" customWidth="1"/>'
            .'<col min="3" max="3" width="22" customWidth="1"/>'
            .'<col min="4" max="5" width="22" customWidth="1"/>'
            .'<col min="6" max="6" width="15" customWidth="1"/>'
            .'<col min="7" max="7" width="18" customWidth="1"/>'
            .'<col min="8" max="8" width="10" customWidth="1"/>'
            .'<col min="9" max="10" width="22" customWidth="1"/>'
            .'<col min="11" max="13" width="13" customWidth="1"/>'
            .'<col min="14" max="14" width="32" customWidth="1"/>'
            .'</cols>'
            ."<sheetData>{$rowsXml}</sheetData>"
            ."<autoFilter ref=\"A1:{$lastCol}{$lastRow}\"/>"
            .'</worksheet>';
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Integrantes" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><color rgb="FF101A18"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF123D32"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
