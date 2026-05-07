<?php

namespace Database\Seeders;

use App\Enums\StatusDenuncia;
use App\Models\AtendimentoDenuncia;
use App\Models\Denuncia;
use App\Models\Departamento;
use App\Models\Prioridade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Faker\Factory as Faker;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('pt_BR');

        // 1. Departamentos e Prioridades (Garantir que existem)
        $this->call([
            DepartamentoSeeder::class,
            PrioridadeSeeder::class,
        ]);

        $departamentos = Departamento::all();
        $prioridades = Prioridade::all();

        // 2. Criar Administrador (tipo 1)
        $this->command->info('Criando administrador...');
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

        // 3. Criar Colaborador Fixo (tipo 2)
        $this->command->info('Criando colaborador fixo...');
        $fixedColab = User::updateOrCreate(
            ['email_usuario' => 'colaborador@zelourbano.com'],
            [
                'nome_usuario'      => 'Colaborador Teste',
                'password_usuario'  => Hash::make('123456'),
                'documento_usuario' => '111.111.111-11',
                'telefone_usuario'  => '(17) 88888-8888',
                'tipo_usuario'      => 2, // Colaborador
                'departamento_id'   => $departamentos->random()->id,
                'status_usuario'    => true,
                'data_cadastro_usuario' => now(),
            ]
        );

        // 4. Criar 100 Cidadãos (tipo 0)
        $this->command->info('Criando 100 cidadãos...');
        for ($i = 0; $i < 100; $i++) {
            User::create([
                'nome_usuario'      => $faker->name,
                'email_usuario'     => $faker->unique()->safeEmail,
                'password_usuario'  => Hash::make('123456'),
                'documento_usuario' => $faker->cpf,
                'telefone_usuario'  => $faker->cellphoneNumber,
                'tipo_usuario'      => 0, // Cidadão
                'status_usuario'    => true,
                'data_cadastro_usuario' => now(),
            ]);
        }

        // 5. Criar 20 Colaboradores extras (tipo 2)
        $this->command->info('Criando 20 colaboradores extras...');
        $colaboradores = [$fixedColab];
        for ($i = 0; $i < 20; $i++) {
            $colab = User::create([
                'nome_usuario'      => $faker->name,
                'email_usuario'     => 'colab' . $i . '@zelourbano.com',
                'password_usuario'  => Hash::make('123456'),
                'documento_usuario' => $faker->cpf,
                'telefone_usuario'  => $faker->cellphoneNumber,
                'tipo_usuario'      => 2, // Colaborador
                'departamento_id'   => $departamentos->random()->id,
                'status_usuario'    => true,
                'data_cadastro_usuario' => now(),
            ]);
            $colaboradores[] = $colab;
        }

        // 4. Criar 50 Denúncias
        $this->command->info('Criando 50 denúncias...');
        $cidadaos = User::where('tipo_usuario', 0)->get();
        
        $titulos = [
            'Buraco na via', 'Lâmpada queimada', 'Lixo acumulado', 'Vazamento de água', 
            'Poda de árvore necessária', 'Calçada quebrada', 'Falta de sinalização', 
            'Terreno baldio sujo', 'Boca de lobo entupida', 'Semáforo com defeito',
            'Animal morto na via', 'Pichação em prédio público', 'Entulho na calçada',
            'Fio de alta tensão solto', 'Ponto de ônibus danificado'
        ];

        for ($i = 0; $i < 50; $i++) {
            // Gerar data aleatória em 2026
            $month = rand(1, 4); // Janeiro a Abril
            $day = rand(1, 28);
            $date = "2026-0{$month}-" . str_pad($day, 2, '0', STR_PAD_LEFT) . " " . rand(0, 23) . ":" . rand(0, 59) . ":00";

            $status = $faker->randomElement(StatusDenuncia::cases());
            
            $denuncia = Denuncia::create([
                'titulo_denuncia'    => $faker->randomElement($titulos) . " em " . $faker->streetName,
                'tipo_denuncia'      => rand(1, 5),
                'descricao_denuncia' => $faker->paragraph,
                'status_denuncia'    => $status,
                'latitude_denuncia'  => -20.41722 + (rand(-100, 100) / 1000),
                'longitude_denuncia' => -49.97278 + (rand(-100, 100) / 1000),
                'id_user'            => $cidadaos->random()->id,
                'prioridade_id'      => $prioridades->random()->id,
                'data_denuncia'      => $date,
            ]);

            // Se a denúncia não está mais em análise, criar um atendimento
            if ($status->value >= 2 || $status->value == 5) {
                // Dar 50% de chance de ser o colaborador fixo para facilitar testes
                $colab = (rand(0, 1) == 1) ? $fixedColab : $faker->randomElement($colaboradores);
                
                $statusAtendimento = match($status) {
                    StatusDenuncia::ATRIBUIDO => 5,
                    StatusDenuncia::EM_ANDAMENTO => 2,
                    StatusDenuncia::PRE_FINALIZADO => 3,
                    StatusDenuncia::FINALIZADO => 4,
                    default => 2
                };

                AtendimentoDenuncia::create([
                    'id_denuncia'           => $denuncia->id_denuncia,
                    'id_user'               => $colab->id,
                    'descricao_atendimento' => 'Atendimento atribuído automaticamente via seeder.',
                    'data_atendimento'      => $date,
                    'status_atendimento'    => $statusAtendimento,
                    'data_inicio_atendimento' => ($status->value == 2 || $status->value == 3 || $status->value == 4) ? $date : null,
                    'data_fim_atendimento' => ($status->value == 3 || $status->value == 4) ? date('Y-m-d H:i:s', strtotime($date . ' +2 hours')) : null,
                    'relatorio_colaborador' => $status->value >= 3 ? $faker->text(200) : null,
                ]);
            }
        }

        $this->command->info('Seed de dados simulados concluído com sucesso!');
    }
}
