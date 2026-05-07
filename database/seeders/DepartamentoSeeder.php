<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DepartamentoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departamentos = [
            'Administração',
            'Assistência social e desenvolvimento social',
            'Bem-estar e animal',
            'Cultura e turismo',
            'Secretaria de desenvolvimento econômico',
            'Direitos humanos',
            'Esporte e lazer',
            'Fazenda',
            'Governo',
            'Obras públicas',
            'Planejamento urbano',
            'Relações institucionais e gabinete civil',
            'Saúde',
            'Serviços urbanos',
            'Trânsito transporte e segurança',
            'Gabinete do prefeito',
        ];

        foreach ($departamentos as $nome) {
            \App\Models\Departamento::updateOrCreate(
                ['nome_departamento' => $nome],
                ['status_departamento' => true]
            );
        }
    }
}
