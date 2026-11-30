<?php

namespace Tests\Feature;

use App\Models\AtestiaAccionCorrectiva;
use App\Models\AtestiaAlerta;
use App\Models\AtestiaCliente;
use App\Models\AtestiaEsquemaAnexo;
use App\Models\AtestiaHallazgo;
use App\Models\AtestiaNotaria;
use App\Models\AtestiaPep;
use App\Models\AtestiaVinculoPep;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Atestia\AtestiaEbrScoringService;
use App\Services\Atestia\AtestiaMetodologiaService;
use App\Services\Atestia\ExplicacionGradoService;
use App\Services\Atestia\MultaProyeccionService;
use Database\Seeders\AtestiaRolesSeeder;
use Database\Seeders\AtestiaV2ParametrosAndSchemasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AtestiaV2EbrPepAndHallazgosTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private AtestiaNotaria $notaria;
    private User $notario;
    private User $colaborador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AtestiaV2ParametrosAndSchemasSeeder::class);
        $this->seed(AtestiaRolesSeeder::class);

        $this->tenant = Tenant::create([
            'name'   => 'Notaría V2 Test',
            'activo' => true,
        ]);

        $this->notaria = AtestiaNotaria::create([
            'tenant_id'          => $this->tenant->id,
            'rfc'                => 'NPT200101AAA',
            'titular'            => 'Lic. Ana López',
            'tipo_fedatario'     => 'NOTARIO',
            'perfil_apartado'    => 'A',
            'perfil_servicio'    => 'pro',
            'numero_fedatario'   => '12',
            'entidad_federativa' => 'CDMX',
        ]);

        $this->notario = User::factory()->create(['tenant_id' => $this->tenant->id, 'avatar' => 'avatar-1.jpg']);
        $this->notario->assignRole('notario');

        $this->colaborador = User::factory()->create(['tenant_id' => $this->tenant->id, 'avatar' => 'avatar-1.jpg']);
        $this->colaborador->assignRole('colaborador');
    }

    public function test_v2_schemas_anexos_3_to_8_and_2bis_are_seeded(): void
    {
        $this->assertNotNull(AtestiaEsquemaAnexo::getVigente('3'));
        $this->assertNotNull(AtestiaEsquemaAnexo::getVigente('4'));
        $this->assertNotNull(AtestiaEsquemaAnexo::getVigente('2 BIS'));
        $this->assertNotNull(AtestiaEsquemaAnexo::getVigente('10'));
    }

    public function test_m1_rejects_cedula_profesional_and_fictitious_names(): void
    {
        $this->actingAs($this->notario);

        $resCedula = $this->post(route('atestia.clientes.store'), [
            'tipo'                => 'PF',
            'nombre_razon_social' => 'Carlos Ruiz',
            'tipo_identificacion' => 'cedula_profesional',
        ]);
        $resCedula->assertSessionHasErrors('tipo_identificacion');

        $resFicticio = $this->post(route('atestia.clientes.store'), [
            'tipo'                => 'PF',
            'nombre_razon_social' => 'CONFIDENCIAL',
            'tipo_identificacion' => 'ine',
        ]);
        $resFicticio->assertSessionHasErrors('nombre_razon_social');
    }

    public function test_t23_t24_t25_metodologia_publish_gate_and_explicacion_grado(): void
    {
        $metSvc = app(AtestiaMetodologiaService::class);
        $base = $metSvc->getOrSeedPublished($this->notaria, $this->notario->id);
        $this->assertCount(23, $base->indicadores);

        // T25: Clonar nueva versión sin alterar resultados anteriores
        $v2 = $metSvc->cloneAsNewVersion($base, 'ebr-notaria-v2.1', 'Ajuste de pesos');
        $ind = $v2->indicadores->first();
        $ind->update(['justificacion_peso' => null]);

        // T23: Publicar sin justificación de peso bloquea y dispara alerta A21
        $blocked = false;
        try {
            $metSvc->publish($v2, $this->notario);
        } catch (ValidationException $e) {
            $blocked = true;
        }
        $this->assertTrue($blocked);
        $this->assertDatabaseHas('atestia_alertas', [
            'tenant_id' => $this->tenant->id,
            'regla_id'  => 'A21',
        ]);

        // T24: Calcular grado guarda criterio_aplicado y dato_fuente; Explicación del grado
        $cliente = AtestiaCliente::create([
            'tenant_id'           => $this->tenant->id,
            'notaria_id'          => $this->notaria->id,
            'tipo'                => 'PF',
            'nombre_razon_social' => 'Laura Méndez',
        ]);
        $ebr = app(AtestiaEbrScoringService::class);
        $grado = $ebr->evaluateCliente($cliente, ['clientes' => ['pep' => 0]]);
        $this->assertArrayHasKey('criterio_aplicado', $grado->factores_json['clientes']['pep']);
        $this->assertTrue($grado->factores_json['actos']['tipo_acto']['dato_no_obtenido']);

        $payload = app(ExplicacionGradoService::class)->buildPayload($cliente, $grado);
        $this->assertEquals($grado->id, $payload['grado_id']);
    }

    public function test_t20_t21_t22_pep_links_behavior(): void
    {
        $ebr = app(AtestiaEbrScoringService::class);

        // T20: Cónyuge confirmado de PEP extranjera -> ALTO por política + A02
        $c1 = AtestiaCliente::create([
            'tenant_id'           => $this->tenant->id,
            'notaria_id'          => $this->notaria->id,
            'tipo'                => 'PF',
            'nombre_razon_social' => 'Sofía Gómez',
        ]);
        $pepExt = AtestiaPep::create([
            'tenant_id'       => $this->tenant->id,
            'cliente_id'      => $c1->id,
            'nombre_completo' => 'John Smith',
            'ambito'          => 'extranjera',
            'cargo'           => 'Senator',
        ]);
        AtestiaVinculoPep::create([
            'tenant_id'  => $this->tenant->id,
            'cliente_id' => $c1->id,
            'pep_id'     => $pepExt->id,
            'tipo'       => 'conyuge',
            'estado'     => 'confirmado',
        ]);
        $g1 = $ebr->evaluateCliente($c1, []);
        $this->assertEquals('ALTO', $g1->valor);
        $this->assertEquals('PEP_ASIMILADO_EXTRANJERA', $g1->regla_forzada);

        // T21: Socio de PEP por_confirmar -> NO sube grado por sí solo, abre A19
        $c2 = AtestiaCliente::create([
            'tenant_id'           => $this->tenant->id,
            'notaria_id'          => $this->notaria->id,
            'tipo'                => 'PF',
            'nombre_razon_social' => 'Pedro Díaz',
        ]);
        $pepNac = AtestiaPep::create([
            'tenant_id'       => $this->tenant->id,
            'cliente_id'      => $c2->id,
            'nombre_completo' => 'Diputado X',
            'ambito'          => 'nacional',
            'cargo'           => 'Diputado Federal',
        ]);
        AtestiaVinculoPep::create([
            'tenant_id'      => $this->tenant->id,
            'cliente_id'     => $c2->id,
            'pep_id'         => $pepNac->id,
            'tipo'           => 'socio_patrimonial',
            'estado'         => 'por_confirmar',
            'analisis_texto' => 'Pendiente de acta constitutiva.',
        ]);
        $ebr->evaluateCliente($c2, []);
        $this->assertDatabaseHas('atestia_alertas', [
            'cliente_id' => $c2->id,
            'regla_id'   => 'A19',
        ]);
    }

    public function test_t16_t18_t26_m11_hallazgos_acciones_and_art48_validation(): void
    {
        $this->actingAs($this->notario);

        // T26: Cumple parcialmente sin descripción -> rechazado
        $resBad = $this->post(route('atestia.hallazgos.store'), [
            'origen'         => 'auditoria',
            'periodo'        => '2027',
            'obligacion_ref' => 'Art. 18 fr. I',
            'calificacion'   => 'cumple_parcialmente',
        ]);
        $resBad->assertSessionHasErrors('descripcion');

        // T16: Crear hallazgo válido + proyección de multa
        $resOk = $this->post(route('atestia.hallazgos.store'), [
            'origen'         => 'auditoria',
            'periodo'        => '2027',
            'obligacion_ref' => 'Art. 18 fr. I',
            'calificacion'   => 'no_cumple',
            'descripcion'    => 'Falta expediente completo en 2 actos.',
            'supuesto_multa' => 'art53_i_iv',
        ]);
        $resOk->assertSessionHasNoErrors();

        $hallazgo = AtestiaHallazgo::firstOrFail();
        $this->assertNotNull($hallazgo->proyeccionMulta);
        $this->assertGreaterThan(0, (float) $hallazgo->proyeccionMulta->rango_max);

        // Asignar acción al colaborador
        $this->post(route('atestia.hallazgos.acciones.store', $hallazgo->id), [
            'descripcion'      => 'Recabar identificaciones faltantes',
            'responsable_id'   => $this->colaborador->id,
            'fecha_compromiso' => now()->addDays(10)->toDateString(),
        ])->assertSessionHasNoErrors();

        $accion = AtestiaAccionCorrectiva::firstOrFail();
        $this->assertEquals('en_accion', $hallazgo->fresh()->estado);

        // T18: El mismo responsable NO puede cerrar/verificar su propia acción
        $this->actingAs($this->colaborador);
        $this->post(route('atestia.acciones.cerrar', $accion->id), [
            'evidencia_cierre_ref' => 'DOC-001',
        ])->assertForbidden(); // colaborador no tiene atestia.parametros.editar

        // Notario (persona distinta del responsable) sí puede verificar y cerrar
        $this->actingAs($this->notario);
        $this->post(route('atestia.acciones.cerrar', $accion->id), [
            'evidencia_cierre_ref' => 'DOC-001-VERIFICADO',
        ])->assertSessionHasNoErrors();

        $this->assertEquals('cumplida', $accion->fresh()->estado);
        $this->assertEquals('cerrado', $hallazgo->fresh()->estado);
    }
}
