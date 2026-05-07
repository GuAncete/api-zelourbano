<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\AtendimentoDenuncia;
use App\Models\FotoDenuncia;
use App\Models\Notificacao;
use App\Enums\StatusDenuncia;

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
        'justificativa_cancelamento',
        'mensagem_cidadao',
        'latitude_denuncia',
        'longitude_denuncia',
        'id_user',
        'prioridade_id',
    ];

    /**
     * Casts automáticos — status mapeado para o Enum.
     */
    protected $casts = [
        'status_denuncia' => StatusDenuncia::class,
    ];

    /**
     * Appends automáticos nas respostas JSON.
     */
    protected $appends = ['status_info'];

    /**
     * Accessor: retorna informações completas do status (id, nome, cor).
     */
    public function getStatusInfoAttribute(): ?array
    {
        return $this->status_denuncia ? $this->status_denuncia->toArray() : null;
    }

    /**
     * Uma denúncia pertence a um usuário (cidadão).
     */
    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    /**
     * Uma denúncia pode ter vários atendimentos.
     */
    public function atendimentos()
    {
        return $this->hasMany(AtendimentoDenuncia::class, 'id_denuncia', 'id_denuncia');
    }

    /**
     * Uma denúncia pode ter várias fotos.
     */
    public function fotos()
    {
        return $this->hasMany(FotoDenuncia::class, 'id_denuncia', 'id_denuncia');
    }

    /**
     * Uma denúncia pode ter várias notificações.
     */
    public function notificacoes()
    {
        return $this->hasMany(Notificacao::class, 'id_denuncia', 'id_denuncia');
    }

    /**
     * Uma denúncia pode ter uma prioridade vinculada.
     */
    public function prioridade()
    {
        return $this->belongsTo(Prioridade::class, 'prioridade_id', 'id');
    }

    /**
     * Uma denúncia pertence a um tipo de denúncia.
     */
    public function tipo()
    {
        return $this->belongsTo(TipoDenuncia::class, 'tipo_denuncia', 'id');
    }
}
