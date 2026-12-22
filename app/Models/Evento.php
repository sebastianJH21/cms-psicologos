<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Evento extends Model
{
    use HasFactory;

    protected $fillable = [
        'titulo', 'descripcion', 'color', 'fecha_inicio', 'fecha_fin', 'all_day', 'ubicacion', 'bloquea_disponibilidad', 'es_demo',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin'    => 'datetime',
        'all_day'      => 'boolean',
        'bloquea_disponibilidad' => 'boolean',
        'es_demo' => 'boolean',
    ];
}
