<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsejoFinanciero extends Model
{
    protected $table = 'consejos_financieros';
    protected $primaryKey = 'id_consejo';
    public $timestamps = false;

    protected $fillable = [
        'id_administrador',
        'titulo',
        'contenido',
        'categoria',
        'estado',
        'fecha_publicacion',
    ];

    protected $casts = [
        'estado' => 'boolean',
    ];
}