<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLAS = [
        'pacientes', 'citas', 'historias', 'articulos', 'categorias_blog',
        'faqs', 'servicios', 'terapias', 'planes_precios', 'gastos',
        'ingresos_manuales', 'eventos', 'periodos_vacaciones',
    ];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->boolean('es_demo')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropColumn('es_demo');
            });
        }
    }
};
