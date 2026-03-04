<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('denuncias', function (Blueprint $table) {
            $table->id('id_denuncia');

            $table->date('data_denuncia');
            $table->string('titulo_denuncia');
            $table->integer('tipo_denuncia');
            $table->text('descricao_denuncia');
            $table->integer('status_denuncia');
            $table->decimal('latitude_denuncia', 9, 6);
            $table->decimal('longitude_denuncia', 9, 6);

            // FK para users
            $table->foreignId('id_user')
                  ->constrained('users', 'id')
                  ->onDelete('cascade');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denuncias');
    }
};
