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
        Schema::create('users', function (Blueprint $table) {
            $table->id(); // id (PK)

            // Dados do usuário
            $table->string('nome_usuario');
            $table->string('email_usuario')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password_usuario');

            // Campos adicionados do DER
            $table->string('documento_usuario')->nullable();
            $table->string('telefone_usuario')->nullable();
            $table->integer('tipo_usuario'); // 1 = cidadão | 2 = funcionário
            $table->boolean('status_usuario')->default(true);
            $table->date('data_cadastro_usuario')->default(now());

            // Laravel padrão
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email_usuario')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
