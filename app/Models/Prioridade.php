<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prioridade extends Model
{
    protected $table = 'prioridades';

    protected $fillable = [
        'nome_prioridade',
        'cor_prioridade',
        'ordem'
    ];
}
