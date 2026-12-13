<?php

namespace Tests\Feature;

use App\Models\AtestiaActividadVulnerable;
use App\Models\AtestiaActo;
use App\Models\AtestiaCliente;
use App\Models\AtestiaNotaria;
use App\Models\AtestiaParametro;
use App\Models\AtestiaSatFormatoCampo;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Atestia\ActoThresholdAndAccumulationService;
use App\Services\Atestia\AvisoCalendarService;
use App\Services\Atestia\SatAvisoVdesXmlService;
use Carbon\Carbon;
use Database\Seeders\AtestiaRolesSeeder;
use Database\Seeders\AtestiaV2ParametrosAndSchemasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtestiaActividad17VInmobiliarioTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private AtestiaNotaria $notaria;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AtestiaV2ParametrosAndSchemasSeeder::class);
        $this->seed(AtestiaRolesSeeder::class);

        $this->tenant = Tenant::create(['name' => 'Desarrolladora Residencial MX', 'activo' => true]);
        $this->notaria = AtestiaNotaria::create([
            'tenant_id'                  => $this->tenant->id,
            'rfc'                        => 'DRM200101AAA', // 6to dígito = '0' -> +5 días hábiles
            'titular'                    => 'Ing. Luis Castro',
            'tipo_fedatario'             => 'SUJETO_OBLIGADO',
            'actividad_vulnerable_clave' => '17-V',
            'tipo_sujeto_obligado'       => 'SUJETO_OBLIGADO',
            'perfil_apartado'            => 'G',
            'perfil_servicio'            => 'pro',
        ]);

        $this->admin = User::factory()->create(['tenant_id' => $this->tenant->id, 'avatar' => 'avatar-1.jpg']);
        $this->admin->assignRole('administrador');
    }

    public function test_17_v_imports_160_vdes_fields_and_brochure_tooltips(): void
    {
        $campos = AtestiaSatFormatoCampo::where('actividad_clave', '17-V')
            ->where('sat_clave', 'V_des')
            ->get();

        $this->assertCount(160, $campos);
        $this->assertCount(7, $campos->groupBy('hoja'));

        $act = AtestiaActividadVulnerable::findByClave('17-V');
        $this->assertNotNull($act);
        $this->assertArrayHasKey('excepcion_27bis', $act->tooltips_json);
        $this->assertArrayHasKey('facilidad_rfc', $act->tooltips_json);
    }

    public function test_art27_bis_first_sale_exemption_and_vdes_xml_generation(): void
    {
        $uma = (float) AtestiaParametro::getValor('uma_diaria_mxn', 117.31, '2026-12-01');
        $cliente = AtestiaCliente::create([
            'tenant_id'           => $this->tenant->id,
            'notaria_id'          => $this->notaria->id,
            'tipo'                => 'PF',
            'nombre_razon_social' => 'Comprador Vivienda',
        ]);

        // Caso 1: Primera venta con excepción Art. 27 Bis fr. III (>= 8,025 UMA pero exenta de aviso)
        $actoExento = AtestiaActo::create([
            'tenant_id'                  => $this->tenant->id,
            'notaria_id'                 => $this->notaria->id,
            'actividad_vulnerable_clave' => '17-V',
            'apartado'                   => 'G',
            'tipo_inciso'                => 'a',
            'fecha_otorgamiento'         => '2026-12-05',
            'valor_precio'               => round(9000 * $uma, 2),
            'es_primera_venta'           => true,
            'excepcion_art27_bis'        => true,
        ]);

        $evalExento = app(ActoThresholdAndAccumulationService::class)->evaluateActo($actoExento);
        $this->assertTrue($evalExento['requiere_identificacion']);
        $this->assertTrue($evalExento['exento_art27_bis']);
        $this->assertFalse($evalExento['requiere_aviso']);

        // Caso 2: Desarrollo normal >= 8,025 UMA -> genera aviso y XML V_des
        $actoAviso = AtestiaActo::create([
            'tenant_id'                  => $this->tenant->id,
            'notaria_id'                 => $this->notaria->id,
            'actividad_vulnerable_clave' => '17-V',
            'apartado'                   => 'G',
            'tipo_inciso'                => 'a',
            'instrumento_no'             => 'DES-2026-01',
            'fecha_otorgamiento'         => '2026-12-05',
            'valor_precio'               => round(10000 * $uma, 2),
            'datos_formato_json'         => [
                'v_des' => [
                    'Aviso'      => ['rfc' => 'DRM200101AAA', 'periodo_aaaamm' => '202612', 'referencia' => 'DES-2026-01'],
                    'RecPropios' => ['instrumento_monetario' => 'Transferencia', 'monto_de_aportacion' => '1500000'],
                ],
            ],
        ]);

        $evalAviso = app(ActoThresholdAndAccumulationService::class)->evaluateActo($actoAviso);
        $this->assertTrue($evalAviso['requiere_aviso']);

        $xml = app(SatAvisoVdesXmlService::class)->buildVdesXml($actoAviso, $this->notaria);
        $this->assertStringContainsString('<clave_actividad>DIN</clave_actividad>', $xml);
        $this->assertStringContainsString('<recpropios>', $xml);
    }

    public function test_facilidad_rfc_sixth_digit_and_informe_en_ceros_download(): void
    {
        $cal = app(AvisoCalendarService::class);

        // 6to dígito = '1' -> +1 día hábil después del 17
        $f1 = $cal->calculateFechaLimiteConFacilidadRfc(Carbon::parse('2026-11-10'), 'ABC201101XYZ');
        $this->assertEquals('1', $f1['sexto_digito_rfc']);
        $this->assertEquals(1, $f1['dias_habiles_extra']);

        // 6to dígito = '0' -> +5 días hábiles después del 17
        $f0 = $cal->calculateFechaLimiteConFacilidadRfc(Carbon::parse('2026-11-10'), 'DRM200101AAA');
        $this->assertEquals('0', $f0['sexto_digito_rfc']);
        $this->assertEquals(5, $f0['dias_habiles_extra']);

        $this->actingAs($this->admin);
        $res = $this->get(route('atestia.avisos.informe-ceros', ['mes' => '202611']));
        $res->assertOk();
        $this->assertStringContainsString('<mes_reportado>202611</mes_reportado>', $res->getContent());
    }

    public function test_alertas_index_client_show_and_grouped_monthly_avisos_work(): void
    {
        $uma = (float) AtestiaParametro::getValor('uma_diaria_mxn', 117.31, '2026-12-01');
        $cliente = AtestiaCliente::create([
            'tenant_id'           => $this->tenant->id,
            'notaria_id'          => $this->notaria->id,
            'tipo'                => 'PF',
            'nombre_razon_social' => 'Lucía Robles',
        ]);

        // Excepción Art. 27 Bis marcada sola (sin es_primera_venta) -> sigue exenta
        $actoExento = AtestiaActo::create([
            'tenant_id'                  => $this->tenant->id,
            'notaria_id'                 => $this->notaria->id,
            'actividad_vulnerable_clave' => '17-V',
            'apartado'                   => 'G',
            'tipo_inciso'                => 'a',
            'fecha_otorgamiento'         => '2026-12-05',
            'valor_precio'               => round(9000 * $uma, 2),
            'excepcion_art27_bis'        => true,
        ]);
        $eval = app(ActoThresholdAndAccumulationService::class)->evaluateActo($actoExento);
        $this->assertFalse($eval['requiere_aviso']);

        // Dos actos en el mismo mes se agrupan en un solo aviso mensual
        $cal = app(AvisoCalendarService::class);
        $a1 = AtestiaActo::create([
            'tenant_id' => $this->tenant->id, 'notaria_id' => $this->notaria->id,
            'actividad_vulnerable_clave' => '17-V', 'apartado' => 'G', 'tipo_inciso' => 'a',
            'fecha_otorgamiento' => '2026-11-05', 'valor_precio' => round(9000 * $uma, 2),
        ]);
        $a2 = AtestiaActo::create([
            'tenant_id' => $this->tenant->id, 'notaria_id' => $this->notaria->id,
            'actividad_vulnerable_clave' => '17-V', 'apartado' => 'G', 'tipo_inciso' => 'a',
            'fecha_otorgamiento' => '2026-11-18', 'valor_precio' => round(9500 * $uma, 2),
        ]);
        $av1 = $cal->scheduleMonthlyAviso($a1, 'portal');
        $av2 = $cal->scheduleMonthlyAviso($a2, 'portal');
        $this->assertEquals($av1->id, $av2->id);
        $this->assertCount(2, $av2->fresh()->acto_ids);

        // Alertas 200 OK (sin error 500) y Detalle de Cliente 200 OK
        \App\Models\AtestiaAlerta::create([
            'tenant_id' => $this->tenant->id, 'notaria_id' => $this->notaria->id,
            'acto_id' => $a1->id, 'cliente_id' => $cliente->id,
            'regla_id' => 'A01', 'severidad' => 'ALTA', 'estado' => 'nueva',
            'titulo' => 'Prueba alerta',
        ]);

        $this->actingAs($this->admin);
        $this->get(route('atestia.alertas.index'))->assertOk();
        $this->get(route('atestia.clientes.show', $cliente->id))->assertOk();
        $this->get(route('atestia.avisos.index'))->assertOk();

        // Mezcla de Actos en Auditoría (M3) debe contar los actos de 17-V con aviso
        $ebrInst = app(\App\Services\Atestia\AtestiaNotariaEbrService::class)->generateInstitutionalReport($this->notaria);
        $this->assertGreaterThan(0, $ebrInst['componentes']['mezcla_actos']);

        // Pago chico en efectivo ($50k) en acto grande ($2M) -> alerta A08 ALTA sin bloquear
        $acto2M = AtestiaActo::create([
            'tenant_id' => $this->tenant->id, 'notaria_id' => $this->notaria->id,
            'actividad_vulnerable_clave' => '17-V', 'apartado' => 'G', 'tipo_inciso' => 'a',
            'fecha_otorgamiento' => '2026-12-10', 'valor_precio' => 2000000.00,
        ]);
        app(ActoThresholdAndAccumulationService::class)->evaluateActo($acto2M);
        $pago50k = \App\Models\AtestiaPago::create([
            'tenant_id' => $this->tenant->id, 'acto_id' => $acto2M->id,
            'forma' => 'efectivo', 'monto' => 50000.00, 'fecha' => '2026-12-10',
        ]);
        $res50k = app(\App\Services\Atestia\CashMonitorService::class)->validatePago($acto2M->fresh(), $pago50k);
        $this->assertFalse($res50k['bloqueado_art32']);
        $this->assertTrue($res50k['alerta_preventiva_efectivo']);
        $this->assertNotEquals('bloqueado_efectivo', $acto2M->fresh()->estado);
    }
}
