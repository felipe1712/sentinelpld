<?php

namespace App\Services\Atestia;

use App\Models\AtestiaActo;
use App\Models\AtestiaNotaria;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;

class FepXmlGeneratorService
{
    public const NS_FEP = 'http://www.uif.shcp.gob.mx/recepcion/fep';
    public const NS_XSI = 'http://www.w3.org/2001/XMLSchema-instance';
    public const SCHEMA_LOC = 'http://www.uif.shcp.gob.mx/recepcion/fep fep.xsd';

    public function generateAndSave(AtestiaActo $acto): ?string
    {
        $subtipo = $acto->subtipo;
        if (! $subtipo || ! array_key_exists($subtipo, config('fep_catalogos.formatos', []))) {
            return null;
        }

        $notaria = AtestiaNotaria::find($acto->notaria_id) ?? AtestiaNotaria::first();
        $xml = $this->buildXml($acto, $notaria);

        $acto->update([
            'xml_generado'    => $xml,
            'xml_generado_en' => now(),
        ]);

        return $xml;
    }

    public function buildXml(AtestiaActo $acto, ?AtestiaNotaria $notaria = null): string
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;

        $archivo = $doc->createElementNS(self::NS_FEP, 'archivo');
        $archivo->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:xsi', self::NS_XSI);
        $archivo->setAttributeNS(self::NS_XSI, 'xsi:schemaLocation', self::SCHEMA_LOC);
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

        $aviso = $this->el($doc, $informe, 'aviso');
        $this->el($doc, $aviso, 'referencia_aviso', $acto->referencia_aviso ?: ($acto->instrumento_no ?: $fechaOp->format('Ym')));
        $this->el($doc, $aviso, 'prioridad', (string) ($acto->prioridad ?: 1));

        $alerta = $this->el($doc, $aviso, 'alerta');
        $this->el($doc, $alerta, 'tipo_alerta', (string) ($acto->tipo_alerta ?: '100'));
        if (! empty($acto->descripcion_alerta)) {
            $this->el($doc, $alerta, 'descripcion_alerta', strtoupper(trim($acto->descripcion_alerta)));
        }

        $pa = (array) $acto->persona_aviso_json;
        $personaAviso = $this->el($doc, $aviso, 'persona_aviso');
        $this->el($doc, $personaAviso, 'nombre', strtoupper(trim((string) ($pa['nombre'] ?? 'SIN NOMBRE'))));
        $this->el($doc, $personaAviso, 'apellido_paterno', strtoupper(trim((string) ($pa['apellido_paterno'] ?? 'SIN APELLIDO'))));
        $this->el($doc, $personaAviso, 'apellido_materno', strtoupper(trim((string) ($pa['apellido_materno'] ?? 'SIN APELLIDO'))));
        if (! empty($pa['fecha_nacimiento'])) {
            $this->el($doc, $personaAviso, 'fecha_nacimiento', $this->fmtDate($pa['fecha_nacimiento']));
        }
        if (! empty($pa['rfc'])) {
            $this->el($doc, $personaAviso, 'rfc', strtoupper(trim($pa['rfc'])));
        }
        if (! empty($pa['curp'])) {
            $this->el($doc, $personaAviso, 'curp', strtoupper(trim($pa['curp'])));
        }

        $detalle = $this->el($doc, $aviso, 'detalle_operaciones');
        $datosOp = $this->el($doc, $detalle, 'datos_operacion');
        $this->el($doc, $datosOp, 'instrumento_publico', (string) ($acto->instrumento_no ?: 'S/N'));
        $this->el($doc, $datosOp, 'fecha_operacion', $fechaOp->format('Ymd'));

        $tipoActividad = $this->el($doc, $datosOp, 'tipo_actividad');
        $d = (array) $acto->datos_formato_json;

