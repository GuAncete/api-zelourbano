<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Denuncia;
use App\Models\User;

class AtendimentoDenuncia extends Model
{
    // Nome da tabela
    protected $table = 'atendimento_denuncias';

    // Chave primária personalizada
    protected $primaryKey = 'id_atendimento';

    // Campos preenchíveis em massa
    protected $fillable = [
        'id_denuncia',
        'id_user',
        'descricao_atendimento',
        'data_atendimento',
        'status_atendimento',
    ];

    /**
     * Um atendimento pertence a uma denúncia
     */
    public function denuncia()
    {
        return $this->belongsTo(Denuncia::class, 'id_denuncia', 'id_denuncia');
    }

    /**
     * Um atendimento pertence a um usuário (funcionário)
     */
    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
