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

        $existente = AtestiaAviso::where('tenant_id', $acto->tenant_id)
            ->where('notaria_id', $acto->notaria_id)
            ->where('tipo', 'mensual')
            ->where('canal', $canal)
            ->whereDate('fecha_limite', $fechaLimite->toDateString())
            ->whereIn('estado', ['borrador', 'pendiente_de_formato', 'listo_para_presentar'])
            ->first();

        if ($existente) {
            $ids = collect((array) $existente->acto_ids)
                ->push($acto->id)
                ->unique()
                ->values()
                ->all();
            $existente->update(['acto_ids' => $ids]);
            return $existente;
        }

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

    /**
     * Facilidad administrativa del Folleto SAT (SPPLD) según el 6° dígito de la clave del RFC.
     * Si el 6° carácter es dígito (PM: posición 5; PF: también puede estar en pos 5-6), toma el primer dígito numérico o posición 5.
     */
    public function calculateFechaLimiteConFacilidadRfc(Carbon $fechaActo, ?string $rfc): array
    {
        $base17 = $fechaActo->copy()->addMonthNoOverflow()->day(17);
        $rfcClean = strtoupper(trim((string) $rfc));

        // El 6° dígito del RFC (índice 5 en base 0)
        $sextoChar = strlen($rfcClean) >= 6 ? $rfcClean[5] : null;
        if ($sextoChar !== null && ! ctype_digit($sextoChar) && strlen($rfcClean) >= 7) {
            $sextoChar = $rfcClean[6];
        }

        $diasExtra = match ($sextoChar) {
            '1', '2' => 1,
            '3', '4' => 2,
            '5', '6' => 3,
            '7', '8' => 4,
            '9', '0' => 5,
            default  => 0,
        };

        $fechaFacilidad = $diasExtra > 0 ? $base17->copy()->addWeekdays($diasExtra) : $base17->copy();

        return [
            'fecha_limite_legal'     => $base17->toDateString(),
            'sexto_digito_rfc'       => $sextoChar,
            'dias_habiles_extra'     => $diasExtra,
            'fecha_limite_facilidad' => $fechaFacilidad->toDateString(),
        ];
    }

    /**
     * Consolida avisos mensuales abiertos que compartan (tenant_id, notaria_id, canal, fecha_limite).
     */
    public function consolidateMonthlyAvisos(?int $tenantId = null): int
    {
        $query = AtestiaAviso::where('tipo', 'mensual')
            ->whereIn('estado', ['borrador', 'pendiente_de_formato', 'listo_para_presentar'])
            ->orderBy('created_at');

        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        }

        $grupos = $query->get()->groupBy(function (AtestiaAviso $a) {
            return implode('|', [
                $a->tenant_id,
                $a->notaria_id,
                $a->canal,
                $a->fecha_limite?->toDateString() ?? '',
            ]);
        });

        $fusionados = 0;
        foreach ($grupos as $avisos) {
            if ($avisos->count() <= 1) {
                continue;
            }
            $principal = $avisos->first();
            $todosActos = $avisos->flatMap(fn ($a) => (array) $a->acto_ids)->unique()->values()->all();
            $principal->update(['acto_ids' => $todosActos]);

            foreach ($avisos->slice(1) as $duplicado) {
                $duplicado->delete();
                $fusionados++;
            }
        }

        return $fusionados;
    }
}
