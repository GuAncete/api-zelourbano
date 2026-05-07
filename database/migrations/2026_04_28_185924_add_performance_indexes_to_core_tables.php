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
        Schema::table('denuncias', function (Blueprint $table) {
            $table->index('status_denuncia');
            $table->index('prioridade_id');
            $table->index('tipo_denuncia');
            $table->index('id_user');
        });

        Schema::table('atendimento_denuncias', function (Blueprint $table) {
            $table->index('id_denuncia');
            $table->index('id_user');
            $table->index('status_atendimento');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('departamento_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('denuncias', function (Blueprint $table) {
            $table->dropIndex(['status_denuncia']);
            $table->dropIndex(['prioridade_id']);
            $table->dropIndex(['tipo_denuncia']);
            $table->dropIndex(['id_user']);
        });

        Schema::table('atendimento_denuncias', function (Blueprint $table) {
            $table->dropIndex(['id_denuncia']);
            $table->dropIndex(['id_user']);
            $table->dropIndex(['status_atendimento']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['departamento_id']);
        });
    }
};
