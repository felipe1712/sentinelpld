<?php

namespace App\Http\Controllers\Atestia;

use App\Http\Controllers\Controller;
use App\Models\AtestiaAlerta;
use App\Models\AtestiaBitacoraAcceso;
use App\Models\AtestiaCliente;
use App\Models\AtestiaCumplimientoRegistro;
use App\Models\AtestiaGradoRiesgo;
use App\Models\AtestiaHallazgo;
use App\Models\AtestiaNotaria;
use App\Services\Atestia\AtestiaNotariaEbrService;
use App\Services\Atestia\ExplicacionGradoService;
use Illuminate\Http\Request;

class AtestiaAuditoriaController extends Controller
{
    public function index(
        Request $request,
        AtestiaNotariaEbrService $ebrService,
        ExplicacionGradoService $explicacionSvc
    ) {
        $notaria = AtestiaNotaria::firstOrFail();

        // T11: Todo acceso del auditor o exportación queda registrado en bitácora inmutable
        AtestiaBitacoraAcceso::create([
            'tenant_id'   => $notaria->tenant_id,
            'usuario_id'  => auth()->id(),
            'objeto_tipo' => 'paquete_auditoria',
            'objeto_id'   => (string) $notaria->id,
            'accion'      => 'consulta_solo_lectura',
            'ip'          => $request->ip(),
            'user_agent'  => $request->userAgent(),
            'created_at'  => now(),
        ]);

        $ebrInstitucional = $ebrService->generateInstitutionalReport($notaria);
        $muestraClientes = AtestiaCliente::with('ultimoGradoRiesgo')->whereNull('vigente_hasta')->latest()->limit(20)->get();
        $historialGrados = AtestiaGradoRiesgo::latest('calculado_en')->limit(30)->get();
        $alertasResumen = AtestiaAlerta::latest()->limit(30)->get();
        $bitacora = AtestiaBitacoraAcceso::latest('created_at')->limit(30)->get();
        $hallazgosM11 = AtestiaHallazgo::with(['acciones', 'proyeccionMulta', 'hallazgoPrevio'])->latest()->get();

        $totalAlertas = AtestiaAlerta::count();
        $cerradasEnSla = AtestiaAlerta::whereNotNull('cerrada_en')
            ->whereColumn('cerrada_en', '<=', 'sla_vence_en')
            ->count();
        $capacitacionesVigentes = AtestiaCumplimientoRegistro::where('tipo', 'capacitacion_f08')->count();

        $efectividadControles = [
            'alertas_total'           => $totalAlertas,
            'alertas_cerradas_en_sla' => $cerradasEnSla,
            'tasa_sla_pct'            => $totalAlertas > 0 ? round(($cerradasEnSla / $totalAlertas) * 100, 2) : 100.0,
            'capacitaciones_f08'      => $capacitacionesVigentes,
        ];

        $explicacionesMuestra = $muestraClientes
            ->filter(fn ($c) => $c->ultimoGradoRiesgo !== null)
            ->map(fn ($c) => $explicacionSvc->buildPayload($c, $c->ultimoGradoRiesgo))
            ->values();

        $plantillaDictamenArt47 = [
            '1_presentacion' => [
                'sujeto_obligado' => $notaria->titular,
                'rfc'             => $notaria->rfc,
                'apartado'        => $notaria->perfil_apartado,
            ],
            '2_objeto'                  => 'Insumos de solo lectura para evaluación de cumplimiento LFPIORPI y Acuerdo 115/2026 (Arts. 42 a 51). El dictamen lo emite el auditor independiente.',
            '3_volumen_y_muestreo'      => ['total_actos_12m' => $ebrInstitucional['total_actos_12m'], 'muestra_clientes' => $muestraClientes->count()],
            '4_proceso_y_efectividad'   => $efectividadControles,
            '5_hallazgos_y_seguimiento' => $hallazgosM11,
            '6_resultados_cumplimiento' => $hallazgosM11->groupBy('calificacion')->map->count(),
            '7_acciones_y_recomendaciones' => $hallazgosM11->pluck('acciones')->flatten(1),
        ];

        if ($request->boolean('export_json')) {
            return response()->json([
                'nota_alcance'             => 'Insumos de solo lectura para dictamen Art. 47. El dictamen lo emite el auditor independiente.',
                'plantilla_art47'          => $plantillaDictamenArt47,
                'ebr_institucional'        => $ebrInstitucional,
                'explicaciones_muestra'    => $explicacionesMuestra,
                'efectividad_controles'    => $efectividadControles,
                'muestra_clientes'         => $muestraClientes->map(fn ($c) => ['id' => $c->id, 'tipo' => $c->tipo, 'nombre' => $c->nombre_razon_social, 'version' => $c->version]),
                'historial_grados'         => $historialGrados,
                'alertas_resumen'          => $alertasResumen,
            ]);
        }

        return view('atestia.auditoria.index', compact(
            'notaria', 'ebrInstitucional', 'muestraClientes', 'historialGrados',
            'alertasResumen', 'bitacora', 'hallazgosM11', 'efectividadControles', 'plantillaDictamenArt47'
        ));
    }
}
