<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AtestiaActo;
use App\Models\AtestiaActoParte;
use App\Models\AtestiaAlerta;
use App\Models\AtestiaAviso;
use App\Models\AtestiaCliente;
use App\Models\AtestiaNotaria;
use App\Models\AtestiaPago;
use App\Services\Atestia\ActoThresholdAndAccumulationService;
use App\Services\Atestia\AtestiaAlertEngineService;
use App\Services\Atestia\AtestiaEbrScoringService;
use App\Services\Atestia\AvisoCalendarService;
use App\Services\Atestia\CashMonitorService;
use App\Services\Pld\PldCryptoService;
use Illuminate\Http\Request;

class AtestiaV2ApiController extends Controller
{
    public function storeCliente(Request $request, PldCryptoService $crypto, AtestiaEbrScoringService $ebr)
    {
        $tenantId = (int) $request->attributes->get('tenant_id');
        $notaria = AtestiaNotaria::withoutGlobalScopes()->where('tenant_id', $tenantId)->firstOrFail();

        $data = $request->validate([
            'tipo'                => 'required|in:PF,PM,FID,OTRA',
            'nombre_razon_social' => 'required|string|max:255',
            'rfc'                 => 'nullable|string|max:13',
            'curp'                => 'nullable|string|max:18',
            'tipo_identificacion' => 'nullable|string|max:64',
        ]);

        if (! empty($data['tipo_identificacion']) && str_contains(strtolower($data['tipo_identificacion']), 'cedula')) {
            return response()->json(['error' => 'La cédula profesional no es identificación válida.'], 422);
        }

        $rfc = strtoupper(trim((string) ($data['rfc'] ?? '')));
        $curp = strtoupper(trim((string) ($data['curp'] ?? '')));

        $cliente = AtestiaCliente::create([
            'tenant_id'           => $tenantId,
            'notaria_id'          => $notaria->id,
            'tipo'                => $data['tipo'],
            'nombre_razon_social' => $data['nombre_razon_social'],
            'rfc_cifrado'         => $rfc !== '' ? $crypto->encrypt($rfc) : null,
            'rfc_bindex'          => $rfc !== '' ? $crypto->blindIndex($rfc) : null,
            'curp_cifrado'        => $curp !== '' ? $crypto->encrypt($curp) : null,
            'tipo_identificacion' => $data['tipo_identificacion'] ?? null,
            'esquema_anexo_ver'   => '2026-11-30',
            'expediente_completo' => $rfc !== '' || $curp !== '',
        ]);

        $grado = $ebr->evaluateCliente($cliente, []);

        return response()->json([
            'cliente' => ['id' => $cliente->id, 'nombre' => $cliente->nombre_razon_social, 'tipo' => $cliente->tipo],
            'grado'   => ['valor' => $grado->valor, 'puntaje' => $grado->puntaje],
        ], 201);
    }

    public function storeActo(
        Request $request,
        ActoThresholdAndAccumulationService $thresholdSvc,
        AvisoCalendarService $avisoSvc,
        AtestiaAlertEngineService $alertEngine
    ) {
        $tenantId = (int) $request->attributes->get('tenant_id');
        $notaria = AtestiaNotaria::withoutGlobalScopes()->where('tenant_id', $tenantId)->firstOrFail();

        $data = $request->validate([
            'apartado'           => 'required|in:A,B',
            'tipo_inciso'        => 'required|in:a,b,c,d,e',
            'instrumento_no'     => 'nullable|string|max:64',
            'fecha_otorgamiento' => 'required|date',
            'valor_precio'       => 'nullable|numeric|min:0',
            'valor_catastral'    => 'nullable|numeric|min:0',
            'cliente_id'         => 'required|uuid|exists:atestia_clientes,id',
            'rol_parte'          => 'required|string|max:32',
        ]);

        $cliente = AtestiaCliente::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->findOrFail($data['cliente_id']);

        $acto = AtestiaActo::create([
            'tenant_id'          => $tenantId,
            'notaria_id'         => $notaria->id,
            'apartado'           => $data['apartado'],
            'tipo_inciso'        => $data['tipo_inciso'],
            'instrumento_no'     => $data['instrumento_no'] ?? null,
            'fecha_otorgamiento' => $data['fecha_otorgamiento'],
            'valor_precio'       => $data['valor_precio'] ?? 0,
            'valor_catastral'    => $data['valor_catastral'] ?? 0,
            'estado'             => 'evaluado',
        ]);

        AtestiaActoParte::create([
            'acto_id'    => $acto->id,
            'cliente_id' => $cliente->id,
            'rol'        => $data['rol_parte'],
            'monto'      => $data['valor_precio'] ?? 0,
        ]);

        $eval = $thresholdSvc->evaluateActo($acto);
        $alertEngine->evaluateActoAlerts($acto, $cliente);
        if ($eval['requiere_aviso'] && $eval['canal']) {
            $avisoSvc->scheduleMonthlyAviso($acto, $eval['canal']);
        }

        return response()->json(['acto_id' => $acto->id, 'evaluacion' => $eval], 201);
    }

    public function storePago(Request $request, CashMonitorService $cashSvc, AtestiaAlertEngineService $alertEngine)
    {
        $tenantId = (int) $request->attributes->get('tenant_id');

        $data = $request->validate([
            'acto_id'              => 'required|uuid|exists:atestia_actos,id',
            'forma'                => 'required|in:efectivo,transferencia,cheque_caja,cheque,especie,otro',
            'monto'                => 'required|numeric|min:0.01',
            'fecha'                => 'required|date',
            'comprobante_ref'      => 'nullable|string|max:255',
            'tercero_no_vinculado' => 'nullable|boolean',
        ]);

        $acto = AtestiaActo::withoutGlobalScopes()->where('tenant_id', $tenantId)->findOrFail($data['acto_id']);

        $pago = AtestiaPago::create([
            'tenant_id'            => $tenantId,
            'acto_id'              => $acto->id,
            'forma'                => $data['forma'],
            'monto'                => $data['monto'],
            'fecha'                => $data['fecha'],
            'comprobante_ref'      => $data['comprobante_ref'] ?? null,
            'tercero_no_vinculado' => ! empty($data['tercero_no_vinculado']),
        ]);

        $res = $cashSvc->validatePago($acto, $pago);
        $alertEngine->evaluatePagoAlerts($acto, $pago);

        return response()->json(['pago_id' => $pago->id, 'validacion' => $res], 201);
    }

    public function listAlertas(Request $request)
    {
        $tenantId = (int) $request->attributes->get('tenant_id');
        return response()->json(
            AtestiaAlerta::withoutGlobalScopes()->where('tenant_id', $tenantId)->latest()->limit(50)->get()
        );
    }

    public function listAvisos(Request $request)
    {
        $tenantId = (int) $request->attributes->get('tenant_id');
        return response()->json(
            AtestiaAviso::withoutGlobalScopes()->where('tenant_id', $tenantId)->latest()->limit(50)->get()
        );
    }
}
