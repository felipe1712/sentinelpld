<?php

namespace Tests\Feature;

use App\Models\AtestiaActo;
use App\Models\AtestiaCliente;
use App\Models\AtestiaNotaria;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Atestia\FepXmlGeneratorService;
use Database\Seeders\AtestiaParametroSeeder;
use Database\Seeders\AtestiaRolesSeeder;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FepXmlGenerationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private AtestiaNotaria $notaria;
    private AtestiaCliente $cliente;
    private User $notario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AtestiaParametroSeeder::class);
        $this->seed(AtestiaRolesSeeder::class);

        $this->tenant = Tenant::create(['name' => 'Notaría 10', 'activo' => true]);
        $this->notaria = AtestiaNotaria::create([
            'tenant_id'          => $this->tenant->id,
            'rfc'                => 'OGA751212G56',
            'titular'            => 'José Rodríguez Solano',
            'tipo_fedatario'     => 'NOTARIO',
            'perfil_apartado'    => 'A',
            'perfil_servicio'    => 'pro',
            'numero_fedatario'   => '10',
            'entidad_federativa' => 'CDMX',
        ]);

        $this->cliente = AtestiaCliente::create([
            'tenant_id'           => $this->tenant->id,
            'notaria_id'          => $this->notaria->id,
            'tipo'                => 'PF',
            'nombre_razon_social' => 'JOSE RODRIGUEZ SOLANO',
        ]);

        $this->notario = User::factory()->create([
            'tenant_id'            => $this->tenant->id,
            'avatar'               => 'avatar-1.jpg',
            'must_change_password' => false,
            'mfa_enabled'          => false,
        ]);
        $this->notario->assignRole('notario');
    }

    public static function formatosProvider(): array
    {
        return [
            '1_poder' => ['A', 'b', 'otorgamiento_poder', 'otorgamiento_poder', [
                'poderdante' => ['tipo_persona' => 'PM', 'denominacion_razon' => 'AZTECA', 'fecha_constitucion' => '1980-02-02', 'pais_nacionalidad' => 'MX', 'giro_mercantil' => '5313110'],
                'apoderados' => [['tipo_poder' => '2', 'tipo_persona' => 'PF', 'nombre' => 'ANDREA', 'apellido_paterno' => 'ROBLES', 'apellido_materno' => 'GONZALES', 'fecha_nacimiento' => '1992-11-20', 'pais_nacionalidad' => 'MX']],
            ]],
            '2_constitucion_pm' => ['A', 'c', 'constitucion_personas_morales', 'constitucion_personas_morales', [
                'tipo_persona_moral' => '2', 'denominacion_razon' => 'LAAZTECA', 'giro_mercantil' => '4640000', 'folio_mercantil' => '231GH',
                'numero_total_acciones' => 12334, 'entidad_federativa' => '07', 'consejo_vigilancia' => 'NO', 'motivo_constitucion' => '3',
                'capital_fijo' => 12810, 'capital_variable' => 1541800.44,
                'accionistas' => [['cargo_accionista' => '1', 'tipo_persona' => 'PF', 'nombre' => 'MARIBEL', 'apellido_paterno' => 'FLORES', 'apellido_materno' => 'RIO', 'numero_acciones' => 30]],
            ]],
            '3_modificacion_patrimonial' => ['A', 'c', 'modificacion_patrimonial', 'modificacion_patrimonial', [
                'denominacion_razon' => 'CHOCOLATEAZTECA', 'fecha_constitucion' => '2000-08-11', 'rfc' => 'CHO000811KJL', 'pais_nacionalidad' => 'MX',
                'giro_mercantil' => '5231100', 'numero_total_acciones' => 12334.55, 'motivo_modificacion' => '3',
                'tipo_modificacion_capital_fijo' => '2', 'inicial_capital_fijo' => 12300.55, 'final_capital_fijo' => 11560.25,
                'tipo_modificacion_capital_variable' => '2', 'inicial_capital_variable' => 10056, 'final_capital_variable' => 100567.34,
                'accionistas' => [['tipo_persona' => 'PF', 'nombre' => 'ALMA', 'apellido_paterno' => 'SALAS', 'apellido_materno' => 'VILLA', 'numero_acciones' => 50]],
            ]],
            '4_fusion' => ['A', 'c', 'fusion', 'fusion', [
                'tipo_fusion' => '1', 'fusionante_determinadas' => 'SI',
                'fusionadas' => [['denominacion_razon' => 'SAISOLUCIONES', 'rfc' => 'SAI001102HJK', 'capital_social_fijo' => 2200, 'capital_social_variable' => 1250033]],
                'fusionante' => ['denominacion_razon' => 'AVANTE', 'rfc' => 'AVA780713IIO', 'capital_social_fijo' => 12000036, 'capital_social_variable' => 566000333, 'numero_total_acciones' => 1236685],
            ]],
            '5_escision' => ['A', 'c', 'escision', 'escision', [
                'escindente' => ['denominacion_razon' => 'AVANTE', 'rfc' => 'AVA780713IIO', 'escindente_subsiste' => 'SI', 'capital_social_fijo' => 12000036, 'capital_social_variable' => 566000333],
                'escindidas_determinadas' => 'SI',
                'escindidas' => [['denominacion_razon' => 'UFIO', 'rfc' => 'UFI900201KKK', 'capital_social_fijo' => 1200365, 'capital_social_variable' => 23555066, 'numero_total_acciones' => 21]],
            ]],
            '6_compra_venta_acciones' => ['A', 'c', 'compra_venta_acciones', 'compra_venta_acciones', [
                'tipo_operacion' => '1', 'denominacion_razon' => 'PEDRO SA', 'valor_nominal' => 1000, 'numero_acciones' => 45,
                'vendedores' => [['tipo_persona' => 'PM', 'denominacion_razon' => 'AZTECA', 'numero_acciones' => 45]],
                'compradores' => [['tipo_persona' => 'PF', 'nombre' => 'ANDREA', 'apellido_paterno' => 'ROBLES', 'apellido_materno' => 'GONZALES', 'numero_acciones' => 40]],
                'liquidaciones' => [['fecha_pago' => '2026-11-25', 'instrumento_monetario' => '1', 'moneda' => '1', 'monto_operacion' => 1800000.12]],
            ]],
            '7_constitucion_fideicomiso' => ['A', 'd', 'constitucion_modificacion_fideicomiso', 'constitucion_modificacion_fideicomiso', [
                'tipo_movimiento' => '4', 'tipo_fideicomiso' => '1', 'descripcion' => 'FID INMUEBLE', 'identificador_fideicomiso' => '1A',
                'denominacion_razon' => 'FID', 'monto_patrimonio' => 5900000.40, 'fideicomisarios_determinados' => 'NO',
                'fideicomitentes' => [['tipo_movimiento' => '1', 'tipo_persona' => 'PF', 'nombre' => 'CARLOS', 'apellido_paterno' => 'PEREZ', 'apellido_materno' => 'LOPEZ', 'patrimonios' => [['clase' => 'monetario', 'moneda' => '1', 'monto' => 5900000.40]]]],
                'comite_tecnico' => 'SI', 'modificacion_comite_tecnico' => 'NO',
            ]],
            '8_cesion_derechos' => ['A', 'd', 'cesion_derechos_fideicomitente_fideicomisario', 'cesion_derechos_fideicomitente_fideicomisario', [
                'identificador_fideicomiso' => '44564', 'rfc' => 'ROS7805225M4', 'denominacion_razon' => 'FID CESION', 'tipo_cesion' => '1',
                'cedente' => ['tipo_persona' => 'PF', 'nombre' => 'JUAN', 'apellido_paterno' => 'LOPEZ', 'apellido_materno' => 'RUIZ'],
                'cesionario' => ['tipo_persona' => 'PF', 'nombre' => 'ANA', 'apellido_paterno' => 'GOMEZ', 'apellido_materno' => 'DIAZ'],
                'monto_cesion' => 115621261.00,
            ]],
            '9_mutuo' => ['A', 'e', 'contrato_mutuo_credito', 'contrato_mutuo_credito', [
                'tipo_otorgamiento' => '2', 'moneda' => '1', 'monto_operacion' => 10000000.00,
                'acreedores' => [['tipo_persona' => 'PF', 'nombre' => 'LUIS', 'apellido_paterno' => 'DIAZ', 'apellido_materno' => 'SOLIS']],
                'deudores' => [['tipo_persona' => 'PF', 'nombre' => 'MARIO', 'apellido_paterno' => 'CRUZ', 'apellido_materno' => 'VERA']],
                'garantias' => [['tipo_garantia' => '2', 'tipo_inmueble' => '1', 'valor_referencia' => 1000000, 'codigo_postal' => '06000', 'folio_real' => '1111111']],
            ]],
            '10_avaluo' => ['B', 'a', 'avaluo', 'avaluo', [
                'tipo_bien' => '1', 'valor_avaluo' => 580000.98, 'propietario_solicita' => 'NO',
                'propietario' => ['tipo_persona' => 'PF', 'nombre' => 'MAR', 'apellido_paterno' => 'CAS', 'apellido_materno' => 'OLI'],
            ]],
        ];
    }

    /**
     * @dataProvider formatosProvider
     */
    public function test_stores_acto_and_generates_valid_fep_xml_for_all_10_formats(
        string $apartado,
        string $inciso,
        string $subtipo,
        string $expectedXmlNode,
        array $datosFormato
    ): void {
        $this->actingAs($this->notario)
            ->post('/app/actos', [
                'apartado'           => $apartado,
                'tipo_inciso'        => $inciso,
                'subtipo'            => $subtipo,
                'instrumento_no'     => 'INST-100',
                'fecha_otorgamiento' => '2026-11-30',
                'cliente_id'         => $this->cliente->id,
                'rol_parte'          => 'otorgante',
                'prioridad'          => '1',
                'tipo_alerta'        => '100',
                'referencia_aviso'   => 'REF-100',
                'persona_aviso'      => [
                    'nombre'           => 'JOSE',
                    'apellido_paterno' => 'RODRIGUEZ',
                    'apellido_materno' => 'SOLANO',
                    'fecha_nacimiento' => '1978-05-22',
                ],
                'datos_formato'      => $datosFormato,
            ])
            ->assertRedirect('/app/actos');

        $acto = AtestiaActo::where('subtipo', $subtipo)->firstOrFail();
        $this->assertNotEmpty($acto->xml_generado);

        $response = $this->actingAs($this->notario)
            ->get("/app/actos/{$acto->id}/xml")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xmlContent = $response->getContent();
        $dom = new DOMDocument();
        $this->assertTrue($dom->loadXML($xmlContent), "XML inválido para {$subtipo}");
        $this->assertEquals(FepXmlGeneratorService::NS_FEP, $dom->documentElement->namespaceURI);
        $this->assertGreaterThan(0, $dom->getElementsByTagNameNS(FepXmlGeneratorService::NS_FEP, $expectedXmlNode)->length);
        $this->assertEquals('OGA751212G56', $dom->getElementsByTagName('clave_sujeto_obligado')->item(0)->textContent);
        $this->assertEquals('FEP', $dom->getElementsByTagName('clave_actividad')->item(0)->textContent);
    }
}
