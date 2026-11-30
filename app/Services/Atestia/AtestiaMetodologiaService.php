<?php

namespace App\Services\Atestia;

use App\Models\AtestiaAlerta;
use App\Models\AtestiaIndicadorDef;
use App\Models\AtestiaMetodologia;
use App\Models\AtestiaMitiganteDef;
use App\Models\AtestiaNotaria;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AtestiaMetodologiaService
{
    private const DEFAULT_ELEMENT_WEIGHTS = [
        'actos'     => 0.25,
        'clientes'  => 0.35,
        'geografia' => 0.20,
        'canales'   => 0.20,
    ];

    /**
     * Si la notaría aún no tiene metodología v2, crea e inicializa la versión base aprobada.
     */
    public function getOrSeedPublished(AtestiaNotaria $notaria, ?int $approverId = null): AtestiaMetodologia
    {
        $published = AtestiaMetodologia::with(['indicadores', 'mitigantes'])
            ->where('notaria_id', $notaria->id)
            ->where('estado', 'publicada')
            ->latest('aprobado_en')
            ->first();

        if ($published) {
            return $published;
        }

        return $this->seedDefaultForNotaria($notaria, $approverId);
    }

    public function seedDefaultForNotaria(AtestiaNotaria $notaria, ?int $approverId = null): AtestiaMetodologia
    {
        $now = now();
        $metodologia = AtestiaMetodologia::create([
            'tenant_id'            => $notaria->tenant_id,
            'notaria_id'           => $notaria->id,
            'version'              => 'ebr-notaria-v2.0',
            'estado'               => 'publicada',
            'element_weights_json' => self::DEFAULT_ELEMENT_WEIGHTS,
            'aprobado_por'         => $approverId,
            'aprobado_en'          => $now,
            'notas_cambio'         => 'Versión inicial V2 con catálogo de indicadores y justificaciones (CC-03).',
        ]);

        $catalogo = [
            'actos' => [
                ['tipo_acto', 'Tipo de acto vulnerable', 'ORPI', 25, 'Riesgo inherente del inciso LFPIORPI (a-e)', 'Catálogo de actos del instrumento'],
                ['valor_acto', 'Monto o valor del acto en UMAs', 'ORPI', 20, 'Proporción respecto al umbral de aviso', 'Avalúo / precio pactado'],
                ['coherencia_valor', 'Coherencia precio vs valor catastral/avalúo', 'ORPI', 20, 'Brecha porcentual entre valor pactado y referencia', 'Escritura / boleta predial'],
                ['reventa_secuencia', 'Reventa o secuencia societaria acelerada', 'ORPI', 15, 'Transmisiones sucesivas en ventana corta', 'Histórico consolidado M2'],
                ['estructura_compleja', 'Uso de fideicomisos o estructuras complejas', 'ORPI', 10, 'Complejidad jurídica de la operación', 'Instrumento público'],
                ['financiamiento_ft', 'Indicadores de financiamiento al terrorismo en acto', 'FT', 10, 'Patrones de riesgo FT en el acto', 'Análisis documental'],
            ],
            'clientes' => [
                ['tipo_antiguedad', 'Tipo de persona y antigüedad', 'ORPI', 15, 'PF, PM reciente o fideicomiso', 'Anexos 3 a 8'],
                ['pep', 'Calidad de PEP o asimilado', 'ORPI', 20, 'Ámbito nacional/extranjero y vínculo', 'Declaración / Consulta PEP / M10'],
                ['beneficiario_ctrl', 'Identificación de Beneficiario Controlador', 'ORPI', 15, 'Completitud y claridad de cadena de control', 'Declaración BC firmada'],
                ['actividad_origen', 'Actividad económica y origen de recursos', 'ORPI', 15, 'Actividad vulnerable o alto flujo efectivo', 'Expediente M1'],
                ['antecedentes_listas', 'Antecedentes negativos y listas UIF/sanciones', 'ambas', 20, 'Coincidencias en listas oficiales o medios', 'Lista UIF local / M10'],
                ['conducta_tramite', 'Conducta durante el trámite', 'ORPI', 10, 'Reticencia o negativa a proporcionar datos', 'Bitácora de atención'],
                ['representacion', 'Representación mediante apoderado', 'ORPI', 5, 'Uso de poderes o terceros comparecientes', 'Poder notarial / Anexo 5'],
            ],
            'geografia' => [
                ['residencia', 'Entidad o país de residencia', 'ORPI', 30, 'Jurisdicción de residencia del cliente', 'Comprobante de domicilio'],
                ['nacionalidad', 'País de nacionalidad', 'ORPI', 15, 'Nacionalidad del compareciente y BC', 'Identificación oficial'],
                ['ubicacion_bien', 'Ubicación del bien o sede social', 'ORPI', 25, 'Zona geográfica del inmueble o sociedad', 'Instrumento público'],
                ['origen_destino', 'Origen y destino de los recursos', 'ORPI', 20, 'Jurisdicción de procedencia de fondos', 'Comprobante bancario'],
                ['jurisdiccion_ft', 'Exposición geográfica a riesgo FT', 'FT', 10, 'Listas GAFI / UIF de alto riesgo', 'Listas internacionales'],
            ],
            'canales' => [
                ['forma_pago', 'Forma de pago utilizada', 'ORPI', 30, 'Uso de efectivo, transferencia o especie', 'Monitor M6 / Art. 33'],
                ['pagos_terceros', 'Pagos realizados por terceros', 'ORPI', 20, 'Tercero no vinculado al acto', 'Comprobante de pago'],
                ['fraccionamiento', 'Indicios de fraccionamiento', 'ORPI', 20, 'Operaciones entre 80% y 99% del umbral', 'Acumulación M2'],
                ['canal_contratacion', 'Canal de vinculación y no presencialidad', 'ORPI', 15, 'Comparecencia personal vs apoderado', 'Solicitud de servicio'],
                ['flujos_ft', 'Canales atípicos vinculados a FT', 'FT', 15, 'Uso de canales no trazables', 'Monitor M6'],
            ],
        ];

        foreach ($catalogo as $elemento => $items) {
            foreach ($items as [$clave, $nombre, $etiqueta, $peso, $criterio, $fuente]) {
                AtestiaIndicadorDef::create([
                    'tenant_id'          => $notaria->tenant_id,
                    'metodologia_id'     => $metodologia->id,
                    'elemento'           => $elemento,
                    'clave'              => $clave,
                    'nombre'             => $nombre,
                    'etiqueta'           => $etiqueta,
                    'criterio_valoracion'=> $criterio,
                    'peso'               => $peso,
                    'justificacion_peso' => "Ponderación asignada conforme al peso relativo de {$nombre} en notaría.",
                    'fuente_dato'        => $fuente,
                    'aprobado_por'       => $approverId,
                    'aprobado_en'        => $now,
                    'vigente_desde'      => $now->toDateString(),
                ]);
            }

            AtestiaMitiganteDef::create([
                'tenant_id'           => $notaria->tenant_id,
                'metodologia_id'      => $metodologia->id,
                'elemento'            => $elemento,
                'nombre'              => "Control mitigante de {$elemento}",
                'efecto_max'          => 0.30,
                'criterio_eficacia'   => 'Aplicación verificable de debida diligencia reforzada y comprobación documental.',
                'evidencia_requerida' => 'Documento soporte o validación en expediente',
                'justificacion'       => 'Límite normativo máximo del 30% (Doc 02 §4.4).',
                'aprobado_por'        => $approverId,
                'aprobado_en'         => $now,
            ]);
        }

        return $metodologia->load(['indicadores', 'mitigantes']);
    }

    /**
     * Publica una versión de metodología; bloquea con alerta A21 si algún indicador o
     * mitigante carece de criterio, justificación, fuente o aprobación (T23).
     */
    public function publish(AtestiaMetodologia $metodologia, User $approver): AtestiaMetodologia
    {
        $metodologia->load(['indicadores', 'mitigantes']);
        $faltantes = [];

        foreach ($metodologia->indicadores as $ind) {
            if (
                empty(trim((string) $ind->criterio_valoracion))
                || empty(trim((string) $ind->justificacion_peso))
                || empty(trim((string) $ind->fuente_dato))
                || empty($ind->aprobado_por)
            ) {
                $faltantes[] = "Indicador {$ind->elemento}.{$ind->clave}";
            }
        }

        foreach ($metodologia->mitigantes as $mit) {
            if (
                empty(trim((string) $mit->criterio_eficacia))
                || empty(trim((string) $mit->justificacion))
                || empty($mit->aprobado_por)
            ) {
                $faltantes[] = "Mitigante {$mit->elemento}";
            }
        }

        if (! empty($faltantes)) {
            AtestiaAlerta::create([
                'tenant_id'    => $metodologia->tenant_id,
                'notaria_id'   => $metodologia->notaria_id,
                'regla_id'     => 'A21',
                'es_orpi'      => false,
                'severidad'    => 'ALTA',
                'estado'       => 'nueva',
                'titulo'       => 'Indicador o mitigante sin criterio, justificación o aprobación (bloquea publicación)',
                'detalle_json' => [
                    'metodologia_id' => $metodologia->id,
                    'version'        => $metodologia->version,
                    'faltantes'      => $faltantes,
                ],
                'sla_vence_en' => now()->addWeekdays(2),
            ]);

            throw ValidationException::withMessages([
                'metodologia' => 'No se puede publicar la metodología: existen indicadores o mitigantes sin criterio, justificación, fuente o aprobación (' . implode(', ', $faltantes) . '). Se generó alerta A21.',
            ]);
        }

        AtestiaMetodologia::where('notaria_id', $metodologia->notaria_id)
            ->where('estado', 'publicada')
            ->where('id', '!=', $metodologia->id)
            ->update(['estado' => 'archivada']);

        $metodologia->update([
            'estado'       => 'publicada',
            'aprobado_por' => $approver->id,
            'aprobado_en'  => now(),
        ]);

        return $metodologia;
    }

    /**
     * Crea una nueva versión clonando una existente, sin alterar grados previos (T09, T25).
     */
    public function cloneAsNewVersion(AtestiaMetodologia $source, string $newVersion, string $notasCambio): AtestiaMetodologia
    {
        $source->load(['indicadores', 'mitigantes']);

        $nueva = AtestiaMetodologia::create([
            'tenant_id'            => $source->tenant_id,
            'notaria_id'           => $source->notaria_id,
            'version'              => $newVersion,
            'estado'               => 'borrador',
            'element_weights_json' => $source->element_weights_json,
            'notas_cambio'         => $notasCambio,
        ]);

        foreach ($source->indicadores as $ind) {
            AtestiaIndicadorDef::create([
                'tenant_id'           => $ind->tenant_id,
                'metodologia_id'      => $nueva->id,
                'elemento'            => $ind->elemento,
                'clave'               => $ind->clave,
                'nombre'              => $ind->nombre,
                'etiqueta'            => $ind->etiqueta,
                'escala_0_3_json'     => $ind->escala_0_3_json,
                'criterio_valoracion' => $ind->criterio_valoracion,
                'peso'                => $ind->peso,
                'justificacion_peso'  => $ind->justificacion_peso,
                'fuente_dato'         => $ind->fuente_dato,
                'aprobado_por'        => $ind->aprobado_por,
                'aprobado_en'         => $ind->aprobado_en,
                'vigente_desde'       => now()->toDateString(),
            ]);
        }

        foreach ($source->mitigantes as $mit) {
            AtestiaMitiganteDef::create([
                'tenant_id'           => $mit->tenant_id,
                'metodologia_id'      => $nueva->id,
                'elemento'            => $mit->elemento,
                'nombre'              => $mit->nombre,
                'efecto_max'          => $mit->efecto_max,
                'criterio_eficacia'   => $mit->criterio_eficacia,
                'evidencia_requerida' => $mit->evidencia_requerida,
                'justificacion'       => $mit->justificacion,
                'aprobado_por'        => $mit->aprobado_por,
                'aprobado_en'         => $mit->aprobado_en,
            ]);
        }

        return $nueva->load(['indicadores', 'mitigantes']);
    }
}
