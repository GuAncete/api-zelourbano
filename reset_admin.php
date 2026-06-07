<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// Procurar admin
$admin = User::where('tipo_usuario', 1)->first();

if (!$admin) {
    // Criar um se não existir
    $admin = User::create([
        'nome_usuario'      => 'Administrador',
        'email_usuario'     => 'admin@prefeitura.gov.br',
        'password_usuario'  => Hash::make('123456'),
        'documento_usuario' => '000.000.000-00',
        'telefone_usuario'  => '(17) 99999-9999',
        'tipo_usuario'      => 1, // Admin
        'status_usuario'    => true,
        'data_cadastro_usuario' => now(),
    ]);
    echo "Admin criado: admin@prefeitura.gov.br\n";
} else {
    // Resetar senha
    $admin->password_usuario = Hash::make('123456');
    $admin->status_usuario = true; // garantir que esta ativo
    $admin->save();
    echo "Senha resetada para o admin existente: " . $admin->email_usuario . "\n";
}
