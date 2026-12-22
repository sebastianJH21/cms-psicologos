<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Festivo extends Model
{
    protected $fillable = ['fecha', 'nombre', 'habilitado'];

    protected $casts = [
        'fecha' => 'date:Y-m-d',
        'habilitado' => 'boolean',
    ];
}
