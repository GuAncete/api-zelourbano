<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atendimento_denuncias', function (Blueprint $table) {
            $table->timestamp('data_inicio_atendimento')->nullable()->after('status_atendimento');
            $table->timestamp('data_fim_atendimento')->nullable()->after('data_inicio_atendimento');
        });
    }

    public function down(): void
    {
        Schema::table('atendimento_denuncias', function (Blueprint $table) {
            $table->dropColumn(['data_inicio_atendimento', 'data_fim_atendimento']);
        });
    }
};
