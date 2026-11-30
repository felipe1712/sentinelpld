<?php

namespace App\Services\Atestia;

use App\Models\AtestiaActo;
use App\Models\AtestiaAviso;
use App\Models\AtestiaNotaria;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;

class Anexo12AXmlService
{
    /**
     * Construye el XML conforme al esquema estructural del Anexo 12-A (DOF 24-sep-2026)
     * reutilizando la lógica de ramas de FepXmlGeneratorService y añadiendo soporte para
     * <modificatorio>, <beneficiario_controlador> y <acumulacion>.
     */
    public function buildAnexo12AXml(
        AtestiaActo $acto,
        ?AtestiaNotaria $notaria = null,
        ?AtestiaAviso $aviso = null,
        bool $acumulacion = false
    ): string {
        $notaria ??= AtestiaNotaria::find($acto->notaria_id);

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;

        $archivo = $doc->createElement('archivo');
        $doc->appendChild($archivo);

        $informe = $this->el($doc, $archivo, 'informe');
        $fechaOp = $acto->fecha_otorgamiento ? Carbon::parse($acto->fecha_otorgamiento) : now();
        $this->el($doc, $informe, 'mes_reportado', $fechaOp->format('Ym'));

        $sujeto = $this->el($doc, $informe, 'sujeto_obligado');
        if ($notaria && ! empty($notaria->entidad_colegiada)) {
            $this->el($doc, $sujeto, 'clave_entidad_colegiada', strtoupper(trim($notaria->entidad_colegiada)));
        }
        $this->el($doc, $sujeto, 'clave_sujeto_obligado', strtoupper(trim($notaria?->rfc ?? 'XAXX010101000')));
        $this->el($doc, $sujeto, 'clave_actividad', 'FEP');

        $avisoEl = $this->el($doc, $informe, 'aviso');
        $this->el($doc, $avisoEl, 'referencia_aviso', $acto->referencia_aviso ?: ($acto->instrumento_no ?: $fechaOp->format('Ym')));

        if ($aviso && $aviso->es_modificatorio) {
            $modEl = $this->el($doc, $avisoEl, 'modificatorio');
            $this->el($doc, $modEl, 'folio_modificacion', (string) ($aviso->folio_modificacion ?: $fechaOp->format('Y') . '-1'));
            $this->el($doc, $modEl, 'descripcion_modificacion', strtoupper(trim((string) ($aviso->descripcion_modificacion ?: 'MODIFICACION DE AVISO'))));
        }

        $this->el($doc, $avisoEl, 'prioridad', (string) ($acto->prioridad ?: 1));

        $alerta = $this->el($doc, $avisoEl, 'alerta');
        $this->el($doc, $alerta, 'tipo_alerta', (string) ($acto->tipo_alerta ?: '100'));
        if (! empty($acto->descripcion_alerta)) {
            $this->el($doc, $alerta, 'descripcion_alerta', strtoupper(trim($acto->descripcion_alerta)));
        }

        $pa = (array) $acto->persona_aviso_json;
        $personaAviso = $this->el($doc, $avisoEl, 'persona_aviso');
        $this->el($doc, $personaAviso, 'nombre', strtoupper(trim((string) ($pa['nombre'] ?? 'SIN NOMBRE'))));
        $this->el($doc, $personaAviso, 'apellido_paterno', strtoupper(trim((string) ($pa['apellido_paterno'] ?? 'SIN APELLIDO'))));
        $this->el($doc, $personaAviso, 'apellido_materno', strtoupper(trim((string) ($pa['apellido_materno'] ?? 'SIN APELLIDO'))));
        if (! empty($pa['fecha_nacimiento'])) {
            $this->el($doc, $personaAviso, 'fecha_nacimiento', Carbon::parse($pa['fecha_nacimiento'])->format('Ymd'));
        }
        if (! empty($pa['rfc'])) {
            $this->el($doc, $personaAviso, 'rfc', strtoupper(trim($pa['rfc'])));
        }
        if (! empty($pa['curp'])) {
            $this->el($doc, $personaAviso, 'curp', strtoupper(trim($pa['curp'])));
        }

        $detalle = $this->el($doc, $avisoEl, 'detalle_operaciones');
        $datosOp = $this->el($doc, $detalle, 'datos_operacion');
        $this->el($doc, $datosOp, 'instrumento_publico', (string) ($acto->instrumento_no ?: 'S/N'));
        $this->el($doc, $datosOp, 'fecha_operacion', $fechaOp->format('Ymd'));

        $tipoActividad = $this->el($doc, $datosOp, 'tipo_actividad');
        $d = (array) $acto->datos_formato_json;

        // Reutilizar el builder de ramas desde FepXmlGeneratorService sobre el nodo tipo_actividad
        $fepBuilder = app(FepXmlGeneratorService::class);
        $branchXml = $fepBuilder->buildXml($acto, $notaria);
        $branchDoc = new DOMDocument();
        if (@$branchDoc->loadXML($branchXml)) {
            $branchNode = $branchDoc->getElementsByTagName('tipo_actividad')->item(0);
            if ($branchNode) {
                foreach ($branchNode->childNodes as $child) {
                    $imported = $this->importWithoutNamespace($doc, $child);
                    if ($imported) {
                        $tipoActividad->appendChild($imported);
                    }
                }
            }
        }

        $this->el($doc, $avisoEl, 'acumulacion', $acumulacion ? 'SI' : 'NO');

        return $doc->saveXML();
    }

    /**
     * Valida un XML contra Anexo_12A_estructural.xsd.
     *
     * @return array{valid: bool, errors: array<int, string>}
     */
    public function validateAgainstXsd(string $xml): array
    {
        $xsdPath = database_path('data/pld_schemas/Anexo_12A_estructural.xsd');
        if (! file_exists($xsdPath)) {
            return ['valid' => false, 'errors' => ['No se encontró Anexo_12A_estructural.xsd']];
        }

        $prev = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $doc = new DOMDocument();
        $loaded = @$doc->loadXML($xml);
        $valid = $loaded && @$doc->schemaValidate($xsdPath);

        $errors = [];
        foreach (libxml_get_errors() as $err) {
            $errors[] = trim($err->message) . " (línea {$err->line})";
        }
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return ['valid' => $valid, 'errors' => $errors];
    }

    /**
     * Genera el Informe en ceros / sin actos del mes (Anexo 14).
     */
    public function buildAnexo14SinActosXml(AtestiaNotaria $notaria, string $mesReportado): string
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;

        $archivo = $doc->createElement('archivo');
        $doc->appendChild($archivo);

        $informe = $this->el($doc, $archivo, 'informe');
        $this->el($doc, $informe, 'mes_reportado', $mesReportado);

        $sujeto = $this->el($doc, $informe, 'sujeto_obligado');
        $this->el($doc, $sujeto, 'clave_sujeto_obligado', strtoupper(trim($notaria->rfc)));
        $this->el($doc, $sujeto, 'clave_actividad', 'FEP');

        return $doc->saveXML();
    }

    protected function importWithoutNamespace(DOMDocument $targetDoc, \DOMNode $node): ?\DOMNode
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return $targetDoc->createTextNode($node->nodeValue);
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return null;
        }

        $newEl = $targetDoc->createElement($node->localName);
        foreach ($node->childNodes as $child) {
            $importedChild = $this->importWithoutNamespace($targetDoc, $child);
            if ($importedChild) {
                $newEl->appendChild($importedChild);
            }
        }
        return $newEl;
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
