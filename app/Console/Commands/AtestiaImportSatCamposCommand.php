<?php

namespace App\Console\Commands;

use App\Models\AtestiaSatFormatoCampo;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class AtestiaImportSatCamposCommand extends Command
{
    protected $signature = 'atestia:import-sat-campos {--clave=V_des : Clave en Indice_campos_formatos_SAT.csv} {--actividad=17-V : Clave de actividad en atestia_actividades_vulnerables}';

    protected $description = 'Importa los campos oficiales de formatos SAT desde Indice_campos_formatos_SAT.csv para una actividad vulnerable.';

    public function handle(): int
    {
        $satClave = (string) $this->option('clave');
        $actividadClave = (string) $this->option('actividad');
        $csvPath = database_path('data/pld_schemas/Indice_campos_formatos_SAT.csv');

        if (! file_exists($csvPath)) {
            $this->error("No se encontró el archivo {$csvPath}");
            return self::FAILURE;
        }

        $handle = fopen($csvPath, 'r');
        if (! $handle) {
            $this->error('No se pudo abrir el archivo CSV.');
            return self::FAILURE;
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            $this->error('CSV vacío.');
            return self::FAILURE;
        }

        // Eliminar BOM si existe en la primera columna
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);

        AtestiaSatFormatoCampo::where('actividad_clave', $actividadClave)
            ->where('sat_clave', $satClave)
            ->delete();

        $count = 0;
        $usedKeys = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 8) {
                continue;
            }
            $rowClave = trim((string) $row[0]);
            if ($rowClave !== $satClave) {
                continue;
            }

            $hoja = trim((string) $row[4]);
            $orden = (int) $row[5];
            $etiqueta = trim((string) $row[6]);
            $tipo = trim((string) $row[7]);

            $baseKey = Str::slug(Str::limit($etiqueta, 60, ''), '_');
            if ($baseKey === '') {
                $baseKey = "campo_{$orden}";
            }
            $uniqueScope = "{$hoja}_{$baseKey}";
            $usedKeys[$uniqueScope] = ($usedKeys[$uniqueScope] ?? 0) + 1;
            $campoKey = $usedKeys[$uniqueScope] > 1
                ? "{$baseKey}_{$usedKeys[$uniqueScope]}"
                : $baseKey;

            AtestiaSatFormatoCampo::create([
                'actividad_clave' => $actividadClave,
                'sat_clave'       => $satClave,
                'formato_nombre'  => trim((string) $row[2]),
                'archivo_origen'  => trim((string) $row[3]),
                'hoja'            => $hoja,
                'orden'           => $orden,
                'campo_key'       => $campoKey,
                'etiqueta'        => $etiqueta,
                'tipo'            => $tipo,
            ]);
            $count++;
        }

        fclose($handle);
        $this->info("Importados {$count} campos SAT para clave={$satClave} (actividad={$actividadClave}).");

        return self::SUCCESS;
    }
}
