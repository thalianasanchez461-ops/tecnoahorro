<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gasto extends Model
{
    protected $table = 'gastos';
    protected $primaryKey = 'id_gasto';

    // Tu tabla no utiliza created_at ni updated_at
    public $timestamps = false;

    // Columnas exactas de tu tabla gastos
    protected $fillable = [
        'id_usuario',
        'descripcion',
        'monto',
        'categoria',
        'fecha_gasto',
        'es_gasto_hormiga',
        'es_necesario',
        'observaciones',
    ];

    // Convierte automáticamente 0/1 de MySQL a true/false en PHP
    protected $casts = [
        'es_gasto_hormiga' => 'boolean',
        'es_necesario' => 'boolean',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}