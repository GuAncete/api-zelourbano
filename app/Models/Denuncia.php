<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\AtendimentoDenuncia;
use App\Models\FotoDenuncia;

class Denuncia extends Model
{
    // Nome da tabela
    protected $table = 'denuncias';

    // Chave primária personalizada
    protected $primaryKey = 'id_denuncia';

    // Campos que podem ser preenchidos em massa
    protected $fillable = [
        'data_denuncia',
        'titulo_denuncia',
        'tipo_denuncia',
        'descricao_denuncia',
        'status_denuncia',
        'latitude_denuncia',
        'longitude_denuncia',
        'id_user',
    ];

    /**
     * Uma denúncia pertence a um usuário
     */
    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Uma denúncia pode ter vários atendimentos
     */
    public function atendimentos()
    {
        return $this->hasMany(AtendimentoDenuncia::class, 'id_denuncia', 'id_denuncia');
    }

    /**
     * Uma denúncia pode ter várias fotos
     */
    public function fotos()
    {
        return $this->hasMany(FotoDenuncia::class, 'id_denuncia', 'id_denuncia');
    }
}
