<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atestia_sat_formato_campos', function (Blueprint $table) {
            $table->id();
            $table->string('actividad_clave', 24)->index(); // ej. 17-V
            $table->string('sat_clave', 24)->index();       // ej. V_des, V_inm
            $table->string('formato_nombre');
            $table->string('archivo_origen');
            $table->string('hoja', 64)->index();
            $table->unsignedInteger('orden')->default(0);
            $table->string('campo_key', 128);
            $table->text('etiqueta');
            $table->string('tipo', 64); // Obligatorio | Opcional / seccion | Opcion de catalogo
            $table->text('tooltip')->nullable();
            $table->timestamps();

            $table->index(['actividad_clave', 'sat_clave', 'hoja', 'orden'], 'idx_sat_campos_lookup');
        });

        Schema::table('atestia_actividades_vulnerables', function (Blueprint $table) {
            $table->json('tooltips_json')->nullable()->after('subactos_json');
        });

        Schema::table('atestia_actos', function (Blueprint $table) {
            $table->boolean('es_primera_venta')->default(false)->after('excepcion_financiera');
            $table->boolean('excepcion_art27_bis')->default(false)->after('es_primera_venta');
        });
    }

    public function down(): void
    {
        Schema::table('atestia_actos', function (Blueprint $table) {
            $table->dropColumn(['es_primera_venta', 'excepcion_art27_bis']);
        });

        Schema::table('atestia_actividades_vulnerables', function (Blueprint $table) {
            $table->dropColumn('tooltips_json');
        });

        Schema::dropIfExists('atestia_sat_formato_campos');
    }
};
