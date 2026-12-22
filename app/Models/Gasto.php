<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gasto extends Model
{
    protected $fillable = [
        'descripcion',
        'monto',
        'fecha',
        'categoria',
        'es_demo',
    ];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
        'es_demo' => 'boolean',
    ];
}
