<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PrioridadeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\Prioridade::updateOrCreate(['id' => 1], [
            'nome_prioridade' => 'Baixa',
            'cor_prioridade' => '#3b82f6', // Azul
            'ordem' => 1
        ]);

        \App\Models\Prioridade::updateOrCreate(['id' => 2], [
            'nome_prioridade' => 'Média',
            'cor_prioridade' => '#eab308', // Amarelo
            'ordem' => 2
        ]);

        \App\Models\Prioridade::updateOrCreate(['id' => 3], [
            'nome_prioridade' => 'Alta',
            'cor_prioridade' => '#f97316', // Laranja
            'ordem' => 3
        ]);

        \App\Models\Prioridade::updateOrCreate(['id' => 4], [
            'nome_prioridade' => 'Urgente',
            'cor_prioridade' => '#ef4444', // Vermelho
            'ordem' => 4
        ]);
    }
}
