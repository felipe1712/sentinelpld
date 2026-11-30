<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atestia_metodologias', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('notaria_id')->constrained('atestia_notarias')->cascadeOnDelete();
            $table->string('version', 32);
            $table->string('estado', 24)->default('borrador'); // borrador | publicada | archivada
            $table->json('element_weights_json');
            $table->foreignId('aprobado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('aprobado_en')->nullable();
            $table->text('notas_cambio')->nullable();
            $table->timestamps();

            $table->unique(['notaria_id', 'version'], 'atestia_metodologia_notaria_ver_unique');
        });

        Schema::create('atestia_indicadores_def', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('metodologia_id');
            $table->string('elemento', 24); // actos | clientes | geografia | transacciones | canales
            $table->string('clave', 64);
            $table->string('nombre');
            $table->string('etiqueta', 16)->default('ORPI'); // ORPI | FT | ambas
            $table->json('escala_0_3_json')->nullable();
            $table->text('criterio_valoracion')->nullable();
            $table->decimal('peso', 6, 2)->default(0);
            $table->text('justificacion_peso')->nullable();
            $table->string('fuente_dato')->nullable();
            $table->foreignId('aprobado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('aprobado_en')->nullable();
            $table->date('vigente_desde')->nullable();
            $table->timestamps();

            $table->foreign('metodologia_id')->references('id')->on('atestia_metodologias')->cascadeOnDelete();
            $table->index(['metodologia_id', 'elemento']);
        });

        Schema::create('atestia_mitigantes_def', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('metodologia_id');
            $table->string('elemento', 24);
            $table->string('nombre');
            $table->decimal('efecto_max', 4, 2)->default(0.30);
            $table->text('criterio_eficacia')->nullable();
            $table->string('evidencia_requerida')->nullable();
            $table->text('justificacion')->nullable();
            $table->foreignId('aprobado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('aprobado_en')->nullable();
            $table->timestamps();

            $table->foreign('metodologia_id')->references('id')->on('atestia_metodologias')->cascadeOnDelete();
        });

        Schema::create('atestia_peps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('cliente_id')->nullable();
            $table->foreignId('persona_relacionada_id')->nullable()->constrained('atestia_personas_relacionadas')->nullOnDelete();
            $table->string('nombre_completo');
            $table->string('ambito', 16); // nacional | extranjera
            $table->string('cargo');
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->string('fuente')->default('declaracion');
            $table->date('fecha_consulta')->nullable();
            $table->timestamps();

            $table->foreign('cliente_id')->references('id')->on('atestia_clientes')->nullOnDelete();
        });

        Schema::create('atestia_vinculos_pep', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('cliente_id');
            $table->uuid('pep_id');
            $table->string('tipo', 32); // conyuge | concubino | pariente_consanguineo | pariente_afinidad | socio_patrimonial
            $table->unsignedTinyInteger('grado_parentesco')->nullable(); // 0..2
            $table->string('base_patrimonial')->nullable();
            $table->string('evidencia_ref')->nullable();
            $table->string('declarado_por', 24)->default('cliente'); // cliente | verificacion | notario
            $table->text('analisis_texto')->nullable();
            $table->string('estado', 24)->default('por_confirmar'); // confirmado | por_confirmar | descartado
            $table->date('vigente_desde')->nullable();
            $table->timestamp('revisado_en')->nullable();
            $table->timestamps();

            $table->foreign('cliente_id')->references('id')->on('atestia_clientes')->cascadeOnDelete();
            $table->foreign('pep_id')->references('id')->on('atestia_peps')->cascadeOnDelete();
            $table->index(['tenant_id', 'cliente_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atestia_vinculos_pep');
        Schema::dropIfExists('atestia_peps');
        Schema::dropIfExists('atestia_mitigantes_def');
        Schema::dropIfExists('atestia_indicadores_def');
        Schema::dropIfExists('atestia_metodologias');
    }
};
