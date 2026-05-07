<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FotoDenuncia extends Model
{
    // Nome da tabela (Laravel não acertaria sozinho)
    protected $table = 'foto_denuncias';

    // Chave primária personalizada
    protected $primaryKey = 'id_foto';

    // Permitir mass assignment
    protected $fillable = [
        'id_denuncia',
        'caminho_foto',
        'tipo',
    ];

    /**
     * Relacionamento:
     * Uma foto pertence a uma denúncia
     */
    public function denuncia()
    {
        return $this->belongsTo(Denuncia::class, 'id_denuncia', 'id_denuncia');
    }
}
