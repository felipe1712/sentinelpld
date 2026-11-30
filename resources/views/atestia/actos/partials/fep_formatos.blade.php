@php
    $paises = $fepCatalogos['paises'] ?? [];
    $monedas = $fepCatalogos['monedas'] ?? [];
    $entidades = $fepCatalogos['entidades_federativas'] ?? [];
@endphp

<datalist id="dl-giros">
    @foreach(($fepCatalogos['giros_mercantiles'] ?? []) as $clave => $desc)
        <option value="{{ $clave }}">{{ $desc }}</option>
    @endforeach
</datalist>

<datalist id="dl-actividades">
    @foreach(($fepCatalogos['actividades_economicas'] ?? []) as $clave => $desc)
        <option value="{{ $clave }}">{{ $desc }}</option>
    @endforeach
</datalist>

{{-- Datos generales del Aviso UIF (comunes a los 10 formatos) --}}
<div id="fep-general-box" class="border rounded p-2 mb-3 bg-light" style="display:none;">
    <h6 class="fw-bold text-primary mb-2">Datos Generales del Aviso UIF (fep.xsd)</h6>
    <div class="row g-2">
        <div class="col-6">
            <label class="form-label f-s-12">Referencia del Aviso</label>
            <input type="text" name="referencia_aviso" class="form-control form-control-sm" value="{{ old('referencia_aviso') }}" placeholder="Ej. REF01">
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Prioridad</label>
            <select name="prioridad" class="form-select form-select-sm">
                @foreach(($fepCatalogos['prioridades'] ?? ['1' => 'NORMAL']) as $k => $v)
                    <option value="{{ $k }}" {{ old('prioridad', '1') == $k ? 'selected' : '' }}>{{ $k }} - {{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <label class="form-label f-s-12">Tipo de Alerta</label>
            <select name="tipo_alerta" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_alerta'] ?? ['100' => 'Sin alerta.']) as $k => $v)
                    <option value="{{ $k }}" {{ old('tipo_alerta', '100') == $k ? 'selected' : '' }}>{{ $k }} - {{ \Illuminate\Support\Str::limit($v, 70) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <label class="form-label f-s-12">Descripción de Alerta (si aplica)</label>
            <input type="text" name="descripcion_alerta" class="form-control form-control-sm" value="{{ old('descripcion_alerta') }}">
        </div>
    </div>

    <hr class="my-2">
    <div class="f-s-12 fw-bold mb-1">Persona que solicita la formalización (&lt;persona_aviso&gt;)</div>
    <div class="row g-1">
        <div class="col-4">
            <input type="text" name="persona_aviso[nombre]" id="pa_nombre" class="form-control form-control-sm" placeholder="Nombre(s)" value="{{ old('persona_aviso.nombre') }}">
        </div>
        <div class="col-4">
            <input type="text" name="persona_aviso[apellido_paterno]" id="pa_paterno" class="form-control form-control-sm" placeholder="Ap. Paterno" value="{{ old('persona_aviso.apellido_paterno') }}">
        </div>
        <div class="col-4">
            <input type="text" name="persona_aviso[apellido_materno]" id="pa_materno" class="form-control form-control-sm" placeholder="Ap. Materno" value="{{ old('persona_aviso.apellido_materno') }}">
        </div>
        <div class="col-4">
            <input type="date" name="persona_aviso[fecha_nacimiento]" id="pa_fnac" class="form-control form-control-sm" title="Fecha nacimiento" value="{{ old('persona_aviso.fecha_nacimiento') }}">
        </div>
        <div class="col-4">
            <input type="text" name="persona_aviso[rfc]" id="pa_rfc" class="form-control form-control-sm" placeholder="RFC" maxlength="13" value="{{ old('persona_aviso.rfc') }}">
        </div>
        <div class="col-4">
            <input type="text" name="persona_aviso[curp]" id="pa_curp" class="form-control form-control-sm" placeholder="CURP" maxlength="18" value="{{ old('persona_aviso.curp') }}">
        </div>
    </div>
</div>

{{-- 1. Otorgamiento de Poder --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="otorgamiento_poder" style="display:none;">
    <h6 class="fw-bold mb-2">1. Otorgamiento de Poder Irrevocable</h6>
    <div class="mb-2 p-2 bg-light rounded">
        <div class="f-s-12 fw-bold mb-1">Poderdante</div>
        <div class="fep-persona-block" data-prefix="datos_formato[poderdante]"></div>
    </div>
    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Apoderado(s)</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-apoderados" data-tpl="#tpl-apoderado">+ Apoderado</button>
    </div>
    <div id="list-apoderados" class="d-flex flex-column gap-2"></div>
</div>

{{-- 2. Constitución de Personas Morales --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="constitucion_personas_morales" style="display:none;">
    <h6 class="fw-bold mb-2">2. Constitución de Personas Morales</h6>
    <div class="row g-2 mb-2">
        <div class="col-6">
            <label class="form-label f-s-12">Tipo Persona Moral</label>
            <select name="datos_formato[tipo_persona_moral]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_persona_moral'] ?? []) as $k => $v)
                    <option value="{{ $k }}">{{ $k }} - {{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Denominación / Razón</label>
            <input type="text" name="datos_formato[denominacion_razon]" class="form-control form-control-sm">
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Giro Mercantil (buscar)</label>
            <input type="text" name="datos_formato[giro_mercantil]" list="dl-giros" class="form-control form-control-sm" placeholder="Ej. 4640000">
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Folio Mercantil</label>
            <input type="text" name="datos_formato[folio_mercantil]" class="form-control form-control-sm">
        </div>
        <div class="col-4">
            <label class="form-label f-s-12">Total Acciones</label>
            <input type="number" step="0.01" name="datos_formato[numero_total_acciones]" class="form-control form-control-sm" value="0">
        </div>
        <div class="col-4">
            <label class="form-label f-s-12">Entidad Federativa</label>
            <select name="datos_formato[entidad_federativa]" class="form-select form-select-sm">
                @foreach($entidades as $k => $v)
                    <option value="{{ str_pad($k, 2, '0', STR_PAD_LEFT) }}">{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-4">
            <label class="form-label f-s-12">Consejo Vigilancia</label>
            <select name="datos_formato[consejo_vigilancia]" class="form-select form-select-sm">
                <option value="NO">NO</option>
                <option value="SI">SI</option>
            </select>
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Motivo Constitución</label>
            <select name="datos_formato[motivo_constitucion]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['motivos_constitucion_modif'] ?? []) as $k => $v)
                    <option value="{{ $k }}">{{ $k }} - {{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Instrumento Antecedente</label>
            <input type="text" name="datos_formato[instrumento_antecedente]" class="form-control form-control-sm">
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Capital Fijo (MXN)</label>
            <input type="number" step="0.01" name="datos_formato[capital_fijo]" class="form-control form-control-sm" value="0">
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Capital Variable (MXN)</label>
            <input type="number" step="0.01" name="datos_formato[capital_variable]" class="form-control form-control-sm" value="0">
        </div>
    </div>
    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Accionista(s)</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-const-acc" data-tpl="#tpl-const-acc">+ Accionista</button>
    </div>
    <div id="list-const-acc" class="d-flex flex-column gap-2"></div>
</div>

{{-- 3. Modificación Patrimonial --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="modificacion_patrimonial" style="display:none;">
    <h6 class="fw-bold mb-2">3. Modificación Patrimonial (Aumento / Disminución Capital)</h6>
    <div class="row g-2 mb-2">
        <div class="col-6"><input type="text" name="datos_formato[denominacion_razon]" class="form-control form-control-sm" placeholder="Denominación / Razón"></div>
        <div class="col-6"><input type="date" name="datos_formato[fecha_constitucion]" class="form-control form-control-sm" title="Fecha Constitución"></div>
        <div class="col-4"><input type="text" name="datos_formato[rfc]" class="form-control form-control-sm" placeholder="RFC" maxlength="12"></div>
        <div class="col-4">
            <select name="datos_formato[pais_nacionalidad]" class="form-select form-select-sm">
                <option value="MX">MX - MEXICO</option>
                @foreach($paises as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-4"><input type="text" name="datos_formato[giro_mercantil]" list="dl-giros" class="form-control form-control-sm" placeholder="Giro (clave)"></div>
        <div class="col-4"><input type="number" step="0.01" name="datos_formato[numero_total_acciones]" class="form-control form-control-sm" placeholder="Total acciones"></div>
        <div class="col-4">
            <select name="datos_formato[motivo_modificacion]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['motivos_constitucion_modif'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-4"><input type="text" name="datos_formato[instrumento_antecedente]" class="form-control form-control-sm" placeholder="Inst. antecedente"></div>

        <div class="col-4">
            <label class="form-label f-s-11">Modif. Cap. Fijo</label>
            <select name="datos_formato[tipo_modificacion_capital_fijo]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_modif_capital'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-4"><label class="form-label f-s-11">Cap. Fijo Inicial</label><input type="number" step="0.01" name="datos_formato[inicial_capital_fijo]" class="form-control form-control-sm" value="0"></div>
        <div class="col-4"><label class="form-label f-s-11">Cap. Fijo Final</label><input type="number" step="0.01" name="datos_formato[final_capital_fijo]" class="form-control form-control-sm" value="0"></div>

        <div class="col-4">
            <label class="form-label f-s-11">Modif. Cap. Variable</label>
            <select name="datos_formato[tipo_modificacion_capital_variable]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_modif_capital'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-4"><label class="form-label f-s-11">Cap. Var. Inicial</label><input type="number" step="0.01" name="datos_formato[inicial_capital_variable]" class="form-control form-control-sm" value="0"></div>
        <div class="col-4"><label class="form-label f-s-11">Cap. Var. Final</label><input type="number" step="0.01" name="datos_formato[final_capital_variable]" class="form-control form-control-sm" value="0"></div>
    </div>
    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Accionista(s)</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-modif-acc" data-tpl="#tpl-simple-acc" data-prefix="datos_formato[accionistas]">+ Accionista</button>
    </div>
    <div id="list-modif-acc" class="d-flex flex-column gap-2"></div>
</div>

{{-- 4. Fusión --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="fusion" style="display:none;">
    <h6 class="fw-bold mb-2">4. Fusión</h6>
    <div class="row g-2 mb-2">
        <div class="col-6">
            <label class="form-label f-s-12">Tipo de Fusión</label>
            <select name="datos_formato[tipo_fusion]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_fusion'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Fusionante Determinada</label>
            <select name="datos_formato[fusionante_determinadas]" class="form-select form-select-sm">
                <option value="SI">SI</option>
                <option value="NO">NO</option>
            </select>
        </div>
    </div>
    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Sociedades Fusionadas</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-fusionadas" data-tpl="#tpl-sociedad" data-prefix="datos_formato[fusionadas]">+ Fusionada</button>
    </div>
    <div id="list-fusionadas" class="d-flex flex-column gap-2 mb-2"></div>

    <div class="p-2 bg-light rounded">
        <div class="f-s-12 fw-bold mb-1">Sociedad Fusionante</div>
        <div class="row g-1 mb-2">
            <div class="col-6"><input type="text" name="datos_formato[fusionante][denominacion_razon]" class="form-control form-control-sm" placeholder="Denominación / Razón"></div>
            <div class="col-6"><input type="date" name="datos_formato[fusionante][fecha_constitucion]" class="form-control form-control-sm" title="Fecha constitución"></div>
            <div class="col-4"><input type="text" name="datos_formato[fusionante][rfc]" class="form-control form-control-sm" placeholder="RFC"></div>
            <div class="col-4"><input type="text" name="datos_formato[fusionante][giro_mercantil]" list="dl-giros" class="form-control form-control-sm" placeholder="Giro"></div>
            <div class="col-4"><input type="text" name="datos_formato[fusionante][folio_mercantil]" class="form-control form-control-sm" placeholder="Folio mercantil"></div>
            <div class="col-4"><input type="number" step="0.01" name="datos_formato[fusionante][capital_social_fijo]" class="form-control form-control-sm" placeholder="Cap. Fijo"></div>
            <div class="col-4"><input type="number" step="0.01" name="datos_formato[fusionante][capital_social_variable]" class="form-control form-control-sm" placeholder="Cap. Var."></div>
            <div class="col-4"><input type="number" step="0.01" name="datos_formato[fusionante][numero_total_acciones]" class="form-control form-control-sm" placeholder="Total acciones"></div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="f-s-11 fw-bold">Accionistas Fusionante</span>
            <button type="button" class="btn btn-xs btn-outline-secondary fep-add-btn" data-target="#list-fus-acc" data-tpl="#tpl-simple-acc" data-prefix="datos_formato[fusionante][accionistas]">+ Accionista</button>
        </div>
        <div id="list-fus-acc" class="d-flex flex-column gap-1"></div>
    </div>
</div>

{{-- 5. Escisión --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="escision" style="display:none;">
    <h6 class="fw-bold mb-2">5. Escisión</h6>
    <div class="p-2 bg-light rounded mb-2">
        <div class="f-s-12 fw-bold mb-1">Sociedad Escindente</div>
        <div class="row g-1 mb-2">
            <div class="col-6"><input type="text" name="datos_formato[escindente][denominacion_razon]" class="form-control form-control-sm" placeholder="Denominación / Razón"></div>
            <div class="col-6"><input type="date" name="datos_formato[escindente][fecha_constitucion]" class="form-control form-control-sm" title="Fecha constitución"></div>
            <div class="col-4"><input type="text" name="datos_formato[escindente][rfc]" class="form-control form-control-sm" placeholder="RFC"></div>
            <div class="col-4"><input type="text" name="datos_formato[escindente][giro_mercantil]" list="dl-giros" class="form-control form-control-sm" placeholder="Giro"></div>
            <div class="col-4">
                <select name="datos_formato[escindente][escindente_subsiste]" class="form-select form-select-sm">
                    <option value="SI">Subsiste: SI</option>
                    <option value="NO">Subsiste: NO</option>
                </select>
            </div>
            <div class="col-4"><input type="number" step="0.01" name="datos_formato[escindente][capital_social_fijo]" class="form-control form-control-sm" placeholder="Cap. Fijo"></div>
            <div class="col-4"><input type="number" step="0.01" name="datos_formato[escindente][capital_social_variable]" class="form-control form-control-sm" placeholder="Cap. Var."></div>
            <div class="col-4"><input type="text" name="datos_formato[escindente][folio_mercantil]" class="form-control form-control-sm" placeholder="Folio mercantil"></div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="f-s-11 fw-bold">Accionistas Escindente</span>
            <button type="button" class="btn btn-xs btn-outline-secondary fep-add-btn" data-target="#list-esc-acc" data-tpl="#tpl-simple-acc" data-prefix="datos_formato[escindente][accionistas]">+ Accionista</button>
        </div>
        <div id="list-esc-acc" class="d-flex flex-column gap-1"></div>
    </div>

    <div class="mb-2">
        <label class="form-label f-s-12">Escindidas Determinadas</label>
        <select name="datos_formato[escindidas_determinadas]" class="form-select form-select-sm">
            <option value="SI">SI</option>
            <option value="NO">NO</option>
        </select>
    </div>
    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Sociedades Escindidas</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-escindidas" data-tpl="#tpl-sociedad" data-prefix="datos_formato[escindidas]">+ Escindida</button>
    </div>
    <div id="list-escindidas" class="d-flex flex-column gap-2"></div>
</div>

{{-- 6. Compra o Venta de Acciones o Partes Sociales --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="compra_venta_acciones" style="display:none;">
    <h6 class="fw-bold mb-2">6. Compra o Venta de Acciones o Partes Sociales</h6>
    <div class="row g-2 mb-2">
        <div class="col-6">
            <label class="form-label f-s-12">Tipo de Operación</label>
            <select name="datos_formato[tipo_operacion]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_operacion_acciones'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-6"><label class="form-label f-s-12">Sociedad Emisora</label><input type="text" name="datos_formato[denominacion_razon]" class="form-control form-control-sm"></div>
        <div class="col-4"><label class="form-label f-s-12">Fecha Const.</label><input type="date" name="datos_formato[fecha_constitucion]" class="form-control form-control-sm"></div>
        <div class="col-4"><label class="form-label f-s-12">Valor Nominal</label><input type="number" step="0.01" name="datos_formato[valor_nominal]" class="form-control form-control-sm" value="0"></div>
        <div class="col-4"><label class="form-label f-s-12">Total Acciones</label><input type="number" step="0.01" name="datos_formato[numero_acciones]" class="form-control form-control-sm" value="0"></div>
    </div>
    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Vendedor(es)</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-vendedores" data-tpl="#tpl-simple-acc" data-prefix="datos_formato[vendedores]">+ Vendedor</button>
    </div>
    <div id="list-vendedores" class="d-flex flex-column gap-2 mb-2"></div>

    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Comprador(es)</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-compradores" data-tpl="#tpl-simple-acc" data-prefix="datos_formato[compradores]">+ Comprador</button>
    </div>
    <div id="list-compradores" class="d-flex flex-column gap-2 mb-2"></div>

    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Liquidación(es)</span>
        <button type="button" class="btn btn-xs btn-outline-success fep-add-btn" data-target="#list-liq-acc" data-tpl="#tpl-liquidacion">+ Liquidación</button>
    </div>
    <div id="list-liq-acc" class="d-flex flex-column gap-2"></div>
</div>

{{-- 7. Constitución o Modificación de Fideicomiso --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="constitucion_modificacion_fideicomiso" style="display:none;">
    <h6 class="fw-bold mb-2">7. Constitución o Modificación de Fideicomiso</h6>
    <div class="row g-2 mb-2">
        <div class="col-6">
            <label class="form-label f-s-12">Tipo Movimiento</label>
            <select name="datos_formato[tipo_movimiento]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_movimiento_fid'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Tipo Fideicomiso</label>
            <select name="datos_formato[tipo_fideicomiso]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_fideicomiso'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-6"><input type="text" name="datos_formato[identificador_fideicomiso]" class="form-control form-control-sm" placeholder="ID Fideicomiso"></div>
        <div class="col-6"><input type="text" name="datos_formato[denominacion_razon]" class="form-control form-control-sm" placeholder="Denominación Fideicomiso"></div>
        <div class="col-6"><input type="number" step="0.01" name="datos_formato[monto_patrimonio]" class="form-control form-control-sm" placeholder="Monto Patrimonio"></div>
        <div class="col-6"><input type="text" name="datos_formato[descripcion]" class="form-control form-control-sm" placeholder="Descripción"></div>
        <div class="col-4">
            <label class="form-label f-s-11">Comité Técnico</label>
            <select name="datos_formato[comite_tecnico]" class="form-select form-select-sm"><option value="NO">NO</option><option value="SI">SI</option></select>
        </div>
        <div class="col-4">
            <label class="form-label f-s-11">Modif. Comité</label>
            <select name="datos_formato[modificacion_comite_tecnico]" class="form-select form-select-sm"><option value="NO">NO</option><option value="SI">SI</option></select>
        </div>
        <div class="col-4">
            <label class="form-label f-s-11">Fideicomisarios Det.</label>
            <select name="datos_formato[fideicomisarios_determinados]" class="form-select form-select-sm"><option value="SI">SI</option><option value="NO">NO</option></select>
        </div>
    </div>
    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Fideicomitente(s)</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-fideicomitentes" data-tpl="#tpl-fideicomitente">+ Fideicomitente</button>
    </div>
    <div id="list-fideicomitentes" class="d-flex flex-column gap-2 mb-2"></div>

    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Fideicomisario(s)</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-fideicomisarios" data-tpl="#tpl-fideicomisario">+ Fideicomisario</button>
    </div>
    <div id="list-fideicomisarios" class="d-flex flex-column gap-2"></div>
</div>

{{-- 8. Cesión de Derechos --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="cesion_derechos_fideicomitente_fideicomisario" style="display:none;">
    <h6 class="fw-bold mb-2">8. Cesión de Derechos de Fideicomitente / Fideicomisario</h6>
    <div class="row g-2 mb-2">
        <div class="col-4"><input type="text" name="datos_formato[identificador_fideicomiso]" class="form-control form-control-sm" placeholder="ID Fideicomiso"></div>
        <div class="col-4"><input type="text" name="datos_formato[rfc]" class="form-control form-control-sm" placeholder="RFC Fideicomiso"></div>
        <div class="col-4"><input type="text" name="datos_formato[denominacion_razon]" class="form-control form-control-sm" placeholder="Denominación"></div>
        <div class="col-7">
            <select name="datos_formato[tipo_cesion]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_cesion'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-5"><input type="number" step="0.01" name="datos_formato[monto_cesion]" class="form-control form-control-sm" placeholder="Monto Cesión"></div>
    </div>
    <div class="mb-2 p-2 bg-light rounded">
        <div class="f-s-12 fw-bold mb-1">Cedente</div>
        <div class="fep-persona-block" data-prefix="datos_formato[cedente]"></div>
    </div>
    <div class="p-2 bg-light rounded">
        <div class="f-s-12 fw-bold mb-1">Cesionario</div>
        <div class="fep-persona-block" data-prefix="datos_formato[cesionario]"></div>
    </div>
</div>

{{-- 9. Contrato de Mutuo o Crédito --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="contrato_mutuo_credito" style="display:none;">
    <h6 class="fw-bold mb-2">9. Contrato de Mutuo o Crédito</h6>
    <div class="row g-2 mb-2">
        <div class="col-12">
            <select name="datos_formato[tipo_otorgamiento]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_otorgamiento_mutuo'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-6">
            <select name="datos_formato[moneda]" class="form-select form-select-sm">
                @foreach(array_slice($monedas, 0, 15, true) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-6"><input type="number" step="0.01" name="datos_formato[monto_operacion]" class="form-control form-control-sm" placeholder="Monto Operación"></div>
    </div>
    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Acreedor(es)</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-acreedores" data-tpl="#tpl-persona-item" data-prefix="datos_formato[acreedores]">+ Acreedor</button>
    </div>
    <div id="list-acreedores" class="d-flex flex-column gap-2 mb-2"></div>

    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Deudor(es)</span>
        <button type="button" class="btn btn-xs btn-outline-primary fep-add-btn" data-target="#list-deudores" data-tpl="#tpl-persona-item" data-prefix="datos_formato[deudores]">+ Deudor</button>
    </div>
    <div id="list-deudores" class="d-flex flex-column gap-2 mb-2"></div>

    <div class="mb-1 d-flex justify-content-between align-items-center">
        <span class="f-s-12 fw-bold">Garantía(s)</span>
        <button type="button" class="btn btn-xs btn-outline-success fep-add-btn" data-target="#list-garantias" data-tpl="#tpl-garantia">+ Garantía</button>
    </div>
    <div id="list-garantias" class="d-flex flex-column gap-2"></div>
</div>

{{-- 10. Realización de Avalúos --}}
<div class="fep-section border rounded p-2 mb-3" data-formato="avaluo" style="display:none;">
    <h6 class="fw-bold mb-2">10. Realización de Avalúos</h6>
    <div class="row g-2 mb-2">
        <div class="col-6">
            <label class="form-label f-s-12">Tipo de Bien</label>
            <select name="datos_formato[tipo_bien]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_bien_avaluo'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="col-6">
            <label class="form-label f-s-12">Valor del Avalúo (MXN)</label>
            <input type="number" step="0.01" name="datos_formato[valor_avaluo]" class="form-control form-control-sm">
        </div>
        <div class="col-12">
            <label class="form-label f-s-12">¿Propietario solicita el avalúo?</label>
            <select name="datos_formato[propietario_solicita]" class="form-select form-select-sm">
                <option value="NO">NO</option>
                <option value="SI">SI</option>
            </select>
        </div>
    </div>
    <div class="p-2 bg-light rounded">
        <div class="f-s-12 fw-bold mb-1">Propietario del Bien</div>
        <div class="fep-persona-block" data-prefix="datos_formato[propietario]"></div>
    </div>
</div>

{{-- Templates JS para bloques repetibles --}}
<template id="tpl-persona-inner">
    <div class="row g-1 fep-p-wrap">
        <div class="col-12">
            <select name="__PREFIX__[tipo_persona]" class="form-select form-select-sm fep-tp-select">
                <option value="PF">Persona Física</option>
                <option value="PM">Persona Moral</option>
                <option value="FID">Fideicomiso</option>
            </select>
        </div>
        <div class="col-12 fep-tp-pf row g-1 m-0">
            <div class="col-4"><input type="text" name="__PREFIX__[nombre]" class="form-control form-control-sm" placeholder="Nombre"></div>
            <div class="col-4"><input type="text" name="__PREFIX__[apellido_paterno]" class="form-control form-control-sm" placeholder="Ap. Paterno"></div>
            <div class="col-4"><input type="text" name="__PREFIX__[apellido_materno]" class="form-control form-control-sm" placeholder="Ap. Materno"></div>
            <div class="col-4"><input type="date" name="__PREFIX__[fecha_nacimiento]" class="form-control form-control-sm" title="Fecha Nac."></div>
            <div class="col-4"><input type="text" name="__PREFIX__[pais_nacionalidad]" class="form-control form-control-sm" value="MX" placeholder="País (MX)"></div>
            <div class="col-4"><input type="text" name="__PREFIX__[actividad_economica]" list="dl-actividades" class="form-control form-control-sm" placeholder="Actividad"></div>
        </div>
        <div class="col-12 fep-tp-pm row g-1 m-0" style="display:none;">
            <div class="col-6"><input type="text" name="__PREFIX__[denominacion_razon]" class="form-control form-control-sm" placeholder="Denominación / Razón"></div>
            <div class="col-6"><input type="date" name="__PREFIX__[fecha_constitucion]" class="form-control form-control-sm" title="Fecha Const."></div>
            <div class="col-4"><input type="text" name="__PREFIX__[rfc]" class="form-control form-control-sm" placeholder="RFC"></div>
            <div class="col-4"><input type="text" name="__PREFIX__[pais_nacionalidad]" class="form-control form-control-sm" value="MX" placeholder="País"></div>
            <div class="col-4"><input type="text" name="__PREFIX__[giro_mercantil]" list="dl-giros" class="form-control form-control-sm" placeholder="Giro"></div>
        </div>
        <div class="col-12 fep-tp-fid row g-1 m-0" style="display:none;">
            <div class="col-5"><input type="text" name="__PREFIX__[denominacion_razon]" class="form-control form-control-sm" placeholder="Denominación Fid."></div>
            <div class="col-3"><input type="text" name="__PREFIX__[rfc]" class="form-control form-control-sm" placeholder="RFC"></div>
            <div class="col-4"><input type="text" name="__PREFIX__[identificador_fideicomiso]" class="form-control form-control-sm" placeholder="ID Fideicomiso"></div>
        </div>
    </div>
</template>

<template id="tpl-apoderado">
    <div class="p-2 border rounded bg-light position-relative fep-item">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-1 fep-rm-btn" style="font-size:10px;"></button>
        <div class="mb-1">
            <select name="datos_formato[apoderados][__IDX__][tipo_poder]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_poder'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="fep-persona-block" data-prefix="datos_formato[apoderados][__IDX__]"></div>
    </div>
</template>

<template id="tpl-const-acc">
    <div class="p-2 border rounded bg-light position-relative fep-item">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-1 fep-rm-btn" style="font-size:10px;"></button>
        <div class="row g-1 mb-1">
            <div class="col-8">
                <select name="datos_formato[accionistas][__IDX__][cargo_accionista]" class="form-select form-select-sm">
                    @foreach(($fepCatalogos['cargos_accionista'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
                </select>
            </div>
            <div class="col-4"><input type="number" step="0.01" name="datos_formato[accionistas][__IDX__][numero_acciones]" class="form-control form-control-sm" placeholder="Acciones"></div>
        </div>
        <div class="fep-persona-block" data-prefix="datos_formato[accionistas][__IDX__]"></div>
    </div>
</template>

<template id="tpl-simple-acc">
    <div class="p-2 border rounded bg-light position-relative fep-item">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-1 fep-rm-btn" style="font-size:10px;"></button>
        <div class="mb-1"><input type="number" step="0.01" name="__PREFIX__[__IDX__][numero_acciones]" class="form-control form-control-sm" placeholder="Número de acciones"></div>
        <div class="fep-persona-block" data-prefix="__PREFIX__[__IDX__]"></div>
    </div>
</template>

<template id="tpl-persona-item">
    <div class="p-2 border rounded bg-light position-relative fep-item">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-1 fep-rm-btn" style="font-size:10px;"></button>
        <div class="fep-persona-block" data-prefix="__PREFIX__[__IDX__]"></div>
    </div>
</template>

<template id="tpl-sociedad">
    <div class="p-2 border rounded bg-light position-relative fep-item">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-1 fep-rm-btn" style="font-size:10px;"></button>
        <div class="row g-1">
            <div class="col-6"><input type="text" name="__PREFIX__[__IDX__][denominacion_razon]" class="form-control form-control-sm" placeholder="Denominación"></div>
            <div class="col-6"><input type="date" name="__PREFIX__[__IDX__][fecha_constitucion]" class="form-control form-control-sm"></div>
            <div class="col-4"><input type="text" name="__PREFIX__[__IDX__][rfc]" class="form-control form-control-sm" placeholder="RFC"></div>
            <div class="col-4"><input type="text" name="__PREFIX__[__IDX__][giro_mercantil]" list="dl-giros" class="form-control form-control-sm" placeholder="Giro"></div>
            <div class="col-4"><input type="text" name="__PREFIX__[__IDX__][folio_mercantil]" class="form-control form-control-sm" placeholder="Folio Merc."></div>
            <div class="col-4"><input type="number" step="0.01" name="__PREFIX__[__IDX__][capital_social_fijo]" class="form-control form-control-sm" placeholder="Cap. Fijo"></div>
            <div class="col-4"><input type="number" step="0.01" name="__PREFIX__[__IDX__][capital_social_variable]" class="form-control form-control-sm" placeholder="Cap. Var."></div>
            <div class="col-4"><input type="number" step="0.01" name="__PREFIX__[__IDX__][numero_total_acciones]" class="form-control form-control-sm" placeholder="Acciones"></div>
        </div>
    </div>
</template>

<template id="tpl-liquidacion">
    <div class="p-2 border rounded bg-light position-relative fep-item">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-1 fep-rm-btn" style="font-size:10px;"></button>
        <div class="row g-1">
            <div class="col-6"><input type="date" name="datos_formato[liquidaciones][__IDX__][fecha_pago]" class="form-control form-control-sm" value="{{ date('Y-m-d') }}"></div>
            <div class="col-6">
                <select name="datos_formato[liquidaciones][__IDX__][instrumento_monetario]" class="form-select form-select-sm">
                    @foreach(($fepCatalogos['instrumentos_monetarios'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
                </select>
            </div>
            <div class="col-6">
                <select name="datos_formato[liquidaciones][__IDX__][moneda]" class="form-select form-select-sm">
                    @foreach(array_slice($monedas, 0, 15, true) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
                </select>
            </div>
            <div class="col-6"><input type="number" step="0.01" name="datos_formato[liquidaciones][__IDX__][monto_operacion]" class="form-control form-control-sm" placeholder="Monto"></div>
        </div>
    </div>
</template>

<template id="tpl-fideicomitente">
    <div class="p-2 border rounded bg-light position-relative fep-item">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-1 fep-rm-btn" style="font-size:10px;"></button>
        <div class="row g-1 mb-1">
            <div class="col-6">
                <select name="datos_formato[fideicomitentes][__IDX__][tipo_movimiento]" class="form-select form-select-sm">
                    @foreach(($fepCatalogos['tipos_movimiento_comite'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
                </select>
            </div>
            <div class="col-6"><input type="number" step="0.01" name="datos_formato[fideicomitentes][__IDX__][patrimonios][0][monto]" class="form-control form-control-sm" placeholder="Monto aportado"></div>
            <input type="hidden" name="datos_formato[fideicomitentes][__IDX__][patrimonios][0][clase]" value="monetario">
            <input type="hidden" name="datos_formato[fideicomitentes][__IDX__][patrimonios][0][moneda]" value="1">
        </div>
        <div class="fep-persona-block" data-prefix="datos_formato[fideicomitentes][__IDX__]"></div>
    </div>
</template>

<template id="tpl-fideicomisario">
    <div class="p-2 border rounded bg-light position-relative fep-item">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-1 fep-rm-btn" style="font-size:10px;"></button>
        <div class="mb-1">
            <select name="datos_formato[fideicomisarios][__IDX__][tipo_movimiento]" class="form-select form-select-sm">
                @foreach(($fepCatalogos['tipos_movimiento_comite'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
            </select>
        </div>
        <div class="fep-persona-block" data-prefix="datos_formato[fideicomisarios][__IDX__]"></div>
    </div>
</template>

<template id="tpl-garantia">
    <div class="p-2 border rounded bg-light position-relative fep-item">
        <button type="button" class="btn-close position-absolute top-0 end-0 m-1 fep-rm-btn" style="font-size:10px;"></button>
        <div class="row g-1 mb-1">
            <div class="col-6">
                <select name="datos_formato[garantias][__IDX__][tipo_garantia]" class="form-select form-select-sm">
                    @foreach(($fepCatalogos['tipos_garantia'] ?? []) as $k => $v) <option value="{{ $k }}">{{ $k }} - {{ $v }}</option> @endforeach
                </select>
            </div>
            <div class="col-6"><input type="text" name="datos_formato[garantias][__IDX__][descripcion_garantia]" class="form-control form-control-sm" placeholder="Descripción / Folio"></div>
            <div class="col-4"><input type="number" step="0.01" name="datos_formato[garantias][__IDX__][valor_referencia]" class="form-control form-control-sm" placeholder="Valor ref."></div>
            <div class="col-4"><input type="text" name="datos_formato[garantias][__IDX__][codigo_postal]" class="form-control form-control-sm" placeholder="C.P."></div>
            <div class="col-4"><input type="text" name="datos_formato[garantias][__IDX__][folio_real]" class="form-control form-control-sm" placeholder="Folio real"></div>
        </div>
        <div class="fep-persona-block" data-prefix="datos_formato[garantias][__IDX__]"></div>
    </div>
</template>
