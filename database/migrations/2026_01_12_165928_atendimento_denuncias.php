<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('atendimento_denuncias', function (Blueprint $table) {
            $table->id('id_atendimento');

            // FK para denuncias
            $table->foreignId('id_denuncia')
                  ->constrained('denuncias', 'id_denuncia')
                  ->onDelete('cascade');

            // FK para users (funcionário)
            $table->foreignId('id_user')
                  ->constrained('users', 'id')
                  ->onDelete('cascade');

            $table->text('descricao_atendimento');
            $table->date('data_atendimento');
            $table->integer('status_atendimento');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atendimento_denuncias');
    }
};
