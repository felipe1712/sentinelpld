<?php

namespace App\Services\Atestia;

use App\Models\AtestiaActo;
use App\Models\AtestiaNotaria;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;

class SatAvisoVdesXmlService
{
    public const NS_DES = 'http://www.uif.shcp.gob.mx/recepcion/des';

    /**
     * Genera el XML de Aviso para Fracción V - Desarrollo Inmobiliario (V_des)
     * mapeando las 7 secciones de datos_formato_json[v_des].
     */
    public function buildVdesXml(AtestiaActo $acto, ?AtestiaNotaria $notaria = null): string
    {
        $notaria ??= AtestiaNotaria::find($acto->notaria_id);
        $fechaOp = $acto->fecha_otorgamiento ? Carbon::parse($acto->fecha_otorgamiento) : now();
        $d = (array) ($acto->datos_formato_json['v_des'] ?? $acto->datos_formato_json ?? []);

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;

        $archivo = $doc->createElementNS(self::NS_DES, 'archivo');
        $doc->appendChild($archivo);

        $informe = $this->el($doc, $archivo, 'informe');
        $this->el($doc, $informe, 'mes_reportado', (string) ($d['Aviso']['periodo_aaaamm'] ?? $fechaOp->format('Ym')));

        $sujeto = $this->el($doc, $informe, 'sujeto_obligado');
        if ($notaria && ! empty($notaria->entidad_colegiada)) {
            $this->el($doc, $sujeto, 'clave_entidad_colegiada', strtoupper(trim($notaria->entidad_colegiada)));
        }
        $this->el($doc, $sujeto, 'clave_sujeto_obligado', strtoupper(trim((string) ($d['Aviso']['rfc'] ?? $notaria?->rfc ?? 'XAXX010101000'))));
        $this->el($doc, $sujeto, 'clave_actividad', 'DIN');

        $aviso = $this->el($doc, $informe, 'aviso');
        $this->el($doc, $aviso, 'referencia_aviso', (string) ($d['Aviso']['referencia'] ?? $acto->referencia_aviso ?: ($acto->instrumento_no ?: $fechaOp->format('Ym'))));
        $this->el($doc, $aviso, 'prioridad', (string) ($d['Aviso']['prioridad'] ?? $acto->prioridad ?: 1));

        $alerta = $this->el($doc, $aviso, 'alerta');
        $this->el($doc, $alerta, 'tipo_alerta', (string) ($d['Aviso']['tipo_de_alerta'] ?? $acto->tipo_alerta ?: '100'));
        if (! empty($d['Aviso']['descripcion_de_alerta'] ?? $acto->descripcion_alerta)) {
            $this->el($doc, $alerta, 'descripcion_alerta', strtoupper(trim((string) ($d['Aviso']['descripcion_de_alerta'] ?? $acto->descripcion_alerta))));
        }

        $detalle = $this->el($doc, $aviso, 'detalle_operaciones');
        $datosOp = $this->el($doc, $detalle, 'datos_operacion');
        $this->el($doc, $datosOp, 'fecha_operacion', (string) ($d['Aviso']['fecha_de_las_aportaciones'] ?? $fechaOp->format('Ymd')));
        $this->el($doc, $datosOp, 'tipo_operacion', '1601');

        // Subsecciones de V_des (Aviso/Desarrollo, RecPropios, Socios, Terceros, PrestamoFin, PrestamoNoFin, FinBursatil)
        $secciones = ['Aviso', 'RecPropios', 'Socios', 'Terceros', 'PrestamoFin', 'PrestamoNoFin', 'FinBursatil'];
        foreach ($secciones as $sec) {
            $secData = (array) ($d[$sec] ?? []);
            if (empty($secData)) {
                continue;
            }
            $secNode = $this->el($doc, $datosOp, strtolower($sec));
            foreach ($secData as $k => $v) {
                if ($v === null || $v === '') {
                    continue;
                }
                $tag = preg_replace('/[^a-z0-9_]/i', '_', (string) $k);
                if (is_numeric($tag[0] ?? '')) {
                    $tag = 'campo_' . $tag;
                }
                $this->el($doc, $secNode, $tag, (string) $v);
            }
        }

        return $doc->saveXML();
    }

    /**
     * Genera el XML de Informe en ceros (0-InformeEnCeros / Anexo 14) para 17-V.
     */
    public function buildInformeEnCerosXml(AtestiaNotaria $notaria, string $mesReportado): string
    {
        return app(Anexo12AXmlService::class)->buildAnexo14SinActosXml($notaria, $mesReportado);
    }

    protected function el(DOMDocument $doc, DOMElement $parent, string $name, ?string $value = null): DOMElement
    {
        $node = $value !== null
            ? $doc->createElement($name, htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8'))
            : $doc->createElement($name);
        $parent->appendChild($node);
        return $node;
    }
}
