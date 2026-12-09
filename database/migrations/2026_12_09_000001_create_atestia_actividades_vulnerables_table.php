<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atestia_actividades_vulnerables', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 24)->unique(); // 17-I, 17-II-a, ..., 17-XVI
            $table->string('fraccion_ley', 64);     // Art. 17-I LFPIORPI
            $table->string('nombre');
            $table->string('umbral_identificacion_tipo', 24)->default('uma'); // uma | siempre | por_verificar
            $table->decimal('umbral_identificacion_umas', 12, 2)->nullable();
            $table->string('umbral_aviso_tipo', 24)->default('uma'); // uma | siempre | subactos | comision_o_operacion
            $table->decimal('umbral_aviso_umas', 12, 2)->nullable();
            $table->decimal('umbral_comision_umas', 12, 2)->nullable();
            $table->boolean('permite_acumulacion')->default(true);
            $table->string('canal_aviso', 24)->default('portal'); // portal | fiscal
            $table->boolean('aplica_art32_efectivo')->default(false);
            $table->decimal('art32_umbral_umas', 12, 2)->nullable();
            $table->json('subactos_json')->nullable();
            $table->text('notas_normativas')->nullable();
            $table->string('estatus_fuente', 64)->default('Verificado');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atestia_actividades_vulnerables');
    }
};
