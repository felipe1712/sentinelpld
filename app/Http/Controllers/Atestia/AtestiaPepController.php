<?php

namespace App\Http\Controllers\Atestia;

use App\Http\Controllers\Controller;
use App\Models\AtestiaCliente;
use App\Models\AtestiaPep;
use App\Models\AtestiaVinculoPep;
use App\Services\Atestia\AtestiaEbrScoringService;
use Illuminate\Http\Request;

class AtestiaPepController extends Controller
{
    public function storeVinculo(Request $request, string $clienteId, AtestiaEbrScoringService $ebr)
    {
        $cliente = AtestiaCliente::findOrFail($clienteId);

        $data = $request->validate([
            'pep_nombre'       => 'required|string|max:255',
            'ambito'           => 'required|in:nacional,extranjera',
            'cargo'            => 'required|string|max:255',
            'tipo'             => 'required|in:conyuge,concubino,pariente_consanguineo,pariente_afinidad,socio_patrimonial',
            'grado_parentesco' => 'nullable|integer|min:0|max:2',
            'base_patrimonial' => 'nullable|string|max:255',
            'evidencia_ref'    => 'nullable|string|max:255',
            'declarado_por'    => 'nullable|in:cliente,verificacion,notario',
            'analisis_texto'   => 'nullable|string|max:1000',
            'estado'           => 'required|in:confirmado,por_confirmar,descartado',
        ]);

        if ($data['estado'] === 'por_confirmar' && empty(trim((string) ($data['analisis_texto'] ?? '')))) {
            return back()->withErrors([
                'analisis_texto' => 'Un vínculo PEP por confirmar exige análisis escrito obligatorio (CC-02 / T21).',
            ])->withInput();
        }

        $pep = AtestiaPep::create([
            'tenant_id'       => $cliente->tenant_id,
            'cliente_id'      => $cliente->id,
            'nombre_completo' => $data['pep_nombre'],
            'ambito'          => $data['ambito'],
            'cargo'           => $data['cargo'],
            'fuente'          => $data['declarado_por'] ?? 'cliente',
            'fecha_consulta'  => now()->toDateString(),
        ]);

        AtestiaVinculoPep::create([
            'tenant_id'        => $cliente->tenant_id,
            'cliente_id'       => $cliente->id,
            'pep_id'           => $pep->id,
            'tipo'             => $data['tipo'],
            'grado_parentesco' => $data['grado_parentesco'] ?? null,
            'base_patrimonial' => $data['base_patrimonial'] ?? null,
            'evidencia_ref'    => $data['evidencia_ref'] ?? null,
            'declarado_por'    => $data['declarado_por'] ?? 'cliente',
            'analisis_texto'   => $data['analisis_texto'] ?? null,
            'estado'           => $data['estado'],
            'vigente_desde'    => now()->toDateString(),
            'revisado_en'      => now(),
        ]);

        $ebr->evaluateCliente($cliente, [], [], [], null, 'vinculo_pep');

        return back()->with('success', "Vínculo PEP registrado ({$data['estado']}) y grado de riesgo actualizado.");
    }
}
