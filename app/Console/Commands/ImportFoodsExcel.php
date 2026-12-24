<?php

namespace App\Console\Commands;

use App\Services\Nutrition\FoodExcelImportService;
use Illuminate\Console\Command;

class ImportFoodsExcel extends Command
{
    protected $signature = 'foods:import-excel {path : Ruta al archivo .xlsx de alimentos}';

    protected $description = 'Importa o actualiza el catálogo de alimentos y equivalentes desde un archivo Excel (.xlsx)';

    public function handle(FoodExcelImportService $importer): int
    {
        $path = (string) $this->argument('path');

        if (!is_file($path)) {
            $baseCandidate = base_path($path);
            if (is_file($baseCandidate)) {
                $path = $baseCandidate;
            }
        }

        if (!is_file($path)) {
            $this->error("No se encontró el archivo: {$path}");
            return self::FAILURE;
        }

        $this->info("Importando alimentos desde: {$path}");

        try {
            $stats = $importer->import($path);
        } catch (\Throwable $e) {
            $this->error('Error al importar Excel: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->info("Importación completada:");
        $this->line(" - Filas leídas del Excel: {$stats['rows_read']}");
        $this->line(" - Alimentos actualizados: {$stats['updated']}");
        $this->line(" - Alimentos nuevos: {$stats['created']}");
        $this->line(" - Definiciones de equivalentes sincronizadas: {$stats['definitions_synced']}");
        $this->line(" - Total en base de datos: {$stats['total_foods_in_db']}");

        return self::SUCCESS;
    }
}
