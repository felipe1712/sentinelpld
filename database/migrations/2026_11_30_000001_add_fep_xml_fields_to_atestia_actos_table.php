<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atestia_actos', function (Blueprint $table) {
            $table->unsignedTinyInteger('prioridad')->default(1)->after('subtipo');
            $table->string('tipo_alerta', 8)->default('100')->after('prioridad');
            $table->text('descripcion_alerta')->nullable()->after('tipo_alerta');
            $table->string('referencia_aviso', 64)->nullable()->after('descripcion_alerta');
            $table->json('persona_aviso_json')->nullable()->after('referencia_aviso');
            $table->json('datos_formato_json')->nullable()->after('persona_aviso_json');
            $table->longText('xml_generado')->nullable()->after('datos_formato_json');
            $table->timestamp('xml_generado_en')->nullable()->after('xml_generado');
        });
    }

    public function down(): void
    {
        Schema::table('atestia_actos', function (Blueprint $table) {
            $table->dropColumn([
                'prioridad',
                'tipo_alerta',
                'descripcion_alerta',
                'referencia_aviso',
                'persona_aviso_json',
                'datos_formato_json',
                'xml_generado',
                'xml_generado_en',
            ]);
        });
    }
};
