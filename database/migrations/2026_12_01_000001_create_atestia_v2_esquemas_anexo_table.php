<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atestia_esquemas_anexo', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 16)->index(); // 3, 4, 4 BIS, 5, 6, 6 BIS, 7, 7 BIS, 8, 2 BIS, 2 TER, 10
            $table->string('nombre');
            $table->string('version', 32)->default('2026-11-30');
            $table->date('vigente_desde');
            $table->date('vigente_hasta')->nullable();
            $table->json('esquema_json');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['codigo', 'version'], 'atestia_esquema_anexo_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atestia_esquemas_anexo');
    }
};
