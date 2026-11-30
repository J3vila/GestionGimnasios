<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EntrenadorModel extends Model
{
    protected $table = 'entrenadores';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'especialidad_id',
        'nombre_completo',
        'certificacion',
        'telefono',
    ];

    protected $casts = [
        'id' => 'integer',
        'usuario_id' => 'integer',
        'especialidad_id' => 'integer'
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
