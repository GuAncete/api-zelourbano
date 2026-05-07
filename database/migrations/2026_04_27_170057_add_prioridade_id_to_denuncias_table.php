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
            $table->unsignedBigInteger('prioridade_id')->nullable()->after('status_denuncia');
            $table->foreign('prioridade_id')->references('id')->on('prioridades')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('denuncias', function (Blueprint $table) {
            $table->dropForeign(['prioridade_id']);
            $table->dropColumn('prioridade_id');
        });
    }
};
