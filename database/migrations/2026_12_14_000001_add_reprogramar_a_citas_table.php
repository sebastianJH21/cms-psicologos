<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE citas MODIFY estado ENUM('pendiente', 'confirmada', 'cancelada', 'realizada', 'no_asistio', 'por_reprogramar') NOT NULL DEFAULT 'pendiente'");
        }

        Schema::table('citas', function (Blueprint $table) {
            $table->string('bloqueo_tipo', 20)->nullable()->after('estado');
            $table->unsignedBigInteger('bloqueo_id')->nullable()->after('bloqueo_tipo');
        });
    }

    public function down(): void
    {
        Schema::table('citas', function (Blueprint $table) {
            $table->dropColumn(['bloqueo_tipo', 'bloqueo_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE citas MODIFY estado ENUM('pendiente', 'confirmada', 'cancelada', 'realizada', 'no_asistio') NOT NULL DEFAULT 'pendiente'");
        }
    }
};
