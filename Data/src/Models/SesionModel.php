<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SesionModel extends Model
{
    protected $table = 'sesiones';

    public $timestamps = false;

    protected $fillable = [
        'cliente_id',
        'entrenador_id',
        'fecha_hora',
        'estado',
        'objetivo',
    ];


    // slot_activo es una columna generada por MySQL: no se expone
    protected $hidden = ['slot_activo'];

    protected $casts = [
        'id' => 'integer',
        'cliente_id' => 'integer',
        'entrenador_id' => 'integer'
    ];
}
