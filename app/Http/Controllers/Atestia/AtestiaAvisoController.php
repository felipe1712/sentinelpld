<?php

namespace App\Http\Controllers\Atestia;

use App\Http\Controllers\Controller;
use App\Models\AtestiaActo;
use App\Models\AtestiaAviso;
use App\Models\AtestiaNotaria;
use App\Services\Atestia\AvisoCalendarService;
use App\Services\Atestia\SatAvisoVdesXmlService;
use App\Services\Pld\PldCryptoService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AtestiaAvisoController extends Controller
{
    public function index(AvisoCalendarService $calendarSvc)
    {
        $notaria = AtestiaNotaria::first();
        $avisos = AtestiaAviso::orderBy('fecha_limite')->paginate(20);

        $allActoIds = $avisos->getCollection()
            ->flatMap(fn ($a) => (array) $a->acto_ids)
            ->unique()
            ->values();

        $actosById = AtestiaActo::with('partes.cliente')
            ->whereIn('id', $allActoIds)
            ->get()
            ->keyBy('id');

        $facilidadRfc = $notaria
            ? $calendarSvc->calculateFechaLimiteConFacilidadRfc(now(), $notaria->rfc)
            : null;

        return view('atestia.avisos.index', compact('avisos', 'actosById', 'notaria', 'facilidadRfc'));
    }

    public function downloadInformeEnCeros(Request $request, SatAvisoVdesXmlService $vdesSvc)
    {
        $notaria = AtestiaNotaria::firstOrFail();
        $mes = preg_replace('/[^0-9]/', '', (string) $request->query('mes', now()->format('Ym')));
        if (strlen($mes) !== 6) {
            $mes = now()->format('Ym');
        }

        $xml = $vdesSvc->buildInformeEnCerosXml($notaria, $mes);

        return response($xml, 200, [
            'Content-Type'        => 'application/xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"InformeEnCeros_{$notaria->rfc}_{$mes}.xml\"",
        ]);
    }

    public function registerAcuse(Request $request, string $id, PldCryptoService $crypto)
    {
        $aviso = AtestiaAviso::findOrFail($id);

        $data = $request->validate([
            'acuse_folio' => 'required|string|max:120',
        ]);

        $aviso->update([
            'acuse_folio'   => $data['acuse_folio'],
            'acuse_cifrado' => $crypto->encrypt(json_encode([
                'folio'         => $data['acuse_folio'],
                'registrado_en' => now()->toIso8601String(),
                'usuario_id'    => auth()->id(),
            ])),
            'estado'        => 'presentado',
            'presentado_en' => now(),
        ]);

        return redirect()->route('atestia.avisos.index')
            ->with('success', 'Folio y acuse cifrado registrados.');
    }
}
