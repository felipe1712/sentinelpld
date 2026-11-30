<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuración Base de Atestia (Notarías Apartado A y Corredores Apartado B)
    |--------------------------------------------------------------------------
    | Los umbrales, UMA y fechas regulatorias se leen en runtime desde la tabla
    | `atestia_parametros` (con vigencia y fuente). Estos valores sirven como
    | semilla inicial (Seeder) y nunca deben quedar fijos en código de negocio.
    */
    'parametros_default' => [
        [
            'clave' => 'uma_diaria_mxn',
            'valor' => '113.14',
            'tipo' => 'decimal',
            'vigente_desde' => '2025-02-01',
            'vigente_hasta' => '2026-01-31',
            'fuente' => 'INEGI (DOF 10-ene-2025, vigente hasta 31-ene-2026)',
            'descripcion' => 'Valor diario de la UMA en MXN vigente del 1-feb-2025 al 31-ene-2026.',
        ],
        [
            'clave' => 'uma_diaria_mxn',
            'valor' => '117.31',
            'tipo' => 'decimal',
            'vigente_desde' => '2026-02-01',
            'vigente_hasta' => null,
            'fuente' => 'INEGI (DOF 9-ene-2026, vigente desde 1-feb-2026)',
            'descripcion' => 'Valor diario de la UMA en MXN vigente para cálculo de umbrales LFPIORPI.',
        ],
        [
            'clave' => 'umbral_aviso_A_a_umas',
            'valor' => '8000',
            'tipo' => 'integer',
            'vigente_desde' => '2025-07-17',
            'fuente' => 'LFPIORPI Art. 17 fr. XII Apartado A inciso a)',
            'descripcion' => 'Transmisión o constitución de derechos reales sobre inmuebles (Apartado A-a).',
        ],
        [
            'clave' => 'umbral_aviso_A_d_umas',
            'valor' => '4000',
            'tipo' => 'integer',
            'vigente_desde' => '2025-07-17',
            'fuente' => 'LFPIORPI Art. 17 fr. XII Apartado A inciso d)',
            'descripcion' => 'Constitución o modificación de fideicomisos traslativos o de garantía (Apartado A-d).',
        ],
        [
            'clave' => 'umbral_aviso_B_a_umas',
            'valor' => '8025',
            'tipo' => 'integer',
            'vigente_desde' => '2025-07-17',
            'fuente' => 'LFPIORPI Art. 17 fr. XII Apartado B inciso a) + Reglamento Art. 29',
            'descripcion' => 'Avalúos de bienes utilizando fe pública (Corredores Públicos).',
        ],
        [
            'clave' => 'art32_efectivo_inmuebles_umas',
            'valor' => '8025',
            'tipo' => 'integer',
            'vigente_desde' => '2025-07-17',
            'fuente' => 'LFPIORPI Art. 32 fr. I (reforma DOF 16-jul-2025)',
            'descripcion' => 'Límite de prohibición de uso de efectivo y metales en inmuebles.',
        ],
        [
            'clave' => 'art32_efectivo_otros_umas',
            'valor' => '3210',
            'tipo' => 'integer',
            'vigente_desde' => '2025-07-17',
            'fuente' => 'LFPIORPI Art. 32 frs. II a VIII (reforma DOF 16-jul-2025)',
            'descripcion' => 'Límite de prohibición de uso de efectivo en acciones, partes sociales, vehículos, joyería, etc.',
        ],
        [
            'clave' => 'art33_forma_pago_umas',
            'valor' => '8025',
            'tipo' => 'integer',
            'vigente_desde' => '2025-07-17',
            'fuente' => 'LFPIORPI Art. 33',
            'descripcion' => 'Umbral a partir del cual el notario debe identificar y documentar la forma de pago.',
        ],
        [
            'clave' => 'ventana_acumulacion_meses',
            'valor' => '6',
            'tipo' => 'integer',
            'vigente_desde' => '2025-07-17',
            'fuente' => 'LFPIORPI Art. 17 penúltimo párrafo / Acuerdo 115/2026 Art. 19',
            'descripcion' => 'Ventana de acumulación en meses desde el primer acto.',
        ],
        [
            'clave' => 'anexo_12a_actualizado',
            'valor' => 'desconocido',
            'tipo' => 'string',
            'vigente_desde' => '2026-03-27',
            'fuente' => 'Reglamento LFPIORPI Transitorio Sexto fr. III',
            'descripcion' => 'Valores: si | no | desconocido. Si es no/desconocido, marca paquetes como PENDIENTE_DE_FORMATO.',
        ],
        [
            'clave' => 'formatos_24h_vigente_desde',
            'valor' => '2027-06-01',
            'tipo' => 'string',
            'vigente_desde' => '2026-11-30',
            'fuente' => 'Acuerdo 115/2026 Transitorio Quinto + Resolución formatos DOF 24-sep-2026 Transitorio Quinto',
            'descripcion' => 'Fecha desde la cual es exigible el envío de avisos 24h (1-jun-2027).',
        ],
        [
            'clave' => 'anexo_12a_vigente_desde',
            'valor' => '2027-06-01',
            'tipo' => 'string',
            'vigente_desde' => '2026-11-30',
            'fuente' => 'Resolución de formatos DOF 24-sep-2026 Transitorio Primero y Segundo',
            'descripcion' => 'Fecha desde la cual entra en vigor el Anexo 12-A reformado (1-jun-2027). Antes de esta fecha queda en PENDIENTE_DE_FORMATO.',
        ],
        [
            'clave' => 'pep_asimilado_extranjero_grado',
            'valor' => 'ALTO',
            'tipo' => 'string',
            'vigente_desde' => '2026-11-30',
            'fuente' => 'Acuerdo 115/2026 Arts. 23 Bis 4 y 23 Quáter (Política de la notaría)',
            'descripcion' => 'Grado de riesgo asignado a asimilados de PEP extranjera confirmados.',
        ],
        [
            'clave' => 'pep_asimilados_alcance',
            'valor' => '{"tipos":["conyuge","concubino","pariente_consanguineo","pariente_afinidad","socio_patrimonial"],"grado_max_parentesco":2,"post_cargo_nacional_anios":1}',
            'tipo' => 'json',
            'vigente_desde' => '2026-11-30',
            'fuente' => 'Acuerdo 115/2026 Art. 23 Quáter',
            'descripcion' => 'Alcance de vínculos asimilados a PEP (parentesco hasta 2o grado y socios patrimoniales).',
        ],
        [
            'clave' => 'brecha_catastral_pct',
            'valor' => '25',
            'tipo' => 'decimal',
            'vigente_desde' => '2026-11-30',
            'fuente' => 'Indicador propio ORPI (A10) - Metodología EBR',
            'descripcion' => 'Porcentaje máximo de brecha entre precio y valor catastral/avalúo antes de disparar alerta A10.',
        ],
        [
            'clave' => 'reventa_inmueble_meses',
            'valor' => '12',
            'tipo' => 'integer',
            'vigente_desde' => '2026-11-30',
            'fuente' => 'Indicador propio ORPI (A11) - Metodología EBR',
            'descripcion' => 'Meses mínimos entre transmisiones del mismo inmueble antes de disparar alerta A11.',
        ],
        [
            'clave' => 'secuencia_societaria_dias',
            'valor' => '90',
            'tipo' => 'integer',
            'vigente_desde' => '2026-11-30',
            'fuente' => 'Indicador propio ORPI (A13) - Metodología EBR',
            'descripcion' => 'Días entre constitución, aumento de capital y venta de acciones para disparar alerta A13.',
        ],
        [
            'clave' => 'multas_lfpiorpi_json',
            'valor' => '{"art53_i_iv":{"min_uma":200,"max_uma":2000,"fuente":"LFPIORPI Art. 54 fr. I (Art. 53 fr. I-IV)"},"art53_v":{"min_uma":2000,"max_uma":10000,"fuente":"LFPIORPI Art. 54 fr. II (Art. 53 fr. V)"},"art53_vi_vii":{"min_uma":10000,"max_uma":65000,"pct_min":10,"pct_max":100,"fuente":"LFPIORPI Art. 54 fr. III (Art. 53 fr. VI-VII)"}}',
            'tipo' => 'json',
            'vigente_desde' => '2025-07-17',
            'fuente' => 'LFPIORPI Arts. 53 y 54 (reforma DOF 16-jul-2025)',
            'descripcion' => 'Rangos de multas en UMAs y porcentajes para proyección económica en M11.',
        ],
        [
            'clave' => 'auditoria_plazos_json',
            'valor' => '{"entrega_dictamen_mes":3,"retencion_dictamen_anios":5,"retencion_expediente_anios":10}',
            'tipo' => 'json',
            'vigente_desde' => '2026-11-30',
            'fuente' => 'Acuerdo 115/2026 Arts. 50 y 51; Ley Art. 18 fr. IV',
            'descripcion' => 'Plazos de entrega de dictamen (último día hábil de marzo) y retención documental.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Catálogo de Actos por Apartado (A: Notarios, B: Corredores)
    |--------------------------------------------------------------------------
    */
    'catalogo_actos' => [
        'A' => [
            'a' => ['nombre' => 'Transmisión o constitución de derechos reales sobre inmuebles', 'siempre_aviso' => false, 'acumula' => true,  'canal' => 'fiscal', 'umbral_clave' => 'umbral_aviso_A_a_umas'],
            'b' => ['nombre' => 'Poderes irrevocables para actos de administración o dominio',     'siempre_aviso' => true,  'acumula' => false, 'canal' => 'portal', 'umbral_clave' => null],
            'c' => ['nombre' => 'Constitución/modificación de personas morales, acciones y partes', 'siempre_aviso' => true,  'acumula' => true,  'canal' => 'portal', 'umbral_clave' => null],
            'd' => ['nombre' => 'Constitución o modificación de fideicomisos traslativos/garantía', 'siempre_aviso' => false, 'acumula' => true,  'canal' => 'portal', 'umbral_clave' => 'umbral_aviso_A_d_umas'],
            'e' => ['nombre' => 'Contratos de mutuo o crédito con acreedor no financiero',          'siempre_aviso' => true,  'acumula' => false, 'canal' => 'portal', 'umbral_clave' => null],
        ],
        'B' => [
            'a' => ['nombre' => 'Avalúos de bienes utilizando fe pública',                          'siempre_aviso' => false, 'acumula' => false, 'canal' => 'portal', 'umbral_clave' => 'umbral_aviso_B_a_umas'],
            'b' => ['nombre' => 'Constitución/modificación de personas morales mercantiles/acciones','siempre_aviso' => true,  'acumula' => false, 'canal' => 'portal', 'umbral_clave' => null],
            'c' => ['nombre' => 'Constitución, modificación o cesión de derechos de fideicomisos',  'siempre_aviso' => true,  'acumula' => false, 'canal' => 'portal', 'umbral_clave' => null],
            'd' => ['nombre' => 'Mutuo o crédito mercantil con acreedor fuera del sistema financiero','siempre_aviso' => true,  'acumula' => false, 'canal' => 'portal', 'umbral_clave' => null],
        ],
    ],
];
