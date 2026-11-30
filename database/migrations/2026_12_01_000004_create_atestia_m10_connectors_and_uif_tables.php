<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atestia_evidencias_verificacion', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->uuid('cliente_id');
            $table->string('proveedor', 64); // manual | avalid_conector | nufi | otro
            $table->string('reporte_id', 128);
            $table->unsignedInteger('version')->default(1);
            $table->string('hash_prev', 64)->nullable();
            $table->string('hash', 64);
            $table->json('resultado_json')->nullable();
            $table->boolean('inconsistencia_detectada')->default(false);
            $table->timestamp('fecha_consulta')->useCurrent();
            $table->timestamps();

            $table->foreign('cliente_id')->references('id')->on('atestia_clientes')->cascadeOnDelete();
            $table->index(['tenant_id', 'cliente_id', 'version'], 'idx_evidencia_cliente_ver');
        });

        Schema::create('atestia_lista_uif_local', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('nombre_normalizado')->index();
            $table->string('rfc_bindex', 64)->nullable()->index();
            $table->string('curp_bindex', 64)->nullable()->index();
            $table->longText('registro_cifrado');
            $table->string('fuente_oficio', 128)->nullable();
            $table->foreignId('cargado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atestia_lista_uif_local');
        Schema::dropIfExists('atestia_evidencias_verificacion');
    }
};
