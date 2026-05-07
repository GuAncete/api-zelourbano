<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TiposDenunciaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tipos = [
            ['nome' => 'Buraco', 'icone' => '🕳️', 'cor' => '#ef4444'],
            ['nome' => 'Iluminação', 'icone' => '💡', 'cor' => '#eab308'],
            ['nome' => 'Lixo', 'icone' => '🚮', 'cor' => '#8b5cf6'],
            ['nome' => 'Saneamento', 'icone' => '💧', 'cor' => '#3b82f6'],
            ['nome' => 'Árvore', 'icone' => '🌳', 'cor' => '#22c55e'],
            ['nome' => 'Outro', 'icone' => '📍', 'cor' => '#6b7280'],
        ];

        foreach ($tipos as $tipo) {
            \App\Models\TipoDenuncia::create($tipo);
        }
    }
}
