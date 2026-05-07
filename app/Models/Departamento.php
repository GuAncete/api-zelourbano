<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Departamento extends Model
{
    protected $fillable = [
        'nome_departamento',
        'id_responsavel',
        'status_departamento',
    ];

    protected $casts = [
        'status_departamento' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'departamento_id');
    }

    public function responsavel()
    {
        return $this->belongsTo(User::class, 'id_responsavel');
    }
}
