<?php

namespace App\Services\Nutrition;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\FoodExchangeDefinition;
use App\Models\FoodExchangeGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class FoodExcelImportService
{
    /**
     * Importa/actualiza el catálogo de alimentos desde un archivo .xlsx (Base Maestra Completa)
     * conservando todos los IDs existentes y recalculando equivalentes automáticamente.
     */
    public function import(string $filePath, ?int $userId = null): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('El archivo Excel no existe o no se puede leer.');
        }

        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP zip (ZipArchive) no está habilitada en el servidor.');
        }

        $rows = $this->parseXlsx($filePath);
        if (empty($rows)) {
            throw new RuntimeException('No se encontraron filas válidas de alimentos en el archivo Excel.');
        }

        $groupsBySlug = FoodExchangeGroup::all()->keyBy('slug');
        $categoriesBySlug = FoodCategory::all()->keyBy('slug');

        // Cargar alimentos existentes indexados por (name|state|portion_type)
        $existingFoods = Food::all();
        $existingByKey = [];
        foreach ($existingFoods as $food) {
            $existingByKey[$this->makeKey($food->name, $food->state, $food->portion_type)] = $food;
        }

        // Índice de macros por 100 g desde el propio Excel para calcular gramos por equivalente con exactitud
        $per100ByFood = [];
        foreach ($rows as $row) {
            if (str_contains(mb_strtolower($row['portion_type']), '100')) {
                $per100ByFood[$this->norm($row['name']) . '|' . $this->norm($row['state'] ?? '')] = $row;
            }
        }

        $updated = 0;
        $created = 0;
        $definitionsSynced = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $rows,
            &$groupsBySlug,
            &$categoriesBySlug,
            &$existingByKey,
            $per100ByFood,
            $userId,
            &$updated,
            &$created,
            &$definitionsSynced,
            &$skipped
        ) {
            foreach ($rows as $row) {
                $name = trim($row['name']);
                if ($name === '') {
                    $skipped++;
                    continue;
                }

                $categoryName = trim($row['category']) ?: 'General';
                $catSlug = Str::slug($categoryName);
                if (!isset($categoriesBySlug[$catSlug])) {
                    $categoriesBySlug[$catSlug] = FoodCategory::firstOrCreate(
                        ['slug' => $catSlug],
                        ['name' => $categoryName]
                    );
                }
                $category = $categoriesBySlug[$catSlug];

                $state = trim((string) ($row['state'] ?? '')) ?: 'Listo para consumo';
                $portionType = trim((string) ($row['portion_type'] ?? '')) ?: '100 g';
                $portionDetail = trim((string) ($row['portion_detail'] ?? '')) ?: $portionType;

                $gramWeight = $this->parseGrams($portionType, $portionDetail);
                [$baseQuantity, $baseUnit] = $this->parseBase($portionType, $portionDetail);

                $key = $this->makeKey($name, $state, $portionType);
                $existing = $existingByKey[$key] ?? null;

                // Resolver grupo alimenticio
                $group = $existing?->food_exchange_group_id
                    ? $groupsBySlug->firstWhere('id', $existing->food_exchange_group_id)
                    : $this->resolveGroupForRow($row, $groupsBySlug);

                $ediblePct = (float) ($existing?->edible_portion_pct ?: 100.0);
                $edibleWeight = round($gramWeight * ($ediblePct / 100.0), 2);

                // Calcular gramos por equivalente con base en los macros por 100g
                $baseRef = $per100ByFood[$this->norm($name) . '|' . $this->norm($state)] ?? $row;
                $baseRefWeight = $this->parseGrams($baseRef['portion_type'], $baseRef['portion_detail'] ?? '');
                $gpe = $this->calculateGramsPerEquivalent(
                    $baseRef,
                    $baseRefWeight,
                    $group?->slug ?? '',
                    (string) ($row['subcategory'] ?? '')
                ) ?? ($existing?->grams_per_equivalent ? (float) $existing->grams_per_equivalent : null);

                $eqPerPortion = ($gpe && $gpe > 0 && $edibleWeight > 0)
                    ? round($edibleWeight / $gpe, 2)
                    : ($existing?->equivalents_per_portion ? (float) $existing->equivalents_per_portion : null);

                $payload = [
                    'food_category_id' => $category->id,
                    'food_exchange_group_id' => $group?->id,
                    'subcategory' => trim((string) ($row['subcategory'] ?? '')) ?: null,
                    'name' => $name,
                    'state' => $state,
                    'portion_type' => $portionType,
                    'portion_detail' => $portionDetail,
                    'base_quantity' => $baseQuantity,
                    'base_unit' => $baseUnit,
                    'gram_weight' => $gramWeight,
                    'gross_weight' => $existing?->gross_weight ?: $gramWeight,
                    'edible_portion_pct' => $ediblePct,
                    'edible_weight' => $edibleWeight,
                    'calories' => $row['calories'],
                    'protein' => $row['protein'],
                    'carbs' => $row['carbs'],
                    'fat' => $row['fat'],
                    'grams_per_equivalent' => $gpe,
                    'equivalents_per_portion' => $eqPerPortion,
                    'is_active' => $existing ? $existing->is_active : true,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $food = $existing;
                    $updated++;
                } else {
                    $payload['fiber'] = 0;
                    $payload['sodium'] = 0;
                    $payload['fiber_per_100g'] = 0;
                    $payload['sodium_per_100g'] = 0;
                    $food = Food::create($payload);
                    $existingByKey[$key] = $food;
                    $created++;
                }

                // Sincronizar FoodExchangeDefinition vigente
                if ($group && $gpe && $gpe > 0) {
                    $currentDef = FoodExchangeDefinition::where('food_id', $food->id)
                        ->where('is_current', true)
                        ->first();

                    if (!$currentDef) {
                        FoodExchangeDefinition::create([
                            'food_id' => $food->id,
                            'food_exchange_group_id' => $group->id,
                            'grams_per_equivalent' => $gpe,
                            'household_measure' => $portionDetail,
                            'version' => 1,
                            'is_current' => true,
                            'effective_from' => now(),
                            'created_by' => $userId,
                        ]);
                        $definitionsSynced++;
                    } elseif (abs((float) $currentDef->grams_per_equivalent - $gpe) >= 0.05 || (int) $currentDef->food_exchange_group_id !== (int) $group->id) {
                        $currentDef->update([
                            'food_exchange_group_id' => $group->id,
                            'grams_per_equivalent' => $gpe,
                            'household_measure' => $portionDetail,
                        ]);
                        $definitionsSynced++;
                    }
                }
            }
        });

        return [
            'rows_read' => count($rows),
            'updated' => $updated,
            'created' => $created,
            'skipped' => $skipped,
            'definitions_synced' => $definitionsSynced,
            'total_foods_in_db' => Food::count(),
        ];
    }

    /**
     * Lee la primera hoja de un archivo .xlsx usando ZipArchive + SimpleXML (sin dependencias externas).
     */
    protected function parseXlsx(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo .xlsx. Verifica que sea un archivo Excel válido.');
        }

        try {
            $sharedStrings = [];
            $sstXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sstXml !== false) {
                $sst = @simplexml_load_string($sstXml);
                if ($sst !== false) {
                    foreach ($sst->si as $si) {
                        $text = '';
                        if (isset($si->t)) {
                            $text = (string) $si->t;
                        } elseif (isset($si->r)) {
                            foreach ($si->r as $r) {
                                $text .= (string) $r->t;
                            }
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                throw new RuntimeException('No se encontró la hoja principal (sheet1.xml) dentro del archivo Excel.');
            }

            $sheet = @simplexml_load_string($sheetXml);
            if ($sheet === false || !isset($sheet->sheetData)) {
                throw new RuntimeException('El formato XML de la hoja de Excel no es válido.');
            }

            $rawRows = [];
            foreach ($sheet->sheetData->row as $rowEl) {
                $vals = array_fill(0, 10, '');
                foreach ($rowEl->c as $c) {
                    $ref = (string) $c['r'];
                    $colIdx = $this->colRefToIndex($ref);
                    if ($colIdx < 0 || $colIdx >= 10) {
                        continue;
                    }
                    $type = (string) $c['t'];
                    if ($type === 's') {
                        $idx = (int) ((string) $c->v);
                        $vals[$colIdx] = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $vals[$colIdx] = isset($c->is->t) ? (string) $c->is->t : '';
                    } else {
                        $vals[$colIdx] = isset($c->v) ? (string) $c->v : '';
                    }
                }
                $rawRows[] = $vals;
            }
        } finally {
            $zip->close();
        }

        // Detectar fila de encabezados (contiene "Alimento" en col C o similar)
        $headerIdx = -1;
        foreach ($rawRows as $i => $r) {
            $joined = mb_strtolower(implode(' ', $r));
            if (str_contains($joined, 'alimento') && (str_contains($joined, 'calor') || str_contains($joined, 'prote'))) {
                $headerIdx = $i;
                break;
            }
        }

        $startIdx = $headerIdx >= 0 ? $headerIdx + 1 : 2;
        $parsed = [];

        for ($i = $startIdx; $i < count($rawRows); $i++) {
            $r = $rawRows[$i];
            $name = trim((string) ($r[2] ?? ''));
            if ($name === '') {
                continue;
            }

            $parsed[] = [
                'category' => trim((string) ($r[0] ?? '')),
                'subcategory' => trim((string) ($r[1] ?? '')),
                'name' => $name,
                'state' => trim((string) ($r[3] ?? '')),
                'portion_type' => trim((string) ($r[4] ?? '')) ?: '100 g',
                'portion_detail' => trim((string) ($r[5] ?? '')),
                'calories' => $this->toNumber($r[6] ?? 0),
                'protein' => $this->toNumber($r[7] ?? 0),
                'carbs' => $this->toNumber($r[8] ?? 0),
                'fat' => $this->toNumber($r[9] ?? 0),
            ];
        }

        return $parsed;
    }

    protected function colRefToIndex(string $ref): int
    {
        if (!preg_match('/^([A-Z]+)/', strtoupper($ref), $m)) {
            return -1;
        }
        $idx = 0;
        $letters = $m[1];
        for ($i = 0; $i < strlen($letters); $i++) {
            $idx = $idx * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $idx - 1;
    }

    protected function toNumber(mixed $val): float
    {
        $str = str_replace([',', ' '], '', trim((string) $val));
        return is_numeric($str) ? round((float) $str, 2) : 0.0;
    }

    protected function parseGrams(string $portionType, string $detail): float
    {
        $pt = mb_strtolower($portionType);
        $dt = mb_strtolower($detail);
        if (str_contains($pt, '100')) {
            return 100.0;
        }
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:g|ml)\b/u', $dt, $m)) {
            return round((float) $m[1], 2);
        }
        return 100.0;
    }

    protected function parseBase(string $portionType, string $detail): array
    {
        $pt = mb_strtolower($portionType);
        $dt = mb_strtolower($detail);
        if (str_contains($pt, '100')) {
            $unit = (str_contains($dt, 'ml') && !str_contains($dt, 'g')) ? 'ml' : 'g';
            return [100.0, $unit];
        }
        if (str_contains($pt, 'taza')) {
            return [1.0, 'taza'];
        }
        if (str_contains($pt, 'cda')) {
            return [1.0, 'cda'];
        }
        if (str_contains($pt, 'pieza') || str_contains($pt, 'pz')) {
            return [1.0, 'pz'];
        }
        return [1.0, 'porcion'];
    }

    protected function resolveGroupForRow(array $row, $groupsBySlug): ?FoodExchangeGroup
    {
        $cat = mb_strtolower($row['category']);
        $sub = mb_strtolower($row['subcategory']);

        $slug = match (true) {
            str_contains($cat, 'suplemento') || str_contains($sub, 'whey') || str_contains($sub, 'proteína en polvo') => 'proteina-en-polvo',
            str_contains($cat, 'prote') => 'proteinas-origen-animal',
            str_contains($cat, 'lácte') || str_contains($cat, 'lacte') => 'lacteos',
            str_contains($cat, 'verdura') => 'verduras',
            str_contains($cat, 'fruta') => 'frutas',
            str_contains($cat, 'grasa') => 'grasas',
            str_contains($cat, 'endulzante') || str_contains($cat, 'azúcar') || str_contains($cat, 'azucar') => 'azucares',
            str_contains($sub, 'legum') || str_contains($cat, 'legum') => 'leguminosas',
            default => 'cereales',
        };

        return $groupsBySlug->get($slug);
    }

    protected function calculateGramsPerEquivalent(array $base, float $bw, string $groupSlug, string $subcategory): ?float
    {
        if ($bw <= 0) {
            $bw = 100.0;
        }
        $kcal100 = $base['calories'] * 100.0 / $bw;
        $prot100 = $base['protein'] * 100.0 / $bw;
        $carb100 = $base['carbs'] * 100.0 / $bw;
        $fat100 = $base['fat'] * 100.0 / $bw;
        $sub = mb_strtolower($subcategory);

        $gpe = match (true) {
            str_contains($groupSlug, 'proteina-en-polvo') => $prot100 > 0 ? (7.5 / $prot100 * 100.0) : null,
            str_contains($groupSlug, 'proteina') || str_contains($groupSlug, 'aoa') => $prot100 > 0 ? (7.0 / $prot100 * 100.0) : null,
            str_contains($groupSlug, 'cereal') => $carb100 > 0 ? (15.0 / $carb100 * 100.0) : ($kcal100 > 0 ? (70.0 / $kcal100 * 100.0) : null),
            str_contains($groupSlug, 'fruta') => $carb100 > 0 ? (15.0 / $carb100 * 100.0) : ($kcal100 > 0 ? (60.0 / $kcal100 * 100.0) : null),
            str_contains($groupSlug, 'verdura') => $kcal100 > 0 ? (25.0 / $kcal100 * 100.0) : null,
            str_contains($groupSlug, 'legum') => $carb100 > 0 ? (20.0 / $carb100 * 100.0) : ($kcal100 > 0 ? (120.0 / $kcal100 * 100.0) : null),
            str_contains($groupSlug, 'lacteo') || str_contains($groupSlug, 'leche') => (function () use ($sub, $prot100, $carb100, $fat100, $kcal100) {
                if (str_contains($sub, 'queso')) {
                    return $prot100 > 0 ? (7.0 / $prot100 * 100.0) : null;
                }
                if (str_contains($sub, 'crema') && $fat100 >= 15) {
                    return $fat100 > 0 ? (5.0 / $fat100 * 100.0) : null;
                }
                if ($prot100 >= 8.0 && $carb100 < 6.0) {
                    return 9.0 / $prot100 * 100.0;
                }
                if ($carb100 > 0) {
                    return 12.0 / $carb100 * 100.0;
                }
                return $kcal100 > 0 ? (110.0 / $kcal100 * 100.0) : null;
            })(),
            str_contains($groupSlug, 'grasa') || str_contains($groupSlug, 'aceite') => $fat100 > 0 ? (5.0 / $fat100 * 100.0) : null,
            str_contains($groupSlug, 'azucar') => $carb100 > 0 ? (10.0 / $carb100 * 100.0) : null,
            default => null,
        };

        return ($gpe !== null && $gpe > 0) ? round($gpe, 1) : null;
    }

    protected function makeKey(?string $name, ?string $state, ?string $portionType): string
    {
        return $this->norm($name ?? '') . '|' . $this->norm($state ?? '') . '|' . $this->norm($portionType ?? '');
    }

    protected function norm(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
