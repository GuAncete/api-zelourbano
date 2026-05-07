<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Refatoração: Remove sistema dinâmico de fases.
     * Adiciona campos de justificativa/mensagem nas denúncias,
     * relatório do colaborador nos atendimentos e tabela de notificações.
     */
    public function up(): void
    {
        // 1. Adicionar colunas na tabela denuncias
        Schema::table('denuncias', function (Blueprint $table) {
            $table->text('justificativa_cancelamento')->nullable()->after('status_denuncia');
            $table->text('mensagem_cidadao')->nullable()->after('justificativa_cancelamento');
        });

        // 2. Adicionar coluna relatório do colaborador em atendimento_denuncias
        Schema::table('atendimento_denuncias', function (Blueprint $table) {
            $table->text('relatorio_colaborador')->nullable()->after('observacao_colaborador');
        });

        // 3. Criar tabela de notificações para o cidadão
        Schema::create('notificacoes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_user')
                  ->constrained('users', 'id')
                  ->onDelete('cascade');

            $table->foreignId('id_denuncia')
                  ->constrained('denuncias', 'id_denuncia')
                  ->onDelete('cascade');

            $table->string('titulo');
            $table->text('mensagem');
            $table->boolean('lida')->default(false);
            $table->string('tipo'); // 'cancelamento', 'finalizado', 'atualizacao'

            $table->timestamps();

            // Índices para consultas rápidas
            $table->index(['id_user', 'lida']);
        });

        // 4. Migrar dados: status antigos (baseados em IDs da fase_denuncias) para novos códigos fixos
        //    Mapeamento: 1 (Em análise) → 1 (Em Análise), 2 (Em andamento) → 2, 3 (Sucesso) → 4 (Finalizado)
        DB::table('denuncias')->where('status_denuncia', 3)->update(['status_denuncia' => 4]);

        // 5. Dropar tabela fase_denuncias (não é mais utilizada)
        Schema::dropIfExists('fase_denuncias');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recriar fase_denuncias
        Schema::create('fase_denuncias', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('cor');
            $table->integer('ordem');
            $table->timestamps();
        });

        DB::table('fase_denuncias')->insert([
            ['id' => 1, 'nome' => 'Em análise', 'cor' => '#f44336', 'ordem' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nome' => 'Em andamento', 'cor' => '#ff9800', 'ordem' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nome' => 'Sucesso', 'cor' => '#4caf50', 'ordem' => 3, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Reverter dados: 4 (Finalizado) → 3 (Sucesso)
        DB::table('denuncias')->where('status_denuncia', 4)->update(['status_denuncia' => 3]);

        Schema::dropIfExists('notificacoes');

        Schema::table('atendimento_denuncias', function (Blueprint $table) {
            $table->dropColumn('relatorio_colaborador');
        });

        Schema::table('denuncias', function (Blueprint $table) {
            $table->dropColumn(['justificativa_cancelamento', 'mensagem_cidadao']);
        });
    }
};
