<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            DepartamentoSeeder::class,
            PrioridadeSeeder::class,
            TiposDenunciaSeeder::class,
        ]);

        User::updateOrCreate(
            ['email_usuario' => 'admin@zelourbano.com'],
            [
                'nome_usuario'      => 'Administrador Zelo',
                'password_usuario'  => Hash::make('123456'),
                'documento_usuario' => '000.000.000-00',
                'telefone_usuario'  => '(17) 99999-9999',
                'tipo_usuario'      => 1, // Admin
                'status_usuario'    => true,
                'data_cadastro_usuario' => now(),
            ]
        );
    }
}
