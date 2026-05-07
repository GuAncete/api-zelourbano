<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoDenuncia extends Model
{
    protected $table = 'tipos_denuncia';
    protected $fillable = ['nome', 'icone', 'cor', 'ativo'];
}
