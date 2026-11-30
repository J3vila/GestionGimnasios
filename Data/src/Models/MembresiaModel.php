<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MembresiaModel extends Model
{
    protected $table = 'membresias';

    public $timestamps = false;

    protected $fillable = [
        'cliente_id',
        'plan_id',
        'fecha_inicio',
        'fecha_fin',
        'monto',
        'estado',
    ];

    protected $casts = [
        'id' => 'integer',
        'cliente_id' => 'integer',
        'plan_id' => 'integer',
        'monto' => 'float',
    ];
}
