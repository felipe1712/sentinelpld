<?php

namespace Tests\Feature;

use App\Models\AtestiaActividadVulnerable;
use App\Models\AtestiaActo;
use App\Models\AtestiaActoParte;
use App\Models\AtestiaCliente;
use App\Models\AtestiaNotaria;
use App\Models\AtestiaPago;
use App\Models\AtestiaParametro;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Atestia\ActoThresholdAndAccumulationService;
use App\Services\Atestia\CashMonitorService;
use Database\Seeders\AtestiaRolesSeeder;
use Database\Seeders\AtestiaV2ParametrosAndSchemasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtestiaActividadesVulnerablesTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AtestiaV2ParametrosAndSchemasSeeder::class);
        $this->seed(AtestiaRolesSeeder::class);

        $this->superAdmin = User::factory()->create(['tenant_id' => null, 'avatar' => 'avatar-1.jpg']);
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_seeder_loads_all_21_vulnerable_activity_rules(): void
    {
        $this->assertEquals(21, AtestiaActividadVulnerable::count());
        $this->assertNotNull(AtestiaActividadVulnerable::findByClave('17-I'));
        $this->assertNotNull(AtestiaActividadVulnerable::findByClave('17-V-BIS'));
        $this->assertNotNull(AtestiaActividadVulnerable::findByClave('17-XII-A'));
        $this->assertNotNull(AtestiaActividadVulnerable::findByClave('17-XV'));
        $this->assertNotNull(AtestiaActividadVulnerable::findByClave('17-XVI'));
    }

    public function test_superadmin_can_onboard_non_notary_vulnerable_activity_tenant(): void
    {
        $this->actingAs($this->superAdmin);

        $res = $this->post(route('atestia.admin.notarias.store'), [
            'nombre_comercial'           => 'Arrendadora del Centro SA',
            'rfc'                        => 'ACE200101AAA',
            'titular'                    => 'María Torres',
            'actividad_vulnerable_clave' => '17-XV',
            'perfil_servicio'            => 'pro',
            'entidad_federativa'         => 'CDMX',
            'admin_name'                 => 'Admin Arrendadora',
            'admin_email'                => 'admin@arrendadora.test',
            'admin_password'             => 'Secret1234',
        ]);

        $res->assertRedirect(route('atestia.admin.notarias.index'));
        $this->assertDatabaseHas('atestia_notarias', [
            'rfc'                        => 'ACE200101AAA',
            'actividad_vulnerable_clave' => '17-XV',
            'tipo_sujeto_obligado'       => 'SUJETO_OBLIGADO',
        ]);
    }

    public function test_arrendamiento_17_xv_thresholds_accumulation_and_art32_cash_limit(): void
    {
        $uma = (float) AtestiaParametro::getValor('uma_diaria_mxn', 117.31, '2026-12-01');
        $tenant = Tenant::create(['name' => 'Inmobiliaria Renta', 'activo' => true]);
        $notaria = AtestiaNotaria::create([
            'tenant_id'                  => $tenant->id,
            'rfc'                        => 'IRE200101AAA',
            'titular'                    => 'Carlos Vega',
            'tipo_fedatario'             => 'SUJETO_OBLIGADO',
            'actividad_vulnerable_clave' => '17-XV',
            'tipo_sujeto_obligado'       => 'SUJETO_OBLIGADO',
            'perfil_apartado'            => 'G',
            'perfil_servicio'            => 'pro',
        ]);
        $cliente = AtestiaCliente::create([
            'tenant_id'           => $tenant->id,
            'notaria_id'          => $notaria->id,
            'tipo'                => 'PF',
            'nombre_razon_social' => 'Inquilino Uno',
        ]);

        $thr = app(ActoThresholdAndAccumulationService::class);
        $cash = app(CashMonitorService::class);

        // Renta 1: 1,700 UMAs (>= 1,605 ID, < 3,210 Aviso) -> requiere_identificacion=true, requiere_aviso=false
        $acto1 = AtestiaActo::create([
            'tenant_id'                  => $tenant->id,
            'notaria_id'                 => $notaria->id,
            'actividad_vulnerable_clave' => '17-XV',
            'apartado'                   => 'G',
            'tipo_inciso'                => 'a',
            'fecha_otorgamiento'         => '2026-12-01',
            'valor_precio'               => round(1700 * $uma, 2),
        ]);
        AtestiaActoParte::create(['acto_id' => $acto1->id, 'cliente_id' => $cliente->id, 'rol' => 'arrendatario', 'monto' => $acto1->valor_precio]);

        $e1 = $thr->evaluateActo($acto1);
        $this->assertTrue($e1['requiere_identificacion']);
        $this->assertFalse($e1['requiere_aviso']);

        // Renta 2 en < 6 meses: otros 1,700 UMAs -> acumula 3,400 >= 3,210 -> requiere_aviso=true por acumulación
        $acto2 = AtestiaActo::create([
            'tenant_id'                  => $tenant->id,
            'notaria_id'                 => $notaria->id,
            'actividad_vulnerable_clave' => '17-XV',
            'apartado'                   => 'G',
            'tipo_inciso'                => 'a',
            'fecha_otorgamiento'         => '2026-12-15',
            'valor_precio'               => round(1700 * $uma, 2),
        ]);
        AtestiaActoParte::create(['acto_id' => $acto2->id, 'cliente_id' => $cliente->id, 'rol' => 'arrendatario', 'monto' => $acto2->valor_precio]);

        $e2 = $thr->evaluateActo($acto2);
        $this->assertTrue($e2['requiere_aviso']);
        $this->assertTrue($e2['por_acumulacion']);

        // Pago en efectivo en renta >= 3,210 UMAs -> bloqueo Art. 32
        $acto3 = AtestiaActo::create([
            'tenant_id'                  => $tenant->id,
            'notaria_id'                 => $notaria->id,
            'actividad_vulnerable_clave' => '17-XV',
            'apartado'                   => 'G',
            'tipo_inciso'                => 'a',
            'fecha_otorgamiento'         => '2026-12-20',
            'valor_precio'               => round(3300 * $uma, 2),
        ]);
        $thr->evaluateActo($acto3);
        $pago = AtestiaPago::create([
            'tenant_id' => $tenant->id,
            'acto_id'   => $acto3->id,
            'forma'     => 'efectivo',
            'monto'     => $acto3->valor_precio,
            'fecha'     => '2026-12-20',
        ]);
        $resCash = $cash->validatePago($acto3->fresh(), $pago);
        $this->assertTrue($resCash['bloqueado_art32']);
    }

    public function test_activos_virtuales_17_xvi_triggers_aviso_by_commission_threshold(): void
    {
        $uma = (float) AtestiaParametro::getValor('uma_diaria_mxn', 117.31, '2026-12-01');
        $tenant = Tenant::create(['name' => 'Crypto Exchange MX', 'activo' => true]);
        $notaria = AtestiaNotaria::create([
            'tenant_id'                  => $tenant->id,
            'rfc'                        => 'CEM200101AAA',
            'titular'                    => 'Sofía Lara',
            'tipo_fedatario'             => 'SUJETO_OBLIGADO',
            'actividad_vulnerable_clave' => '17-XVI',
            'tipo_sujeto_obligado'       => 'SUJETO_OBLIGADO',
            'perfil_apartado'            => 'G',
            'perfil_servicio'            => 'pro',
        ]);

        // Operación menor a 210 UMA (100 UMA), pero comisión >= 4 UMA (5 UMA) -> requiere aviso
        $acto = AtestiaActo::create([
            'tenant_id'                  => $tenant->id,
            'notaria_id'                 => $notaria->id,
            'actividad_vulnerable_clave' => '17-XVI',
            'apartado'                   => 'G',
            'tipo_inciso'                => 'a',
            'fecha_otorgamiento'         => '2026-12-01',
            'valor_precio'               => round(100 * $uma, 2),
            'monto_comision'             => round(5 * $uma, 2),
        ]);

        $eval = app(ActoThresholdAndAccumulationService::class)->evaluateActo($acto);
        $this->assertTrue($eval['requiere_aviso']);
        $this->assertEquals('17-XVI', $eval['actividad_clave']);
    }
}
