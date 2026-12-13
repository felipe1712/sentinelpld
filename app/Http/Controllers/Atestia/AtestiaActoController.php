<?php

namespace App\Http\Controllers\Atestia;

use App\Http\Controllers\Controller;
use App\Models\AtestiaActo;
use App\Models\AtestiaActoParte;
use App\Models\AtestiaAlerta;
use App\Models\AtestiaCliente;
use App\Models\AtestiaNotaria;
use App\Models\AtestiaPago;
use App\Models\AtestiaSatFormatoCampo;
use App\Services\Atestia\ActoThresholdAndAccumulationService;
use App\Services\Atestia\AtestiaAlertEngineService;
use App\Services\Atestia\AvisoCalendarService;
use App\Services\Atestia\CashMonitorService;
use App\Services\Atestia\FepXmlGeneratorService;
use App\Services\Atestia\M10VerificacionService;
use App\Services\Atestia\SatAvisoVdesXmlService;
use Illuminate\Http\Request;

class AtestiaActoController extends Controller
{
    public function index()
    {
        $notaria = AtestiaNotaria::with('actividadVulnerable')->first();
        $actividadClave = $notaria?->actividad_vulnerable_clave ?? '17-XII-A';
        $actividad = $notaria?->actividadVulnerable;
        $esFedatario = in_array($actividadClave, ['17-XII-A', '17-XII-B', '17-XII-D'], true);

        $apartado = $notaria?->perfil_apartado ?? 'A';
        $catalogo = config("atestia.catalogo_actos." . ($apartado === 'B' ? 'B' : 'A'), []);
        $fepCatalogos = config('fep_catalogos', []);

        $actos = AtestiaActo::with(['partes.cliente', 'pagos'])->latest()->paginate(15);
        $clientes = AtestiaCliente::with('personasRelacionadas')
            ->whereNull('vigente_hasta')
            ->orderBy('nombre_razon_social')
            ->get();

        $satCampos = AtestiaSatFormatoCampo::where('actividad_clave', $actividadClave)
            ->orderBy('orden')
            ->get()
            ->groupBy('hoja');

        return view('atestia.actos.index', compact(
            'actos', 'clientes', 'apartado', 'catalogo', 'fepCatalogos',
            'actividad', 'actividadClave', 'esFedatario', 'satCampos'
        ));
    }

