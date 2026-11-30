<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atestia_avisos', function (Blueprint $table) {
            $table->boolean('es_modificatorio')->default(false)->after('estado');
            $table->uuid('aviso_original_id')->nullable()->after('es_modificatorio');
            $table->string('folio_modificacion', 64)->nullable()->after('aviso_original_id');
            $table->text('descripcion_modificacion')->nullable()->after('folio_modificacion');
            $table->boolean('modificatorio_emitido')->default(false)->after('descripcion_modificacion');
        });

        Schema::create('atestia_hallazgos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('notaria_id')->constrained('atestia_notarias')->cascadeOnDelete();
            $table->string('origen', 32); // auditoria | control_interno | autocorreccion | autoridad
            $table->string('periodo', 16); // e.g. 2027
            $table->string('obligacion_ref', 128);
            $table->string('calificacion', 32); // cumple | cumple_mayoritariamente | cumple_parcialmente | no_cumple | no_aplica
            $table->text('recomendacion_texto')->nullable();
            $table->text('descripcion')->nullable();
            $table->string('evidencia_ref')->nullable();
            $table->string('estado', 24)->default('abierto'); // abierto | en_accion | cerrado | vencido
            $table->uuid('hallazgo_previo_id')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'notaria_id', 'periodo', 'estado'], 'idx_hallazgos_periodo');
        });

        Schema::create('atestia_acciones_correctivas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('hallazgo_id');
            $table->text('descripcion');
            $table->foreignId('responsable_id')->constrained('users')->cascadeOnDelete();
            $table->date('fecha_compromiso');
            $table->string('estado', 24)->default('pendiente'); // pendiente | en_proceso | cumplida | vencida | reprogramada
            $table->string('evidencia_cierre_ref')->nullable();
            $table->json('reprogramaciones_json')->nullable();
            $table->foreignId('verificada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verificada_en')->nullable();
            $table->timestamps();

            $table->foreign('hallazgo_id')->references('id')->on('atestia_hallazgos')->cascadeOnDelete();
            $table->index(['tenant_id', 'estado', 'fecha_compromiso'], 'idx_acciones_vencimiento');
        });

        Schema::create('atestia_proyecciones_multas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('hallazgo_id');
            $table->string('supuesto_normativo_ref', 64);
            $table->decimal('rango_min', 18, 2);
            $table->decimal('rango_max', 18, 2);
            $table->string('base_calculo');
            $table->string('parametro_ver', 32);
            $table->text('nota');
            $table->timestamps();

            $table->foreign('hallazgo_id')->references('id')->on('atestia_hallazgos')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atestia_proyecciones_multas');
        Schema::dropIfExists('atestia_acciones_correctivas');
        Schema::dropIfExists('atestia_hallazgos');

        Schema::table('atestia_avisos', function (Blueprint $table) {
            $table->dropColumn([
                'es_modificatorio',
                'aviso_original_id',
                'folio_modificacion',
                'descripcion_modificacion',
                'modificatorio_emitido',
            ]);
        });
    }
};
