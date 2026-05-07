<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Nome da tabela (opcional, mas explícito)
     */
    protected $table = 'users';

    /**
     * Campos que podem ser preenchidos em massa
     */
    protected $fillable = [
        'nome_usuario',
        'email_usuario',
        'password_usuario',
        'documento_usuario',
        'telefone_usuario',
        'tipo_usuario',
        'departamento_id',
        'status_usuario',
        'data_cadastro_usuario',
    ];

    /**
     * Campos ocultos (JSON / API / Auth)
     */
    protected $hidden = [
        'password_usuario',
        'remember_token',
    ];

    /**
     * Casts automáticos
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password_usuario' => 'hashed',
        'status_usuario' => 'boolean',
        'departamento_id' => 'integer',
        'data_cadastro_usuario' => 'date',
    ];

    /**
     * 🔐 IMPORTANTE: informar ao Laravel qual campo é a senha
     */
    public function getAuthPassword()
    {
        return $this->password_usuario;
    }

    /**
     * 🔐 IMPORTANTE: informar ao Laravel qual campo é o email
     */
    public function getEmailForPasswordReset()
    {
        return $this->email_usuario;
    }

    /**
     * Relacionamentos
     */
    public function departamento()
    {
        return $this->belongsTo(Departamento::class, 'departamento_id');
    }

    public function denuncias()
    {
        return $this->hasMany(Denuncia::class, 'user_id');
    }

    public function atendimentos()
    {
        return $this->hasMany(AtendimentoDenuncia::class, 'user_id');
    }
}