    public function store(
        Request $request,
        ActoThresholdAndAccumulationService $thresholdSvc,
        AvisoCalendarService $avisoSvc,
        FepXmlGeneratorService $xmlSvc
    ) {
        $notaria = AtestiaNotaria::firstOrFail();

        $actividadClave = $request->input('actividad_vulnerable_clave')
            ?: ($notaria->actividad_vulnerable_clave ?? '17-XII-A');
        $esFedatario = in_array($actividadClave, ['17-XII-A', '17-XII-B', '17-XII-D'], true);

        $inciso = $request->input('tipo_inciso', 'a');
        $subtipo = $request->input('subtipo');
        $esFormatoFep = $esFedatario && $subtipo && array_key_exists($subtipo, config('fep_catalogos.formatos', []));
        $requiereMontoPositivo = $esFedatario && ! $esFormatoFep && in_array($inciso, ['a', 'd', 'e'], true);

        $data = $request->validate([
            'apartado'                  => 'nullable|in:A,B,G',
            'tipo_inciso'               => 'nullable|in:a,b,c,d,e',
            'subtipo'                   => 'nullable|string|max:64',
            'instrumento_no'            => 'nullable|string|max:64',
            'fecha_otorgamiento'        => 'required|date',
            'valor_precio'              => $requiereMontoPositivo ? 'required|numeric|gt:0' : 'nullable|numeric|min:0',
            'valor_catastral'           => 'nullable|numeric|min:0',
            'valor_comercial'           => 'nullable|numeric|min:0',
            'monto_garantia'            => 'nullable|numeric|min:0',
            'contribuciones_accesorios' => 'nullable|numeric|min:0',
            'monto_comision'            => 'nullable|numeric|min:0',
            'es_primera_venta'          => 'nullable|boolean',
            'excepcion_art27_bis'       => 'nullable|boolean',
            'cliente_id'                => 'required|uuid|exists:atestia_clientes,id',
            'rol_parte'                 => 'required|string|max:32',
            'prioridad'                 => 'nullable|in:1,2',
            'tipo_alerta'               => 'nullable|string|max:8',
            'descripcion_alerta'        => 'nullable|string|max:500',
            'referencia_aviso'          => 'nullable|string|max:64',
            'persona_aviso'             => 'nullable|array',
            'datos_formato'             => 'nullable|array',
        ], [
            'valor_precio.gt'             => 'El monto/precio pactado debe ser mayor a 0 para este tipo de acto.',
            'fecha_otorgamiento.required' => 'La fecha de otorgamiento es obligatoria.',
            'cliente_id.required'         => 'Debes seleccionar un compareciente / cliente.',
        ]);

        // F-10: Bloqueo si el cliente es PM o FID sin Beneficiario Controlador
        $cliente = AtestiaCliente::with('personasRelacionadas')->findOrFail($data['cliente_id']);
        if (in_array($cliente->tipo, ['PM', 'FID'], true)) {
            $tieneBc = $cliente->personasRelacionadas->where('rol', 'BC')->isNotEmpty();
            if (! $tieneBc) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'cliente_id' => "Bloqueo normativo: El cliente {$cliente->nombre_razon_social} ({$cliente->tipo}) no tiene Beneficiario Controlador registrado. Complétalo en Expediente Único antes de registrar actos.",
                    ]);
            }
        }

        $datosFormato = (array) ($data['datos_formato'] ?? []);
        $valorPrecio = (float) ($data['valor_precio'] ?? 0);
        if ($valorPrecio <= 0 && $esFormatoFep) {
            $valorPrecio = (float) (
                $datosFormato['valor_avaluo']
                ?? $datosFormato['monto_operacion']
                ?? $datosFormato['monto_cesion']
                ?? $datosFormato['monto_patrimonio']
                ?? $datosFormato['capital_fijo']
                ?? 0
            );
        }

        $acto = AtestiaActo::create([
            'tenant_id'                  => $notaria->tenant_id,
            'notaria_id'                 => $notaria->id,
            'actividad_vulnerable_clave' => $actividadClave,
            'apartado'                   => $data['apartado'] ?? ($notaria->perfil_apartado ?? 'A'),
            'tipo_inciso'                => $data['tipo_inciso'] ?? 'a',
            'subtipo'                    => $subtipo ?: null,
            'instrumento_no'             => $data['instrumento_no'] ?? null,
            'prioridad'                  => (int) ($data['prioridad'] ?? 1),
            'tipo_alerta'                => $data['tipo_alerta'] ?? '100',
            'descripcion_alerta'         => $data['descripcion_alerta'] ?? null,
            'referencia_aviso'           => $data['referencia_aviso'] ?? null,
            'persona_aviso_json'         => $data['persona_aviso'] ?? null,
            'datos_formato_json'         => ! empty($datosFormato) ? $datosFormato : null,
            'fecha_otorgamiento'         => $data['fecha_otorgamiento'],
            'valor_precio'               => $valorPrecio,
            'valor_catastral'            => $data['valor_catastral'] ?? 0,
            'valor_comercial'            => $data['valor_comercial'] ?? 0,
            'monto_garantia'             => $data['monto_garantia'] ?? 0,
            'contribuciones_accesorios'  => $data['contribuciones_accesorios'] ?? 0,
            'monto_comision'             => $data['monto_comision'] ?? 0,
            'es_primera_venta'           => ! empty($data['es_primera_venta']),
            'excepcion_art27_bis'        => ! empty($data['excepcion_art27_bis']),
            'estado'                     => 'evaluado',
            'created_by'                 => auth()->id(),
        ]);

        AtestiaActoParte::create([
            'acto_id'    => $acto->id,
            'cliente_id' => $data['cliente_id'],
            'rol'        => $data['rol_parte'],
            'monto'      => $valorPrecio,
        ]);

        $eval = $thresholdSvc->evaluateActo($acto);

        app(AtestiaAlertEngineService::class)->evaluateActoAlerts($acto, $cliente);
        app(M10VerificacionService::class)->checkLocalUifList($cliente, $acto);

        if ($esFormatoFep) {
            $xmlSvc->generateAndSave($acto);
        } elseif ($actividadClave === '17-V' && $eval['requiere_aviso']) {
            $vdesXml = app(SatAvisoVdesXmlService::class)->buildVdesXml($acto, $notaria);
            $acto->update([
                'xml_generado'    => $vdesXml,
                'xml_generado_en' => now(),
            ]);
        }

        if ($eval['por_acumulacion']) {
            AtestiaAlerta::create([
                'tenant_id'    => $notaria->tenant_id,
                'notaria_id'   => $notaria->id,
                'acto_id'      => $acto->id,
                'cliente_id'   => $data['cliente_id'],
                'regla_id'     => 'A07',
                'severidad'    => 'ALTA',
                'estado'       => 'nueva',
                'titulo'       => 'Acumulación en 6 meses alcanza umbral de aviso',
                'detalle_json' => $eval,
                'sla_vence_en' => now()->addWeekdays(2),
            ]);
        } elseif ($eval['cerca_umbral']) {
            AtestiaAlerta::create([
                'tenant_id'    => $notaria->tenant_id,
                'notaria_id'   => $notaria->id,
                'acto_id'      => $acto->id,
                'cliente_id'   => $data['cliente_id'],
                'regla_id'     => 'A06',
                'severidad'    => 'MEDIA',
                'estado'       => 'nueva',
                'titulo'       => 'Operación entre 80% y 99% del umbral (posible fraccionamiento)',
                'detalle_json' => $eval,
                'sla_vence_en' => now()->addWeekdays(2),
            ]);
        }

        if ($eval['requiere_aviso'] && $eval['canal']) {
            $avisoSvc->scheduleMonthlyAviso($acto, $eval['canal']);
        }

        $umbralTxt = $eval['umbral_aplicable_umas'] === 0.0
            ? 'Aviso siempre'
            : ($eval['umbral_aplicable_umas'] ? number_format($eval['umbral_aplicable_umas'], 0) . ' UMA' : 'N/A');
        $resultadoTxt = $eval['requiere_aviso']
            ? "GENERA AVISO (canal: {$eval['canal']}, fecha límite: {$eval['fecha_limite_aviso']})"
            : 'NO GENERA AVISO';

        $mensaje = "Acto evaluado ({$eval['inciso']}): {$eval['valor_en_umas']} UMAs · UMA aplicada: $"
            . number_format($eval['uma_aplicada'], 2)
            . " · Umbral: {$umbralTxt} · Resultado: {$resultadoTxt}.";

        if ($esFormatoFep) {
            $mensaje .= ' XML UIF generado automáticamente y listo para descarga.';
        }

        $redirect = redirect()->route('atestia.actos.index')->with('success', $mensaje);

        if ($data['fecha_otorgamiento'] < '2025-07-17') {
            $redirect->with('warning', 'Carga histórica: la fecha de otorgamiento es anterior al 17-jul-2025 (entrada en vigor reforma LFPIORPI). Verifica reglas de carga histórica con el área legal.');
        }

        return $redirect;
    }

    public function downloadXml(string $id, FepXmlGeneratorService $xmlSvc, SatAvisoVdesXmlService $vdesSvc)
    {
        $acto = AtestiaActo::findOrFail($id);
        $xml = $acto->xml_generado;
        if (! $xml) {
            $xml = $acto->actividad_vulnerable_clave === '17-V'
                ? $vdesSvc->buildVdesXml($acto)
                : $xmlSvc->generateAndSave($acto);
        }

        if (! $xml) {
            return back()->with('error', 'Este acto no tiene un formato XML UIF asociado.');
        }

        $inst = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($acto->instrumento_no ?: 'SN'));
        $suffix = $acto->subtipo ?: ($acto->actividad_vulnerable_clave ?: 'aviso');
        $filename = "{$inst}_{$suffix}.xml";

        return response($xml, 200, [
            'Content-Type'        => 'application/xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function confirm(Request $request, string $id)
    {
        $acto = AtestiaActo::with('partes.cliente')->findOrFail($id);

        if ($acto->estado === 'bloqueado_efectivo') {
            return back()->with('error', 'No se puede confirmar un acto bloqueado por intento de pago en efectivo (Art. 32).');
        }

        if ($request->input('accion') === 'abstencion') {
            $request->validate([
                'abstencion_motivo' => 'required|string|min:5|max:500',
            ]);
            $acto->update([
                'estado'            => 'abstencion',
                'abstencion_motivo' => $request->input('abstencion_motivo'),
                'fecha_cierre'      => now(),
            ]);

            return redirect()->route('atestia.actos.index')
                ->with('warning', "Acto {$acto->instrumento_no} cerrado en ABSTENCIÓN (Ley Art. 21).");
        }

        $incompletos = $acto->partes->filter(fn ($p) => $p->cliente && ! $p->cliente->expediente_completo);
        if ($incompletos->isNotEmpty()) {
            $excepcionMotivo = trim((string) $request->input('excepcion_motivo', ''));
            $puedeFirmar = auth()->user()?->hasAnyRole(['super_admin', 'notario', 'representante_encargado', 'administrador']);
            if ($excepcionMotivo === '' || ! $puedeFirmar) {
                return back()->withErrors([
                    'expediente' => 'No se puede cerrar el acto con expediente incompleto sin excepción firmada del notario o registro de abstención (Ley Art. 21).',
                ]);
            }
            $acto->excepcion_firmada_por = auth()->id();
            $acto->excepcion_motivo = $excepcionMotivo;
        }

        $tieneAviso = \App\Models\AtestiaAviso::where('tenant_id', $acto->tenant_id)
            ->get()
            ->contains(fn ($a) => in_array($acto->id, (array) $a->acto_ids, true));

        $nuevoEstado = $tieneAviso ? 'avisado' : 'confirmado';
        $acto->estado = $nuevoEstado;
        $acto->fecha_cierre = now();
        $acto->save();

        return redirect()->route('atestia.actos.index')
            ->with('success', "Acto {$acto->instrumento_no} actualizado a estado: {$nuevoEstado}.");
    }

    public function storePago(Request $request, string $id, CashMonitorService $cashSvc)
    {
        $acto = AtestiaActo::findOrFail($id);

        $data = $request->validate([
            'forma'                => 'required|in:efectivo,transferencia,cheque_caja,cheque,especie,otro',
            'monto'                => 'required|numeric|min:0.01',
            'fecha'                => 'required|date',
            'comprobante_ref'      => 'nullable|string|max:255',
            'tercero_no_vinculado' => 'nullable|boolean',
            'tercero_nombre'       => 'nullable|string|max:255',
        ]);

        $pago = AtestiaPago::create([
            'tenant_id'            => $acto->tenant_id,
            'acto_id'              => $acto->id,
            'forma'                => $data['forma'],
            'monto'                => $data['monto'],
            'fecha'                => $data['fecha'],
            'comprobante_ref'      => $data['comprobante_ref'] ?? null,
            'tercero_no_vinculado' => ! empty($data['tercero_no_vinculado']),
            'tercero_nombre'       => $data['tercero_nombre'] ?? null,
        ]);

        $res = $cashSvc->validatePago($acto, $pago);
        app(AtestiaAlertEngineService::class)->evaluatePagoAlerts($acto, $pago);

        if ($res['bloqueado_art32']) {
            return redirect()->route('atestia.actos.index')
                ->with('error', "BLOQUEO Art. 32 LFPIORPI: El efectivo acumulado supera el tope permitido ({$res['umbral_art32']} UMA). Se generó alerta crítica A08.");
        }

        if (! empty($res['alerta_preventiva_efectivo'])) {
            return redirect()->route('atestia.actos.index')
                ->with('warning', "Pago parcial en efectivo registrado en acto >= {$res['umbral_art32']} UMA. El acto no se bloqueó, pero se generó alerta A08 (ALTA) para revisión.");
        }

        return redirect()->route('atestia.actos.index')
            ->with('success', "Pago registrado correctamente (Acto: {$res['valor_en_umas']} UMA · Umbral Art. 32: {$res['umbral_art32']} UMA · UMA: \${$res['uma_aplicada']}).");
    }
}
