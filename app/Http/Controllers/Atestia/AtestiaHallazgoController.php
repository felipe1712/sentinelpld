<?php

namespace App\Http\Controllers\Atestia;

use App\Http\Controllers\Controller;
use App\Models\AtestiaAccionCorrectiva;
use App\Models\AtestiaAlerta;
use App\Models\AtestiaBitacoraAcceso;
use App\Models\AtestiaHallazgo;
use App\Models\AtestiaNotaria;
use App\Models\User;
use App\Services\Atestia\MultaProyeccionService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AtestiaHallazgoController extends Controller
{
    public function index()
    {
        $hallazgos = AtestiaHallazgo::with(['acciones.responsable', 'proyeccionMulta', 'hallazgoPrevio'])
            ->latest()
            ->paginate(20);

        $proyeccionTotalMax = $hallazgos->getCollection()
            ->whereNotIn('estado', ['cerrado'])
            ->sum(fn ($h) => (float) ($h->proyeccionMulta?->rango_max ?? 0));

        $usuarios = User::where('tenant_id', auth()->user()->tenant_id)->get();

        return view('atestia.hallazgos.index', compact('hallazgos', 'proyeccionTotalMax', 'usuarios'));
    }

    public function store(Request $request, MultaProyeccionService $multaSvc)
    {
        $notaria = AtestiaNotaria::firstOrFail();

        $data = $request->validate([
            'origen'               => 'required|in:auditoria,control_interno,autocorreccion,autoridad',
            'periodo'              => 'required|string|max:16',
            'obligacion_ref'       => 'required|string|max:128',
            'calificacion'         => 'required|in:cumple,cumple_mayoritariamente,cumple_parcialmente,no_cumple,no_aplica',
            'recomendacion_texto'  => 'nullable|string|max:1000',
            'descripcion'          => 'nullable|string|max:2000',
            'evidencia_ref'        => 'nullable|string|max:255',
            'hallazgo_previo_id'   => 'nullable|uuid|exists:atestia_hallazgos,id',
            'supuesto_multa'       => 'nullable|in:art53_i_iv,art53_v,art53_vi_vii',
        ]);

        // Acuerdo Art. 48 (T26): calificaciones no plenas exigen hallazgo o recomendación
        if (in_array($data['calificacion'], ['cumple_parcialmente', 'no_cumple'], true) && empty(trim((string) ($data['descripcion'] ?? '')))) {
            throw ValidationException::withMessages([
                'descripcion' => 'Las calificaciones "Cumple parcialmente" y "No cumple" exigen describir el hallazgo que las sustenta (Acuerdo Art. 48).',
            ]);
        }

        if ($data['calificacion'] === 'cumple_mayoritariamente' && empty(trim((string) ($data['recomendacion_texto'] ?? '')))) {
            throw ValidationException::withMessages([
                'recomendacion_texto' => 'La calificación "Cumple mayoritariamente" exige registrar al menos una recomendación (Acuerdo Art. 48).',
            ]);
        }

        $estado = in_array($data['calificacion'], ['cumple', 'no_aplica'], true) ? 'cerrado' : 'abierto';

        $hallazgo = AtestiaHallazgo::create([
            'tenant_id'           => $notaria->tenant_id,
            'notaria_id'          => $notaria->id,
            'origen'              => $data['origen'],
            'periodo'             => $data['periodo'],
            'obligacion_ref'      => $data['obligacion_ref'],
            'calificacion'        => $data['calificacion'],
            'recomendacion_texto' => $data['recomendacion_texto'] ?? null,
            'descripcion'         => $data['descripcion'] ?? null,
            'evidencia_ref'       => $data['evidencia_ref'] ?? null,
            'estado'              => $estado,
            'hallazgo_previo_id'  => $data['hallazgo_previo_id'] ?? null,
        ]);

        if ($estado !== 'cerrado') {
            $multaSvc->calculateForHallazgo($hallazgo, $data['supuesto_multa'] ?? 'art53_i_iv');
        }

        return redirect()->route('atestia.hallazgos.index')
            ->with('success', "Hallazgo registrado ({$hallazgo->calificacion}).");
    }

    public function storeAccion(Request $request, string $hallazgoId)
    {
        $hallazgo = AtestiaHallazgo::findOrFail($hallazgoId);

        $data = $request->validate([
            'descripcion'      => 'required|string|max:1000',
            'responsable_id'   => 'required|integer|exists:users,id',
            'fecha_compromiso' => 'required|date',
        ]);

        AtestiaAccionCorrectiva::create([
            'tenant_id'        => $hallazgo->tenant_id,
            'hallazgo_id'      => $hallazgo->id,
            'descripcion'      => $data['descripcion'],
            'responsable_id'   => $data['responsable_id'],
            'fecha_compromiso' => $data['fecha_compromiso'],
            'estado'           => 'pendiente',
        ]);

        $hallazgo->update(['estado' => 'en_accion']);

        return redirect()->route('atestia.hallazgos.index')
            ->with('success', 'Acción correctiva asignada. El hallazgo pasó a estado en_accion.');
    }

    public function cerrarAccion(Request $request, string $accionId)
    {
        $accion = AtestiaAccionCorrectiva::with('hallazgo')->findOrFail($accionId);

        $data = $request->validate([
            'evidencia_cierre_ref' => 'required|string|min:3|max:255',
        ], [
            'evidencia_cierre_ref.required' => 'No se puede cerrar una acción correctiva sin evidencia de cierre (T18).',
        ]);

        // T18: Verificada por una persona distinta del responsable
        if ((int) auth()->id() === (int) $accion->responsable_id) {
            throw ValidationException::withMessages([
                'verificacion' => 'La acción correctiva debe ser verificada y cerrada por una persona distinta del responsable asignado (T18).',
            ]);
        }

        $accion->update([
            'estado'               => 'cumplida',
            'evidencia_cierre_ref' => $data['evidencia_cierre_ref'],
            'verificada_por'       => auth()->id(),
            'verificada_en'        => now(),
        ]);

        $pendientes = $accion->hallazgo->acciones()->where('estado', '!=', 'cumplida')->count();
        if ($pendientes === 0) {
            $accion->hallazgo->update(['estado' => 'cerrado']);
        }

        return redirect()->route('atestia.hallazgos.index')
            ->with('success', 'Acción correctiva verificada y cerrada.');
    }

    public function reprogramarAccion(Request $request, string $accionId)
    {
        $accion = AtestiaAccionCorrectiva::findOrFail($accionId);

        if (! auth()->user()?->hasAnyRole(['super_admin', 'notario', 'representante_encargado', 'administrador'])) {
            abort(403, 'La reprogramación de plazos requiere aprobación del notario (T19).');
        }

        $data = $request->validate([
            'nueva_fecha' => 'required|date|after:today',
            'motivo'      => 'required|string|min:5|max:500',
        ]);

        $hist = (array) $accion->reprogramaciones_json;
        $hist[] = [
            'fecha_anterior' => $accion->fecha_compromiso?->toDateString(),
            'fecha_nueva'    => $data['nueva_fecha'],
            'motivo'         => $data['motivo'],
            'aprobado_por'   => auth()->id(),
            'en'             => now()->toIso8601String(),
        ];

        $accion->update([
            'fecha_compromiso'      => $data['nueva_fecha'],
            'estado'                => 'reprogramada',
            'reprogramaciones_json' => $hist,
        ]);

        AtestiaBitacoraAcceso::create([
            'tenant_id'   => $accion->tenant_id,
            'usuario_id'  => auth()->id(),
            'objeto_tipo' => 'accion_correctiva',
            'objeto_id'   => $accion->id,
            'accion'      => 'reprogramacion_plazo',
            'ip'          => $request->ip(),
            'user_agent'  => $request->userAgent(),
            'created_at'  => now(),
        ]);

        return redirect()->route('atestia.hallazgos.index')
            ->with('success', 'Plazo de acción correctiva reprogramado y registrado en bitácora.');
    }

    /**
     * Marca acciones vencidas y dispara alerta A20 (<= 5 días o vencidas, T17).
     */
    public function checkOverdue(int $tenantId): int
    {
        $acciones = AtestiaAccionCorrectiva::with('hallazgo')
            ->where('tenant_id', $tenantId)
            ->whereIn('estado', ['pendiente', 'en_proceso', 'reprogramada'])
            ->whereDate('fecha_compromiso', '<=', now()->addDays(5)->toDateString())
            ->get();

        $alertas = 0;
        foreach ($acciones as $accion) {
            $vencida = $accion->fecha_compromiso->lt(now()->startOfDay());
            if ($vencida) {
                $accion->update(['estado' => 'vencida']);
                $accion->hallazgo?->update(['estado' => 'vencido']);
            }

            AtestiaAlerta::create([
                'tenant_id'    => $accion->tenant_id,
                'notaria_id'   => $accion->hallazgo->notaria_id,
                'regla_id'     => 'A20',
                'es_orpi'      => false,
                'severidad'    => 'ALTA',
                'estado'       => 'nueva',
                'titulo'       => $vencida
                    ? 'Acción correctiva vencida (M11)'
                    : 'Acción correctiva próxima a vencer (≤ 5 días) (M11)',
                'detalle_json' => [
                    'hallazgo_id'      => $accion->hallazgo_id,
                    'accion_id'        => $accion->id,
                    'fecha_compromiso' => $accion->fecha_compromiso->toDateString(),
                ],
                'sla_vence_en' => now()->addWeekdays(2),
            ]);
            $alertas++;
        }

        return $alertas;
    }
}
