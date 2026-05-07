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
        Schema::create('fase_denuncias', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('cor');
            $table->integer('ordem');
            $table->timestamps();
        });

        // Valores Iniciais (mantém a compatibilidade com o legado de 1,2,3)
        \Illuminate\Support\Facades\DB::table('fase_denuncias')->insert([
            ['id' => 1, 'nome' => 'Em análise', 'cor' => '#f44336', 'ordem' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nome' => 'Em andamento', 'cor' => '#ff9800', 'ordem' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nome' => 'Sucesso', 'cor' => '#4caf50', 'ordem' => 3, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fase_denuncias');
    }
};
