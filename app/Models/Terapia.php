<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Terapia extends Model
{
    protected $table = 'terapias';

    protected $fillable = ['titulo', 'icono', 'descripcion', 'orden', 'activo', 'es_demo'];

    protected $casts = [
        'activo' => 'boolean',
        'es_demo' => 'boolean',
    ];
}
