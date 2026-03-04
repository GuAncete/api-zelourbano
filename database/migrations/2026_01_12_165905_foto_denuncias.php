<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('foto_denuncias', function (Blueprint $table) {
            $table->id('id_foto');
            $table->string('caminho_foto');

            $table->unsignedBigInteger('id_denuncia');
            $table->foreign('id_denuncia')
                  ->references('id_denuncia')
                  ->on('denuncias')
                  ->onDelete('cascade');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_denuncias');
    }
};
