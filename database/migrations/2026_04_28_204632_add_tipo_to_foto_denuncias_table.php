<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('foto_denuncias', function (Blueprint $table) {
            // 1 = Foto Inicial (Cidadão), 2 = Foto de Execução (Colaborador)
            $table->integer('tipo')->default(1)->after('id_denuncia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('foto_denuncias', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }
};
