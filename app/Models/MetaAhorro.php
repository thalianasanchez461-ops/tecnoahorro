<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetaAhorro extends Model
{
    protected $table = 'metas_ahorro';
    protected $primaryKey = 'id_meta';
    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'nombre',
        'descripcion',
        'monto_objetivo',
        'monto_actual',
        'fecha_inicio',
        'fecha_objetivo',
        'estado',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function getPorcentajeAttribute(): int
    {
        if ($this->monto_objetivo <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->monto_actual / $this->monto_objetivo) * 100));
    }
}