        match ($acto->subtipo) {
            'otorgamiento_poder'                         => $this->buildPoder($doc, $tipoActividad, $d),
            'constitucion_personas_morales'              => $this->buildConstitucionPm($doc, $tipoActividad, $d),
            'modificacion_patrimonial'                   => $this->buildModificacionPatrimonial($doc, $tipoActividad, $d),
            'fusion'                                     => $this->buildFusion($doc, $tipoActividad, $d),
            'escision'                                   => $this->buildEscision($doc, $tipoActividad, $d),
            'compra_venta_acciones'                      => $this->buildCompraVentaAcciones($doc, $tipoActividad, $d),
            'constitucion_modificacion_fideicomiso'      => $this->buildFideicomiso($doc, $tipoActividad, $d),
            'cesion_derechos_fideicomitente_fideicomisario' => $this->buildCesion($doc, $tipoActividad, $d),
            'contrato_mutuo_credito'                     => $this->buildMutuo($doc, $tipoActividad, $d),
            'avaluo'                                     => $this->buildAvaluo($doc, $tipoActividad, $d, $acto),
            default                                      => null,
        };

        return $doc->saveXML();
    }

    protected function buildPoder(DOMDocument $doc, DOMElement $parent, array $d): void
    {
        $root = $this->el($doc, $parent, 'otorgamiento_poder');

        $poderdante = $this->el($doc, $root, 'datos_poderdante');
        $this->appendTipoPersona($doc, $poderdante, (array) ($d['poderdante'] ?? []));

        $apoderados = (array) ($d['apoderados'] ?? []);
        if (empty($apoderados)) {
            $apoderados = [[]];
        }
        foreach ($apoderados as $ap) {
            $apEl = $this->el($doc, $root, 'datos_apoderado');
            $this->el($doc, $apEl, 'tipo_poder', (string) ($ap['tipo_poder'] ?? '1'));
            $this->appendTipoPersona($doc, $apEl, (array) $ap);
        }
    }

    protected function buildConstitucionPm(DOMDocument $doc, DOMElement $parent, array $d): void
    {
        $root = $this->el($doc, $parent, 'constitucion_personas_morales');
        $this->el($doc, $root, 'tipo_persona_moral', (string) ($d['tipo_persona_moral'] ?? '6'));
        $this->el($doc, $root, 'denominacion_razon', strtoupper(trim((string) ($d['denominacion_razon'] ?? ''))));
        $this->el($doc, $root, 'giro_mercantil', (string) ($d['giro_mercantil'] ?? '1000000'));
        $this->elIf($doc, $root, 'folio_mercantil', $d['folio_mercantil'] ?? null);
        $this->el($doc, $root, 'numero_total_acciones', $this->fmtDec($d['numero_total_acciones'] ?? 0));
        $this->el($doc, $root, 'entidad_federativa', str_pad((string) ($d['entidad_federativa'] ?? '09'), 2, '0', STR_PAD_LEFT));
        $this->el($doc, $root, 'consejo_vigilancia', strtoupper((string) ($d['consejo_vigilancia'] ?? 'NO')));
        $this->el($doc, $root, 'motivo_constitucion', (string) ($d['motivo_constitucion'] ?? '3'));
        $this->elIf($doc, $root, 'instrumento_publico', $d['instrumento_antecedente'] ?? null);

        foreach ((array) ($d['accionistas'] ?? []) as $acc) {
            $accEl = $this->el($doc, $root, 'datos_accionista');
            $this->el($doc, $accEl, 'cargo_accionista', (string) ($acc['cargo_accionista'] ?? '5'));
            $this->appendTipoPersona($doc, $accEl, (array) $acc);
            $this->el($doc, $accEl, 'numero_acciones', $this->fmtDec($acc['numero_acciones'] ?? 0));
        }

        $cap = $this->el($doc, $root, 'capital_social');
        $this->el($doc, $cap, 'capital_fijo', $this->fmtDec($d['capital_fijo'] ?? 0));
        $this->el($doc, $cap, 'capital_variable', $this->fmtDec($d['capital_variable'] ?? 0));
    }

    protected function buildModificacionPatrimonial(DOMDocument $doc, DOMElement $parent, array $d): void
    {
        $root = $this->el($doc, $parent, 'modificacion_patrimonial');

        $pm = $this->el($doc, $root, 'persona_moral_modifica');
        $this->el($doc, $pm, 'denominacion_razon', strtoupper(trim((string) ($d['denominacion_razon'] ?? ''))));
        $this->elIf($doc, $pm, 'fecha_constitucion', $this->fmtDate($d['fecha_constitucion'] ?? null));
        $this->elIf($doc, $pm, 'rfc', strtoupper(trim((string) ($d['rfc'] ?? ''))));
        $this->el($doc, $pm, 'pais_nacionalidad', strtoupper((string) ($d['pais_nacionalidad'] ?? 'MX')));
        $this->el($doc, $pm, 'giro_mercantil', (string) ($d['giro_mercantil'] ?? '1000000'));
        $this->el($doc, $pm, 'numero_total_acciones', $this->fmtDec($d['numero_total_acciones'] ?? 0));
        $this->el($doc, $pm, 'motivo_modificacion', (string) ($d['motivo_modificacion'] ?? '3'));
        $this->elIf($doc, $pm, 'instrumento_publico', $d['instrumento_antecedente'] ?? null);

        $mod = $this->el($doc, $root, 'datos_modificacion');
        $this->el($doc, $mod, 'tipo_modificacion_capital_fijo', (string) ($d['tipo_modificacion_capital_fijo'] ?? '3'));
        $this->el($doc, $mod, 'inicial_capital_fijo', $this->fmtDec($d['inicial_capital_fijo'] ?? 0));
        $this->el($doc, $mod, 'final_capital_fijo', $this->fmtDec($d['final_capital_fijo'] ?? 0));
        $this->el($doc, $mod, 'tipo_modificacion_capital_variable', (string) ($d['tipo_modificacion_capital_variable'] ?? '3'));
        $this->el($doc, $mod, 'inicial_capital_variable', $this->fmtDec($d['inicial_capital_variable'] ?? 0));
        $this->el($doc, $mod, 'final_capital_variable', $this->fmtDec($d['final_capital_variable'] ?? 0));

        foreach ((array) ($d['accionistas'] ?? []) as $acc) {
            $accEl = $this->el($doc, $mod, 'datos_accionista');
            $this->appendTipoPersona($doc, $accEl, (array) $acc);
            $this->el($doc, $accEl, 'numero_acciones', $this->fmtDec($acc['numero_acciones'] ?? 0));
        }
    }

    protected function buildFusion(DOMDocument $doc, DOMElement $parent, array $d): void
    {
        $root = $this->el($doc, $parent, 'fusion');
        $this->el($doc, $root, 'tipo_fusion', (string) ($d['tipo_fusion'] ?? '1'));

        $fusionadasEl = $this->el($doc, $root, 'datos_fusionadas');
        foreach ((array) ($d['fusionadas'] ?? []) as $f) {
            $item = $this->el($doc, $fusionadasEl, 'datos_fusionada');
            $this->appendSociedadCorporativa($doc, $item, (array) $f, false);
        }

        $fusionanteWrap = $this->el($doc, $root, 'datos_fusionante');
        $det = strtoupper((string) ($d['fusionante_determinadas'] ?? 'SI'));
        $this->el($doc, $fusionanteWrap, 'fusionante_determinadas', $det);
        if ($det === 'SI') {
            $fus = (array) ($d['fusionante'] ?? []);
            $fusEl = $this->el($doc, $fusionanteWrap, 'fusionante');
            $this->appendSociedadCorporativa($doc, $fusEl, $fus, true);
            foreach ((array) ($fus['accionistas'] ?? []) as $acc) {
                $accEl = $this->el($doc, $fusEl, 'datos_accionista');
                $this->appendTipoPersona($doc, $accEl, (array) $acc);
                $this->el($doc, $accEl, 'numero_acciones', $this->fmtDec($acc['numero_acciones'] ?? 0));
            }
        }
    }

    protected function buildEscision(DOMDocument $doc, DOMElement $parent, array $d): void
    {
        $root = $this->el($doc, $parent, 'escision');

        $esc = (array) ($d['escindente'] ?? []);
        $escEl = $this->el($doc, $root, 'datos_escindente');
        $this->appendSociedadCorporativa($doc, $escEl, $esc, false);
        $this->el($doc, $escEl, 'escindente_subsiste', strtoupper((string) ($esc['escindente_subsiste'] ?? 'SI')));

        foreach ((array) ($esc['accionistas'] ?? []) as $acc) {
            $accEl = $this->el($doc, $escEl, 'datos_accionista_escindente');
            $this->appendTipoPersona($doc, $accEl, (array) $acc);
            $this->el($doc, $accEl, 'numero_acciones', $this->fmtDec($acc['numero_acciones'] ?? 0));
        }

        $escindidasWrap = $this->el($doc, $root, 'datos_escindidas');
        $det = strtoupper((string) ($d['escindidas_determinadas'] ?? 'SI'));
        $this->el($doc, $escindidasWrap, 'escindidas_determinadas', $det);
        if ($det === 'SI') {
            foreach ((array) ($d['escindidas'] ?? []) as $ed) {
                $edEl = $this->el($doc, $escindidasWrap, 'dato_escindida');
                $this->appendSociedadCorporativa($doc, $edEl, (array) $ed, true);
                foreach ((array) ($ed['accionistas'] ?? []) as $acc) {
                    $accEl = $this->el($doc, $edEl, 'datos_accionista');
                    $this->appendTipoPersona($doc, $accEl, (array) $acc);
                    $this->el($doc, $accEl, 'numero_acciones', $this->fmtDec($acc['numero_acciones'] ?? 0));
                }
            }
        }
    }

    protected function buildCompraVentaAcciones(DOMDocument $doc, DOMElement $parent, array $d): void
    {
        $root = $this->el($doc, $parent, 'compra_venta_acciones');
        $this->el($doc, $root, 'tipo_operacion', (string) ($d['tipo_operacion'] ?? '1'));

        $pm = $this->el($doc, $root, 'persona_moral_acciones');
        $this->el($doc, $pm, 'denominacion_razon', strtoupper(trim((string) ($d['denominacion_razon'] ?? ''))));
        $this->elIf($doc, $pm, 'fecha_constitucion', $this->fmtDate($d['fecha_constitucion'] ?? null));
        $this->el($doc, $pm, 'pais_nacionalidad', strtoupper((string) ($d['pais_nacionalidad'] ?? 'MX')));
        $this->el($doc, $pm, 'valor_nominal', $this->fmtDec($d['valor_nominal'] ?? 0));
        $this->el($doc, $pm, 'numero_acciones', $this->fmtDec($d['numero_acciones'] ?? 0));

        foreach ((array) ($d['vendedores'] ?? []) as $v) {
            $vEl = $this->el($doc, $pm, 'datos_vendedor');
            $this->el($doc, $vEl, 'numero_acciones_vendidas', $this->fmtDec($v['numero_acciones'] ?? 0));
            $this->appendTipoPersona($doc, $vEl, (array) $v);
        }

        foreach ((array) ($d['compradores'] ?? []) as $c) {
            $cEl = $this->el($doc, $pm, 'datos_comprador');
            $this->el($doc, $cEl, 'numero_acciones_compradas', $this->fmtDec($c['numero_acciones'] ?? 0));
            $this->appendTipoPersona($doc, $cEl, (array) $c);
        }

        foreach ((array) ($d['liquidaciones'] ?? []) as $liq) {
            $lEl = $this->el($doc, $root, 'datos_liquidacion');
            $this->elIf($doc, $lEl, 'fecha_pago', $this->fmtDate($liq['fecha_pago'] ?? null));
            $this->el($doc, $lEl, 'instrumento_monetario', (string) ($liq['instrumento_monetario'] ?? '8'));
            $this->el($doc, $lEl, 'moneda', (string) ($liq['moneda'] ?? '1'));
            $this->el($doc, $lEl, 'monto_operacion', $this->fmtDec($liq['monto_operacion'] ?? 0));
        }
    }

    protected function buildFideicomiso(DOMDocument $doc, DOMElement $parent, array $d): void
    {
        $root = $this->el($doc, $parent, 'constitucion_modificacion_fideicomiso');
        $this->el($doc, $root, 'tipo_movimiento', (string) ($d['tipo_movimiento'] ?? '1'));
        $this->el($doc, $root, 'tipo_fideicomiso', (string) ($d['tipo_fideicomiso'] ?? '1'));
        $this->el($doc, $root, 'descripcion', strtoupper(trim((string) ($d['descripcion'] ?? ''))));
        $this->el($doc, $root, 'identificador_fideicomiso', strtoupper(trim((string) ($d['identificador_fideicomiso'] ?? ''))));
        $this->el($doc, $root, 'denominacion_razon', strtoupper(trim((string) ($d['denominacion_razon'] ?? ''))));
        $this->el($doc, $root, 'monto_patrimonio', $this->fmtDec($d['monto_patrimonio'] ?? 0));

        foreach ((array) ($d['fideicomitentes'] ?? []) as $ft) {
            $ftEl = $this->el($doc, $root, 'datos_fideicomitente');
            $this->el($doc, $ftEl, 'tipo_movimiento_fideicomitente', (string) ($ft['tipo_movimiento'] ?? '1'));
            $this->appendTipoPersona($doc, $ftEl, (array) $ft);

            foreach ((array) ($ft['patrimonios'] ?? []) as $pat) {
                $patWrap = $this->el($doc, $ftEl, 'datos_tipo_patrimonio');
                $clase = $pat['clase'] ?? 'monetario';
                if ($clase === 'monetario') {
                    $m = $this->el($doc, $patWrap, 'patrimonio_monetario');
                    $this->el($doc, $m, 'moneda', (string) ($pat['moneda'] ?? '1'));
                    $this->el($doc, $m, 'monto_operacion', $this->fmtDec($pat['monto'] ?? 0));
                } elseif ($clase === 'inmueble') {
                    $inm = $this->el($doc, $patWrap, 'patrimonio_inmueble');
                    $this->el($doc, $inm, 'tipo_inmueble', (string) ($pat['tipo_inmueble'] ?? '1'));
                    $this->el($doc, $inm, 'valor_referencia', $this->fmtDec($pat['monto'] ?? 0));
                    $this->elIf($doc, $inm, 'codigo_postal', $pat['codigo_postal'] ?? null);
                    $this->elIf($doc, $inm, 'folio_real', $pat['folio_real'] ?? null);
                } else {
                    $otro = $this->el($doc, $patWrap, 'patrimonio_otro_bien');
                    $this->el($doc, $otro, 'descripcion', strtoupper(trim((string) ($pat['descripcion'] ?? 'OTRO BIEN'))));
                    $this->el($doc, $otro, 'valor_bien', $this->fmtDec($pat['monto'] ?? 0));
                }
            }
        }

        $fideicomisariosEl = $this->el($doc, $root, 'datos_fideicomisarios');
        $detF = strtoupper((string) ($d['fideicomisarios_determinados'] ?? 'SI'));
        $this->el($doc, $fideicomisariosEl, 'datos_fideicomisarios_determinados', $detF);
        foreach ((array) ($d['fideicomisarios'] ?? []) as $fs) {
            $tp = $this->el($doc, $fideicomisariosEl, 'tipo_persona');
            $this->el($doc, $tp, 'tipo_movimiento_fideicomisario', (string) ($fs['tipo_movimiento'] ?? '1'));
            $this->appendPersonaInner($doc, $tp, (array) $fs);
        }

        $comite = $this->el($doc, $root, 'datos_miembro_comite_tecnico');
        $this->el($doc, $comite, 'comite_tecnico', strtoupper((string) ($d['comite_tecnico'] ?? 'NO')));
        $this->el($doc, $comite, 'modificacion_comite_tecnico', strtoupper((string) ($d['modificacion_comite_tecnico'] ?? 'NO')));
    }

    protected function buildCesion(DOMDocument $doc, DOMElement $parent, array $d): void
    {
        $root = $this->el($doc, $parent, 'cesion_derechos_fideicomitente_fideicomisario');
        $this->el($doc, $root, 'identificador_fideicomiso', strtoupper(trim((string) ($d['identificador_fideicomiso'] ?? ''))));
        $this->elIf($doc, $root, 'rfc', strtoupper(trim((string) ($d['rfc'] ?? ''))));
        $this->el($doc, $root, 'denominacion_razon', strtoupper(trim((string) ($d['denominacion_razon'] ?? ''))));
        $this->el($doc, $root, 'tipo_cesion', (string) ($d['tipo_cesion'] ?? '3'));

        $cedente = $this->el($doc, $root, 'datos_cedente');
        $this->appendTipoPersona($doc, $cedente, (array) ($d['cedente'] ?? []));

        $cesionario = $this->el($doc, $root, 'datos_cesionario');
        $this->appendTipoPersona($doc, $cesionario, (array) ($d['cesionario'] ?? []));

        $cesion = $this->el($doc, $root, 'datos_cesion');
        $this->el($doc, $cesion, 'monto_cesion', $this->fmtDec($d['monto_cesion'] ?? 0));
    }

    protected function buildMutuo(DOMDocument $doc, DOMElement $parent, array $d): void
    {
        $root = $this->el($doc, $parent, 'contrato_mutuo_credito');
        $this->el($doc, $root, 'tipo_otorgamiento', (string) ($d['tipo_otorgamiento'] ?? '1'));

        foreach ((array) ($d['acreedores'] ?? []) as $ac) {
            $el = $this->el($doc, $root, 'datos_acreedor');
            $this->appendTipoPersona($doc, $el, (array) $ac);
        }

        foreach ((array) ($d['deudores'] ?? []) as $de) {
            $el = $this->el($doc, $root, 'datos_deudor');
            $this->appendTipoPersona($doc, $el, (array) $de);
        }

        foreach ((array) ($d['garantias'] ?? []) as $gar) {
            $gEl = $this->el($doc, $root, 'datos_garantia');
            $tipoG = (string) ($gar['tipo_garantia'] ?? '1');
            $this->el($doc, $gEl, 'tipo_garantia', $tipoG);

            if ($tipoG === '2') {
                $bien = $this->el($doc, $gEl, 'datos_bien_mutuo');
                $inm = $this->el($doc, $bien, 'datos_inmueble');
                $this->el($doc, $inm, 'tipo_inmueble', (string) ($gar['tipo_inmueble'] ?? '1'));
                $this->el($doc, $inm, 'valor_referencia', $this->fmtDec($gar['valor_referencia'] ?? 0));
                $this->elIf($doc, $inm, 'codigo_postal', $gar['codigo_postal'] ?? null);
                $this->elIf($doc, $inm, 'folio_real', $gar['folio_real'] ?? null);
            } elseif (! empty($gar['descripcion_garantia'])) {
                $bien = $this->el($doc, $gEl, 'datos_bien_mutuo');
                $otro = $this->el($doc, $bien, 'datos_otro');
                $this->el($doc, $otro, 'descripcion_garantia', strtoupper(trim($gar['descripcion_garantia'])));
            }

            if (! empty($gar['nombre']) || ! empty($gar['denominacion_razon'])) {
                $this->appendTipoPersona($doc, $gEl, (array) $gar);
            }
        }

        $liq = $this->el($doc, $root, 'datos_liquidacion');
        $this->el($doc, $liq, 'moneda', (string) ($d['moneda'] ?? '1'));
        $this->el($doc, $liq, 'monto_operacion', $this->fmtDec($d['monto_operacion'] ?? 0));
    }

    protected function buildAvaluo(DOMDocument $doc, DOMElement $parent, array $d, AtestiaActo $acto): void
    {
        $root = $this->el($doc, $parent, 'avaluo');
        $this->el($doc, $root, 'tipo_bien', (string) ($d['tipo_bien'] ?? '1'));
        $this->el($doc, $root, 'valor_avaluo', $this->fmtDec($d['valor_avaluo'] ?? $acto->valor_precio));

        $prop = $this->el($doc, $root, 'datos_propietario');
        $this->el($doc, $prop, 'propietario_solicita', strtoupper((string) ($d['propietario_solicita'] ?? 'NO')));
        $this->appendTipoPersona($doc, $prop, (array) ($d['propietario'] ?? []));
    }

    protected function appendSociedadCorporativa(DOMDocument $doc, DOMElement $parent, array $s, bool $withTotalAcciones): void
    {
        $this->el($doc, $parent, 'denominacion_razon', strtoupper(trim((string) ($s['denominacion_razon'] ?? ''))));
        $this->elIf($doc, $parent, 'fecha_constitucion', $this->fmtDate($s['fecha_constitucion'] ?? null));
        $this->elIf($doc, $parent, 'rfc', strtoupper(trim((string) ($s['rfc'] ?? ''))));
        $this->el($doc, $parent, 'pais_nacionalidad', strtoupper((string) ($s['pais_nacionalidad'] ?? 'MX')));
        $this->el($doc, $parent, 'giro_mercantil', (string) ($s['giro_mercantil'] ?? '1000000'));
        $this->el($doc, $parent, 'capital_social_fijo', $this->fmtDec($s['capital_social_fijo'] ?? 0));
        $this->el($doc, $parent, 'capital_social_variable', $this->fmtDec($s['capital_social_variable'] ?? 0));
        $this->elIf($doc, $parent, 'folio_mercantil', $s['folio_mercantil'] ?? null);
        if ($withTotalAcciones) {
            $this->el($doc, $parent, 'numero_total_acciones', $this->fmtDec($s['numero_total_acciones'] ?? 0));
        }
    }

    protected function appendTipoPersona(DOMDocument $doc, DOMElement $parent, array $p): void
    {
        $tp = $this->el($doc, $parent, 'tipo_persona');
        $this->appendPersonaInner($doc, $tp, $p);
    }

    protected function appendPersonaInner(DOMDocument $doc, DOMElement $tp, array $p): void
    {
        $tipo = strtoupper((string) ($p['tipo_persona'] ?? 'PF'));
        if ($tipo === 'PM') {
            $pm = $this->el($doc, $tp, 'persona_moral');
            $this->el($doc, $pm, 'denominacion_razon', strtoupper(trim((string) ($p['denominacion_razon'] ?? ''))));
            $this->elIf($doc, $pm, 'fecha_constitucion', $this->fmtDate($p['fecha_constitucion'] ?? null));
            $this->elIf($doc, $pm, 'rfc', strtoupper(trim((string) ($p['rfc'] ?? ''))));
            $this->elIf($doc, $pm, 'pais_nacionalidad', ! empty($p['pais_nacionalidad']) ? strtoupper($p['pais_nacionalidad']) : null);
            $this->elIf($doc, $pm, 'giro_mercantil', $p['giro_mercantil'] ?? null);
        } elseif ($tipo === 'FID') {
            $fid = $this->el($doc, $tp, 'fideicomiso');
            $this->el($doc, $fid, 'denominacion_razon', strtoupper(trim((string) ($p['denominacion_razon'] ?? ''))));
            $this->elIf($doc, $fid, 'rfc', strtoupper(trim((string) ($p['rfc'] ?? ''))));
            $this->elIf($doc, $fid, 'identificador_fideicomiso', $p['identificador_fideicomiso'] ?? null);
        } else {
            $pf = $this->el($doc, $tp, 'persona_fisica');
            $this->el($doc, $pf, 'nombre', strtoupper(trim((string) ($p['nombre'] ?? ''))));
            $this->el($doc, $pf, 'apellido_paterno', strtoupper(trim((string) ($p['apellido_paterno'] ?? ''))));
            $this->el($doc, $pf, 'apellido_materno', strtoupper(trim((string) ($p['apellido_materno'] ?? ''))));
            $this->elIf($doc, $pf, 'fecha_nacimiento', $this->fmtDate($p['fecha_nacimiento'] ?? null));
            $this->elIf($doc, $pf, 'rfc', strtoupper(trim((string) ($p['rfc'] ?? ''))));
            $this->elIf($doc, $pf, 'curp', strtoupper(trim((string) ($p['curp'] ?? ''))));
            $this->elIf($doc, $pf, 'pais_nacionalidad', ! empty($p['pais_nacionalidad']) ? strtoupper($p['pais_nacionalidad']) : null);
            $this->elIf($doc, $pf, 'actividad_economica', $p['actividad_economica'] ?? null);
        }
    }

    protected function el(DOMDocument $doc, DOMElement $parent, string $name, ?string $value = null): DOMElement
    {
        $el = $doc->createElementNS(self::NS_FEP, $name);
        if ($value !== null) {
            $el->appendChild($doc->createTextNode($value));
        }
        $parent->appendChild($el);
        return $el;
    }

    protected function elIf(DOMDocument $doc, DOMElement $parent, string $name, mixed $value): void
    {
        $str = trim((string) ($value ?? ''));
        if ($str !== '') {
            $this->el($doc, $parent, $name, $str);
        }
    }

    protected function fmtDate(?string $date): ?string
    {
        $d = trim((string) ($date ?? ''));
        if ($d === '') {
            return null;
        }
        if (preg_match('/^\d{8}$/', $d)) {
            return $d;
        }
        try {
            return Carbon::parse($d)->format('Ymd');
        } catch (\Throwable) {
            return null;
        }
    }

    protected function fmtDec(mixed $num): string
    {
        return number_format((float) $num, 2, '.', '');
    }
}
