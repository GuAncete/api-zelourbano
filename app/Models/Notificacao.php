<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificacao extends Model
{
    protected $table = 'notificacoes';

    protected $fillable = [
        'id_user',
        'id_denuncia',
        'titulo',
        'mensagem',
        'lida',
        'tipo',
    ];

    protected $casts = [
        'lida' => 'boolean',
    ];

    /**
     * Notificação pertence a um usuário (cidadão).
     */
    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    /**
     * Notificação está associada a uma denúncia.
     */
    public function denuncia()
    {
        return $this->belongsTo(Denuncia::class, 'id_denuncia', 'id_denuncia');
    }
}
