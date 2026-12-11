<?php

namespace Database\Seeders;

use App\Models\AtestiaEsquemaAnexo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AtestiaV2ParametrosAndSchemasSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        foreach (config('atestia.parametros_default', []) as $param) {
            DB::table('atestia_parametros')->updateOrInsert(
                [
                    'clave'         => $param['clave'],
                    'vigente_desde' => $param['vigente_desde'],
                ],
                array_merge($param, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }

        // Cargar Anexos 3 a 8 vigentes (fusión 2013/2014 + reforma DOF 07-ago-2026)
        $anexosPath = database_path('data/pld_schemas/Anexos_3_a_8_vigentes.json');
        if (file_exists($anexosPath)) {
            $data = json_decode(file_get_contents($anexosPath), true);
            foreach (($data['anexos'] ?? []) as $codigo => $contenido) {
                AtestiaEsquemaAnexo::updateOrCreate(
                    ['codigo' => (string) $codigo, 'version' => '2026-11-30'],
                    [
                        'nombre'        => $contenido['nombre'] ?? "Anexo {$codigo}",
                        'vigente_desde' => '2026-11-30',
                        'esquema_json'  => $contenido,
                        'activo'        => true,
                    ]
                );
            }
        }

        // Cargar Anexos 2 Bis, 2 Ter y 10 (Acuerdo 115/2026)
        $nuevosPath = database_path('data/pld_schemas/Acuerdo_Anexos_2Bis_2Ter_10.json');
        if (file_exists($nuevosPath)) {
            $data = json_decode(file_get_contents($nuevosPath), true);
            $map = [
                'Anexo 2 Bis' => '2 BIS',
                'Anexo 2 Ter' => '2 TER',
                'Anexo 10'    => '10',
            ];
            foreach ($map as $key => $codigo) {
                if (isset($data[$key])) {
                    AtestiaEsquemaAnexo::updateOrCreate(
                        ['codigo' => $codigo, 'version' => '2026-11-30'],
                        [
                            'nombre'        => $data[$key]['titulo'] ?? $key,
                            'vigente_desde' => '2026-11-30',
                            'esquema_json'  => $data[$key],
                            'activo'        => true,
                        ]
                    );
                }
            }
        }
        $this->call(AtestiaActividadesVulnerablesSeeder::class);
        $this->call(AtestiaInmobiliario17VSeeder::class);
    }
}
