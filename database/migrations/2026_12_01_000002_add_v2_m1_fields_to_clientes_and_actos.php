<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atestia_clientes', function (Blueprint $table) {
            $table->string('esquema_anexo_codigo', 16)->default('3')->after('esquema_anexo_ver');
            $table->string('tipo_identificacion', 64)->nullable()->after('curp_cifrado');
            $table->string('identificacion_numero', 64)->nullable()->after('tipo_identificacion');
            $table->string('bc_firma_metodo', 24)->nullable()->after('expediente_completo'); // autografa | efirma
            $table->date('bc_firma_fecha')->nullable()->after('bc_firma_metodo');
            $table->boolean('relacion_negocios')->default(false)->after('bc_firma_fecha');
            $table->date('revision_anual_vence_en')->nullable()->after('relacion_negocios');
        });

        Schema::table('atestia_actos', function (Blueprint $table) {
            $table->json('solicitante_material_json')->nullable()->after('persona_aviso_json');
            $table->timestamp('fecha_cierre')->nullable()->after('excepcion_motivo');
        });
    }

    public function down(): void
    {
        Schema::table('atestia_clientes', function (Blueprint $table) {
            $table->dropColumn([
                'esquema_anexo_codigo',
                'tipo_identificacion',
                'identificacion_numero',
                'bc_firma_metodo',
                'bc_firma_fecha',
                'relacion_negocios',
                'revision_anual_vence_en',
            ]);
        });

        Schema::table('atestia_actos', function (Blueprint $table) {
            $table->dropColumn(['solicitante_material_json', 'fecha_cierre']);
        });
    }
};
