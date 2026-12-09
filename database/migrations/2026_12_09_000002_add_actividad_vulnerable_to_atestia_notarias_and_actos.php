<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atestia_notarias', function (Blueprint $table) {
            $table->string('actividad_vulnerable_clave', 24)->default('17-XII-A')->after('tipo_fedatario')->index();
            $table->string('tipo_sujeto_obligado', 32)->default('NOTARIO')->after('actividad_vulnerable_clave');
        });

        Schema::table('atestia_actos', function (Blueprint $table) {
            $table->string('actividad_vulnerable_clave', 24)->nullable()->after('notaria_id')->index();
            $table->decimal('monto_comision', 18, 2)->default(0)->after('contribuciones_accesorios');
            $table->boolean('requiere_identificacion')->default(true)->after('valor_en_umas');
        });
    }

    public function down(): void
    {
        Schema::table('atestia_actos', function (Blueprint $table) {
            $table->dropColumn(['actividad_vulnerable_clave', 'monto_comision', 'requiere_identificacion']);
        });

        Schema::table('atestia_notarias', function (Blueprint $table) {
            $table->dropColumn(['actividad_vulnerable_clave', 'tipo_sujeto_obligado']);
        });
    }
};
