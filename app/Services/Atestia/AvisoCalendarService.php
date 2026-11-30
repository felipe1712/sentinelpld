<?php

namespace App\Services\Atestia;

use App\Models\AtestiaActo;
use App\Models\AtestiaAviso;
use App\Models\AtestiaNotaria;
use App\Models\AtestiaParametro;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class AvisoCalendarService
{
    /**
     * Genera o programa el borrador de aviso mensual (día 17 del mes siguiente)
     * respetando el candado del Anexo 12-A (Transitorio Sexto fr. III y Resolución DOF 24-sep-2026).
     */
    public function scheduleMonthlyAviso(AtestiaActo $acto, string $canal): AtestiaAviso
    {
        $fechaActo = Carbon::parse($acto->fecha_protocolizacion ?? $acto->fecha_otorgamiento);
        $fechaLimite = $fechaActo->copy()->addMonthNoOverflow()->day(17);

        $notaria = AtestiaNotaria::find($acto->notaria_id);
        if ($notaria && ! empty($notaria->entidad_colegiada) && $canal !== 'fiscal') {
            $canal = 'entidad_colegiada';
        }

        $anexo12aVigenteDesde = (string) AtestiaParametro::getValor('anexo_12a_vigente_desde', '2027-06-01');
        $anexo12aActualizado = strtolower((string) AtestiaParametro::getValor('anexo_12a_actualizado', 'desconocido'));

        $formatoVigentePorFecha = now()->greaterThanOrEqualTo(Carbon::parse($anexo12aVigenteDesde));
        $formatoActivoManual = in_array($anexo12aActualizado, ['si', 'true', '1'], true);

        $estado = ($formatoVigentePorFecha || $formatoActivoManual)
            ? 'borrador'
            : 'pendiente_de_formato';

        return AtestiaAviso::create([
            'tenant_id'    => $acto->tenant_id,
            'notaria_id'   => $acto->notaria_id,
            'acto_ids'     => [$acto->id],
            'tipo'         => 'mensual',
            'canal'        => $canal,
            'fecha_limite' => $fechaLimite->toDateString(),
            'estado'       => $estado,
        ]);
    }

    /**
     * Crea un aviso modificatorio (Resolución Art. 8 / T28): una sola vez,
     * dentro de los 30 días naturales posteriores al acuse del aviso original.
     */
    public function createModificatorio(
        AtestiaAviso $original,
        string $folioModificacion,
        string $descripcionModificacion
    ): AtestiaAviso {
        if ($original->modificatorio_emitido) {
            throw ValidationException::withMessages([
                'aviso' => 'Solo se permite emitir un aviso modificatorio por cada aviso original (Resolución Art. 8).',
            ]);
        }

        $fechaBase = $original->presentado_en ?? $original->created_at ?? now();
        if (now()->greaterThan(Carbon::parse($fechaBase)->addDays(30))) {
            throw ValidationException::withMessages([
                'aviso' => 'El plazo de 30 días naturales para presentar el aviso modificatorio ha vencido.',
            ]);
        }

        $original->update(['modificatorio_emitido' => true]);

        return AtestiaAviso::create([
            'tenant_id'                => $original->tenant_id,
            'notaria_id'               => $original->notaria_id,
            'acto_ids'                 => $original->acto_ids,
            'tipo'                     => $original->tipo,
            'canal'                    => $original->canal,
            'fecha_limite'             => now()->toDateString(),
            'estado'                   => 'borrador',
            'es_modificatorio'         => true,
            'aviso_original_id'        => $original->id,
            'folio_modificacion'       => $folioModificacion,
            'descripcion_modificacion' => $descripcionModificacion,
        ]);
    }

    /**
     * Indica si el envío de avisos 24h está vigente según la fecha de formatos.
     */
    public function is24hAvisoActive(): bool
    {
        $vigenteDesde = (string) AtestiaParametro::getValor('formatos_24h_vigente_desde', '');
        if ($vigenteDesde === '') {
            return false;
        }

        return now()->greaterThanOrEqualTo(Carbon::parse($vigenteDesde));
    }
}
