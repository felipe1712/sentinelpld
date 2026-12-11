<?php

namespace Database\Seeders;

use App\Models\AtestiaActividadVulnerable;
use App\Models\AtestiaSatFormatoCampo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class AtestiaInmobiliario17VSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('atestia:import-sat-campos', [
            '--clave'     => 'V_des',
            '--actividad' => '17-V',
        ]);

        // Tooltips de orientación basados en el Folleto SAT (Art. 17-V LFPIORPI)
        $tooltips = [
            'identificacion' => 'Folleto SAT (Art. 18-I): Siempre debe identificarse de manera directa a la persona cliente o usuaria e integrar su expediente único previo o durante la operación.',
            'umbral_aviso'   => 'Folleto SAT (Art. 17-V): Aviso obligatorio cuando la operación sea >= 8,025 UMA, sin considerar contribuciones ni demás accesorios.',
            'acumulacion'    => 'Folleto SAT (Art. 17 penúltimo párrafo / Reglas Art. 19): Las operaciones individuales que en un periodo de 6 meses alcancen 8,025 UMA serán objeto de aviso.',
            'excepcion_27bis'=> 'Folleto SAT (Reglas Art. 27 Bis fr. III): No serán objeto de aviso las primeras ventas cuando (a) los recursos provengan total o parcialmente de banca de desarrollo u organismos públicos de vivienda y (b) el 100% del precio se cubra vía Sistema Financiero.',
            'facilidad_rfc'  => 'Folleto SAT: Facilidad administrativa por 6° dígito del RFC tras el día 17: 1-2 (+1 día hábil), 3-4 (+2 días hábiles), 5-6 (+3 días hábiles), 7-8 (+4 días hábiles), 9-0 (+5 días hábiles).',
            'efectivo_art32' => 'Folleto SAT (Art. 32 fr. I): Prohibido pagar o aceptar efectivo o metales preciosos en inmuebles >= 8,025 UMA, aun por conducto de Entidad Financiera.',
            'bc_pf'          => 'Folleto SAT (Art. 18-III): En Persona Física debe recabarse constancia firmada por los participantes sobre si conoce o no la existencia de un Beneficiario Controlador.',
            'informe_ceros'  => 'Folleto SAT (Reglas Art. 25): Si no hubo operaciones avisables o todas cayeron en Art. 27 Bis fr. III, debe presentarse Informe en ceros a más tardar el día 17 del mes siguiente.',
            'resguardo'      => 'Folleto SAT (Art. 18-IV): Conservar documentación soporte, correspondencia comercial y análisis previos por al menos 10 años.',
        ];

        AtestiaActividadVulnerable::where('clave', '17-V')->update([
            'tooltips_json' => $tooltips,
        ]);

        // Tooltips específicos por campo clave en V_des
        $fieldTooltips = [
            'periodo_aaaamm' => 'Mes y año de las operaciones reportadas en formato AAAAMM.',
            'referencia'     => 'Identificador interno único asignado al aviso (escritura, contrato o folio interno).',
            'prioridad'      => '1 = Normal (mensual día 17), 2 = 24 horas (operación sospechosa o lista UIF).',
            'tipo_de_alerta' => 'Clave del Catálogo de Alertas del instructivo SAT (100 = Sin alerta).',
            'el_aviso_es_modificatorio' => 'Solo se permite un aviso modificatorio dentro de los 30 días naturales siguientes al acuse original.',
            'identificador_unico_de_autorizacion_registro_o_licencia_de' => 'Número de licencia de construcción, permiso o registro oficial del desarrollo inmobiliario.',
            'monto_estimado_total_del_costo_del_desarrollo_del_proyecto' => 'Costo total estimado del desarrollo en moneda nacional, sin contribuciones ni accesorios.',
        ];

        foreach ($fieldTooltips as $key => $tip) {
            AtestiaSatFormatoCampo::where('actividad_clave', '17-V')
                ->where('sat_clave', 'V_des')
                ->where('campo_key', $key)
                ->update(['tooltip' => $tip]);
        }
    }
}
