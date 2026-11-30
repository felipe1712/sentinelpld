<?php

namespace App\Http\Controllers\Atestia;

use App\Http\Controllers\Controller;
use App\Models\AtestiaCliente;
use App\Models\AtestiaIndicadorDef;
use App\Models\AtestiaMetodologia;
use App\Models\AtestiaNotaria;
use App\Services\Atestia\AtestiaMetodologiaService;
use App\Services\Atestia\ExplicacionGradoService;
use Illuminate\Http\Request;

class AtestiaMetodologiaController extends Controller
{
    public function index(AtestiaMetodologiaService $service)
    {
        $notaria = AtestiaNotaria::firstOrFail();
        $publicada = $service->getOrSeedPublished($notaria, auth()->id());
        $versiones = AtestiaMetodologia::where('notaria_id', $notaria->id)
            ->latest()
            ->get();

        return view('atestia.metodologia.index', compact('notaria', 'publicada', 'versiones'));
    }

    public function createVersion(Request $request, AtestiaMetodologiaService $service)
    {
        $data = $request->validate([
            'source_id'    => 'required|uuid|exists:atestia_metodologias,id',
            'version'      => 'required|string|max:32',
            'notas_cambio' => 'required|string|min:5|max:500',
        ]);

        $source = AtestiaMetodologia::findOrFail($data['source_id']);
        $nueva = $service->cloneAsNewVersion($source, $data['version'], $data['notas_cambio']);

        return redirect()->route('atestia.metodologia.index')
            ->with('success', "Nueva versión de metodología {$nueva->version} creada en borrador. Los resultados históricos permanecen intactos.");
    }

    public function updateIndicador(Request $request, int $id)
    {
        $indicador = AtestiaIndicadorDef::findOrFail($id);
        $data = $request->validate([
            'peso'                => 'required|numeric|min:0|max:100',
            'criterio_valoracion' => 'nullable|string|max:1000',
            'justificacion_peso'  => 'nullable|string|max:1000',
            'fuente_dato'         => 'nullable|string|max:255',
            'aprobar'             => 'nullable|boolean',
        ]);

        $indicador->update([
            'peso'                => $data['peso'],
            'criterio_valoracion' => $data['criterio_valoracion'] ?? null,
            'justificacion_peso'  => $data['justificacion_peso'] ?? null,
            'fuente_dato'         => $data['fuente_dato'] ?? null,
            'aprobado_por'        => ! empty($data['aprobar']) ? auth()->id() : null,
            'aprobado_en'         => ! empty($data['aprobar']) ? now() : null,
        ]);

        return back()->with('success', "Indicador {$indicador->clave} actualizado.");
    }

    public function publish(string $id, AtestiaMetodologiaService $service)
    {
        $metodologia = AtestiaMetodologia::findOrFail($id);
        $service->publish($metodologia, auth()->user());

        return redirect()->route('atestia.metodologia.index')
            ->with('success', "Metodología {$metodologia->version} publicada correctamente.");
    }

    public function explicacionGrado(string $clienteId, ExplicacionGradoService $service)
    {
        $cliente = AtestiaCliente::with('ultimoGradoRiesgo')->findOrFail($clienteId);
        $grado = $cliente->ultimoGradoRiesgo;

        if (! $grado) {
            return response()->json(['error' => 'El cliente aún no tiene grado de riesgo calculado.'], 404);
        }

        return response()->json($service->buildPayload($cliente, $grado));
    }
}
