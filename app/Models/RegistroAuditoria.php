<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistroAuditoria extends Model
{
    protected $table = 'registros_auditoria';
    protected $primaryKey = 'id_auditoria';
    public $timestamps = false;

    protected $fillable = [
        'id_administrador',
        'accion',
        'tabla_afectada',
        'id_registro_afectado',
        'descripcion',
        'fecha',
    ];

    public function administrador()
    {
        return $this->belongsTo(Usuario::class, 'id_administrador', 'id_usuario');
    }
}