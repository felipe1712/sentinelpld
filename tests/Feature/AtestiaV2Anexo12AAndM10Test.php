<?php

namespace Tests\Feature;

use App\Models\AtestiaActo;
use App\Models\AtestiaAviso;
use App\Models\AtestiaCliente;
use App\Models\AtestiaNotaria;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Atestia\Anexo12AXmlService;
use App\Services\Atestia\AvisoCalendarService;
use App\Services\Atestia\Connectors\ManualVerificacionConnector;
use App\Services\Atestia\M10VerificacionService;
use Database\Seeders\AtestiaRolesSeeder;
use Database\Seeders\AtestiaV2ParametrosAndSchemasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AtestiaV2Anexo12AAndM10Test extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private AtestiaNotaria $notaria;
    private User $notario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AtestiaV2ParametrosAndSchemasSeeder::class);
        $this->seed(AtestiaRolesSeeder::class);

        $this->tenant = Tenant::create([
            'name'   => 'Notaría V2 XML',
            'activo' => true,
        ]);

        $this->notaria = AtestiaNotaria::create([
            'tenant_id'          => $this->tenant->id,
            'rfc'                => 'NVX200101AAA',
            'titular'            => 'Lic. Roberto Silva',
            'tipo_fedatario'     => 'NOTARIO',
            'perfil_apartado'    => 'A',
            'perfil_servicio'    => 'pro',
            'numero_fedatario'   => '45',
            'entidad_federativa' => 'CDMX',
        ]);

        $this->notario = User::factory()->create(['tenant_id' => $this->tenant->id, 'avatar' => 'avatar-1.jpg']);
        $this->notario->assignRole('notario');
    }

    public function test_anexo_12a_xml_validates_against_structural_xsd_and_modificatorio_t28(): void
    {
        $acto = AtestiaActo::create([
            'tenant_id'          => $this->tenant->id,
            'notaria_id'         => $this->notaria->id,
            'apartado'           => 'A',
            'tipo_inciso'        => 'b',
            'subtipo'            => 'otorgamiento_poder',
            'instrumento_no'     => '1001',
            'fecha_otorgamiento' => '2027-06-15',
            'prioridad'          => 1,
            'tipo_alerta'        => '100',
            'persona_aviso_json' => [
                'nombre'           => 'JUAN',
                'apellido_paterno' => 'PEREZ',
                'apellido_materno' => 'LOPEZ',
                'rfc'              => 'PELJ800101ABC',
            ],
            'datos_formato_json' => [
                'poderdante' => ['tipo' => 'PF', 'nombre' => 'JUAN', 'apellido_paterno' => 'PEREZ', 'apellido_materno' => 'LOPEZ'],
                'apoderados' => [['tipo_poder' => '1', 'tipo' => 'PF', 'nombre' => 'MARIA', 'apellido_paterno' => 'RUIZ', 'apellido_materno' => 'DIAZ']],
            ],
        ]);

        $calSvc = app(AvisoCalendarService::class);
        $aviso = $calSvc->scheduleMonthlyAviso($acto, 'portal');

        // T28: Crear aviso modificatorio (una sola vez dentro de 30 días)
        $mod = $calSvc->createModificatorio($aviso, '2027-12345', 'Corrección de RFC del apoderado');
        $this->assertTrue($mod->es_modificatorio);

        // Segundo modificatorio debe ser rechazado
        $rejected = false;
        try {
            $calSvc->createModificatorio($aviso->fresh(), '2027-12346', 'Segundo intento');
        } catch (ValidationException $e) {
            $rejected = true;
        }
        $this->assertTrue($rejected);

        $xmlSvc = app(Anexo12AXmlService::class);
        $xml = $xmlSvc->buildAnexo12AXml($acto, $this->notaria, $mod);
        $this->assertStringContainsString('<modificatorio>', $xml);

        $validation = $xmlSvc->validateAgainstXsd($xml);
        $this->assertTrue($validation['valid'], 'XSD errors: ' . implode('; ', $validation['errors']));
    }

    public function test_t06_m10_hash_chain_and_local_uif_list_triggers_a03(): void
    {
        $m10 = app(M10VerificacionService::class);

        $cliente = AtestiaCliente::create([
            'tenant_id'           => $this->tenant->id,
            'notaria_id'          => $this->notaria->id,
            'tipo'                => 'PF',
            'nombre_razon_social' => 'Sujeto Lista UIF',
        ]);

        // Cadena de hash en M10
        $ev1 = $m10->registrarVerificacion($cliente, new ManualVerificacionConnector(), ['reporte_id' => 'R1']);
        $ev2 = $m10->registrarVerificacion($cliente, new ManualVerificacionConnector(), ['reporte_id' => 'R2', 'inconsistencia_detectada' => true], true);

        $this->assertNull($ev1->hash_prev);
        $this->assertEquals($ev1->hash, $ev2->hash_prev);
        $this->assertDatabaseHas('atestia_alertas', ['cliente_id' => $cliente->id, 'regla_id' => 'A18']);

        // Lista UIF local -> A03
        $m10->loadLocalUifEntry($this->tenant->id, 'Sujeto Lista UIF', null, null, 'OFICIO-UIF-2026', $this->notario->id);
        $alertaA03 = $m10->checkLocalUifList($cliente);
        $this->assertNotNull($alertaA03);
        $this->assertEquals('A03', $alertaA03->regla_id);
        $this->assertEquals('CRITICA', $alertaA03->severidad);
    }

    public function test_m8_audit_package_contains_7_sections_art47(): void
    {
        $this->actingAs($this->notario);

        $res = $this->getJson(route('atestia.auditoria.index', ['export_json' => 1]));
        $res->assertOk();
        $res->assertJsonStructure([
            'nota_alcance',
            'plantilla_art47' => [
                '1_presentacion',
                '2_objeto',
                '3_volumen_y_muestreo',
                '4_proceso_y_efectividad',
                '5_hallazgos_y_seguimiento',
                '6_resultados_cumplimiento',
                '7_acciones_y_recomendaciones',
            ],
            'efectividad_controles',
        ]);
    }
}
