<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Deuda extends Model
{
    protected $table = 'deudas';
    protected $primaryKey = 'id_deuda';
    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'descripcion',
        'entidad',
        'monto_original',
        'saldo_pendiente',
        'tasa_interes',
        'cuota',
        'fecha_inicio',
        'fecha_vencimiento',
        'estado',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function getPorcentajePagadoAttribute(): int
    {
        if ($this->monto_original <= 0) {
            return 0;
        }

        $pagado = max(0, $this->monto_original - $this->saldo_pendiente);
        return (int) min(100, round(($pagado / $this->monto_original) * 100));
    }
}